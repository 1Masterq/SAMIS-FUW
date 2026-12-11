<?php

namespace App\Http\Controllers;

use App\Models\FeedbackCategory;
use App\Models\FeedbackReview;
use App\Models\FeedbackSubmission;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FeedbackSubmission::class);
        $user = $request->user();
        $query = FeedbackSubmission::query()->with('category')->latest();

        if ($user->hasPermission('feedback.view')) {
            // Designated review staff may see the full feedback queue.
        } elseif ($user->hasPermission('feedback.manage')) {
            $query->where(function ($query) use ($user): void {
                $query->where('assigned_to', $user->id)
                    ->orWhere(function ($query): void {
                        $query->whereNull('assigned_to')
                            ->where('is_anonymous', false);
                    });
            });
        } else {
            $query->where('submitted_by', $user->id)->where('is_anonymous', false);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('feedback.index', ['submissions' => $query->paginate(20)->withQueryString()]);
    }

    public function create(): View
    {
        $this->authorize('create', FeedbackSubmission::class);

        return view('feedback.create', [
            'categories' => FeedbackCategory::query()->where('is_active', true)->orderBy('label')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger, WorkflowNotifier $notifier): RedirectResponse
    {
        $this->authorize('create', FeedbackSubmission::class);
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('feedback_categories', 'id')->where('is_active', true)],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:20', 'max:12000'],
            'urgency' => ['required', Rule::in(['routine', 'high', 'urgent'])],
            'is_anonymous' => ['sometimes', 'boolean'],
        ]);

        $submission = DB::transaction(function () use ($validated, $request, $auditLogger): FeedbackSubmission {
            $isAnonymous = (bool) ($validated['is_anonymous'] ?? false);
            $submission = FeedbackSubmission::create([
                'category_id' => $validated['category_id'],
                'submitted_by' => $isAnonymous ? null : $request->user()->id,
                'reference' => 'SAMIS-FDB-'.Str::upper(Str::random(10)),
                'is_anonymous' => $isAnonymous,
                'urgency' => $validated['urgency'],
                'status' => 'submitted',
                'subject' => $validated['subject'] ?? null,
                'message' => $validated['message'],
            ]);
            $auditLogger->record($isAnonymous ? null : $request->user(), 'feedback.submitted', $submission, [
                'status' => $submission->status,
            ]);

            return $submission;
        });
        $notifier->sendToPermission(
            'feedback.view',
            'New feedback requires review',
            'A new feedback submission is ready for authorized review.',
            route('feedback.show', $submission),
            'feedback',
        );

        if ($submission->is_anonymous) {
            return redirect()->route('feedback.create')
                ->with('status', 'Anonymous feedback submitted. Anonymity may limit follow-up and personal status updates.');
        }

        return redirect()->route('feedback.show', $submission)
            ->with('status', 'Feedback submitted. Your reference is '.$submission->reference.'.');
    }

    public function show(Request $request, FeedbackSubmission $submission): View
    {
        $this->authorize('view', $submission);
        $user = $request->user();
        $isSubmitter = $submission->submitted_by === $user->id
            && ! $user->hasPermission('feedback.view');
        $submission->load('category');
        if (! $isSubmitter) {
            $submission->load('assignee:id,name', 'reviews.reviewer:id,name');
        }

        return view('feedback.show', [
            'submission' => $submission,
            'isSubmitter' => $isSubmitter,
            'canManage' => $user->can('manage', $submission),
            'reviewers' => $user->hasPermission('feedback.manage')
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->whereIn('roles.name', ['student_affairs_officer', 'dean_of_student_affairs']))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function update(
        Request $request,
        FeedbackSubmission $submission,
        AuditLogger $auditLogger,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->authorize('manage', $submission);
        $validated = $request->validate([
            'action' => ['required', Rule::in(['assign', 'investigate', 'escalate', 'resolve', 'reopen'])],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE)],
            'internal_notes' => ['nullable', 'string', 'max:8000'],
            'resolution' => ['required_if:action,resolve', 'nullable', 'string', 'min:5', 'max:6000'],
        ]);

        if (filled($validated['assigned_to'] ?? null)) {
            $assignee = User::query()->findOrFail($validated['assigned_to']);
            abort_unless(
                $assignee->hasPermission('feedback.manage') || $assignee->hasPermission('feedback.view'),
                422,
                'Select an authorized feedback reviewer.',
            );
        }

        DB::transaction(function () use ($validated, $submission, $request, $auditLogger): void {
            $previousStatus = $submission->status;
            if (filled($validated['assigned_to'] ?? null)) {
                $submission->assigned_to = $validated['assigned_to'];
            }
            $submission->status = match ($validated['action']) {
                'assign' => 'assigned',
                'investigate' => 'investigating',
                'escalate' => 'escalated',
                'resolve' => 'resolved',
                'reopen' => 'investigating',
            };
            if ($validated['action'] === 'resolve') {
                $submission->resolution = $validated['resolution'];
                $submission->resolved_at = now();
            } elseif ($validated['action'] === 'reopen') {
                $submission->resolved_at = null;
                $submission->resolution = null;
            }
            $submission->save();
            FeedbackReview::create([
                'feedback_submission_id' => $submission->id,
                'reviewer_id' => $request->user()->id,
                'action' => $validated['action'],
                'internal_notes' => $validated['internal_notes'] ?? null,
            ]);
            $auditLogger->record($request->user(), 'feedback.reviewed', $submission, [
                'previous_status' => $previousStatus,
                'status' => $submission->status,
            ]);
        });
        if (! $submission->is_anonymous && $submission->submitted_by !== null) {
            $notifier->send(
                $submission->submitter,
                'Feedback status updated',
                'Your feedback submission status has been updated.',
                route('feedback.show', $submission),
                'feedback',
            );
        }

        return back()->with('status', 'Feedback review and status update recorded.');
    }
}
