<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use App\Models\WelfareAssessment;
use App\Models\WelfareAssistance;
use App\Models\WelfareCaseNote;
use App\Models\WelfareCategory;
use App\Models\WelfareRequest;
use App\Services\AuditLogger;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WelfareController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', WelfareRequest::class);
        $user = $request->user();
        $query = WelfareRequest::query()->with('category')->latest('submitted_at');

        if ($user->hasPermission('welfare.view')) {
            // Welfare reviewers may see the authorized request queue.
        } elseif ($user->hasPermission('welfare.assess')) {
            $query->where('assigned_officer_id', $user->id);
        } else {
            $query->where('student_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('welfare.index', ['requests' => $query->paginate(20)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $this->authorize('request', WelfareRequest::class);

        return view('welfare.create', [
            'categories' => WelfareCategory::query()->where('is_active', true)->orderBy('label')->get(),
            'students' => $request->user()->hasPermission('welfare.assess')
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->where('roles.name', 'student'))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger, WorkflowNotifier $notifier): RedirectResponse
    {
        $this->authorize('request', WelfareRequest::class);
        $user = $request->user();
        $isOfficerEntry = $user->hasPermission('welfare.assess');
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('welfare_categories', 'id')->where('is_active', true)],
            'student_id' => [
                Rule::requiredIf($isOfficerEntry),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE),
            ],
            'urgency' => ['required', Rule::in(['routine', 'high', 'urgent'])],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'requested_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);
        $studentId = $isOfficerEntry ? (int) $validated['student_id'] : $user->id;
        if ($isOfficerEntry) {
            $student = User::query()->findOrFail($studentId);
            abort_unless($student->hasRole('student'), 422, 'Select an active student account.');
        }

        $welfareRequest = DB::transaction(function () use ($validated, $studentId, $user, $auditLogger): WelfareRequest {
            $welfareRequest = WelfareRequest::create([
                'category_id' => $validated['category_id'],
                'student_id' => $studentId,
                'reference' => 'SAMIS-WEL-'.str()->upper(str()->random(10)),
                'urgency' => $validated['urgency'],
                'status' => 'submitted',
                'description' => $validated['description'],
                'requested_amount' => $validated['requested_amount'] ?? null,
                'submitted_at' => now(),
            ]);
            $auditLogger->record($user, 'welfare.request_submitted', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);

            return $welfareRequest;
        });
        $notifier->sendToPermission(
            'welfare.assess',
            'New welfare request',
            'A confidential welfare request requires triage.',
            route('welfare.show', $welfareRequest),
            'welfare',
        );

        return redirect()->route('welfare.show', $welfareRequest)
            ->with('status', 'Welfare request submitted confidentially to the authorized Student Affairs team.');
    }

    public function show(Request $request, WelfareRequest $welfareRequest): View
    {
        $this->authorize('view', $welfareRequest);
        $user = $request->user();
        $welfareRequest->load(['category', 'student:id,name', 'assistance.recorder:id,name']);
        $canViewPrivateAssessment = $user->hasPermission('welfare.assess')
            && $welfareRequest->assigned_officer_id === $user->id;
        $latestAssessment = null;
        if ($canViewPrivateAssessment) {
            $welfareRequest->load('assessments.assessor:id,name');
            $latestAssessment = $welfareRequest->assessments->sortByDesc('created_at')->first();
        } elseif ($user->can('finalize', $welfareRequest)) {
            $latestAssessment = $welfareRequest->assessments()
                ->select(['id', 'welfare_request_id', 'recommendation', 'recommended_amount'])
                ->latest()
                ->first();
        }
        $canViewNotes = $user->can('viewNotes', $welfareRequest);
        $notes = $canViewNotes
            ? $welfareRequest->confidentialNotes()->with('author:id,name')->latest()->get()
            : collect();
        $documents = $welfareRequest->student_id === $user->id
            || ($user->hasPermission('welfare.assess') && $welfareRequest->assigned_officer_id === $user->id)
            ? $welfareRequest->documents()->with('uploader:id,name')->latest()->get()
            : collect();

        return view('welfare.show', [
            'welfareRequest' => $welfareRequest,
            'canAssign' => $user->can('assign', $welfareRequest),
            'canAssess' => $user->can('assess', $welfareRequest),
            'canFinalize' => $user->can('finalize', $welfareRequest),
            'canManageAssistance' => $user->can('manageAssistance', $welfareRequest),
            'canViewPrivateAssessment' => $canViewPrivateAssessment,
            'latestAssessment' => $latestAssessment,
            'canManageNotes' => $user->can('manageNotes', $welfareRequest),
            'canViewNotes' => $canViewNotes,
            'notes' => $notes,
            'documents' => $documents,
            'canUploadDocuments' => $user->can('upload', [Document::class, 'welfare_request', $welfareRequest->id]),
            'officers' => $user->hasPermission('welfare.assess')
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->where('roles.name', 'welfare_officer'))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function assign(Request $request, WelfareRequest $welfareRequest, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('assign', $welfareRequest);
        $validated = $request->validate([
            'officer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE),
            ],
        ]);
        $officer = User::query()->findOrFail($validated['officer_id']);
        abort_unless($officer->hasRole('welfare_officer'), 422, 'Select an active welfare officer.');

        DB::transaction(function () use ($officer, $welfareRequest, $request, $auditLogger): void {
            $welfareRequest->assigned_officer_id = $officer->id;
            $welfareRequest->status = 'assigned';
            $welfareRequest->save();
            $auditLogger->record($request->user(), 'welfare.request_assigned', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);
        });

        return back()->with('status', 'Welfare officer assigned.');
    }

    public function assess(Request $request, WelfareRequest $welfareRequest, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('assess', $welfareRequest);
        $validated = $request->validate([
            'recommendation' => ['required', Rule::in(['recommend', 'do_not_recommend'])],
            'recommended_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'summary' => ['required', 'string', 'min:5', 'max:6000'],
            'confidential_note' => ['nullable', 'string', 'max:8000'],
        ]);
        if ($validated['recommendation'] === 'recommend') {
            validator($validated, [
                'recommended_amount' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            ])->validate();
        }

        DB::transaction(function () use ($validated, $welfareRequest, $request, $auditLogger): void {
            WelfareAssessment::create([
                'welfare_request_id' => $welfareRequest->id,
                'assessor_id' => $request->user()->id,
                'recommendation' => $validated['recommendation'],
                'recommended_amount' => $validated['recommended_amount'] ?? null,
                'summary' => $validated['summary'],
            ]);
            if (filled($validated['confidential_note'] ?? null)) {
                WelfareCaseNote::create([
                    'welfare_request_id' => $welfareRequest->id,
                    'author_id' => $request->user()->id,
                    'content' => $validated['confidential_note'],
                ]);
            }
            $welfareRequest->status = 'recommended';
            $welfareRequest->save();
            $auditLogger->record($request->user(), 'welfare.request_assessed', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);
        });

        return back()->with('status', 'Welfare assessment submitted for an authorized decision.');
    }

    public function decide(
        Request $request,
        WelfareRequest $welfareRequest,
        AuditLogger $auditLogger,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->authorize('finalize', $welfareRequest);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'approved_amount' => ['required_if:decision,approve', 'nullable', 'numeric', 'min:0.01', 'decimal:0,2'],
            'decision_reason' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        DB::transaction(function () use ($validated, $welfareRequest, $request, $auditLogger): void {
            $approved = $validated['decision'] === 'approve';
            $welfareRequest->status = $approved ? 'approved' : 'rejected';
            $welfareRequest->approved_by = $request->user()->id;
            $welfareRequest->approved_amount = $approved ? $validated['approved_amount'] : null;
            $welfareRequest->decision_reason = $validated['decision_reason'];
            $welfareRequest->decided_at = now();
            $welfareRequest->save();
            $auditLogger->record($request->user(), 'welfare.request_decided', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);
        });
        $notifier->send(
            $welfareRequest->student,
            'Welfare request decision recorded',
            'An authorized officer has updated your welfare request.',
            route('welfare.show', $welfareRequest),
            'welfare',
        );

        return back()->with('status', 'Welfare decision recorded.');
    }

    public function addAssistance(Request $request, WelfareRequest $welfareRequest, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('manageAssistance', $welfareRequest);
        $validated = $request->validate([
            'assistance_type' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:3000'],
            'amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($validated, $welfareRequest, $request, $auditLogger): void {
            $currentTotal = (float) $welfareRequest->assistance()->sum('amount');
            $newAmount = (float) ($validated['amount'] ?? 0);
            abort_if(
                $welfareRequest->approved_amount !== null
                    && $currentTotal + $newAmount > (float) $welfareRequest->approved_amount,
                422,
                'Assistance entries cannot exceed the approved amount.',
            );
            WelfareAssistance::create([
                'welfare_request_id' => $welfareRequest->id,
                'recorded_by' => $request->user()->id,
                ...$validated,
                'status' => 'planned',
            ]);
            $welfareRequest->status = 'assistance_in_progress';
            $welfareRequest->save();
            $auditLogger->record($request->user(), 'welfare.assistance_recorded', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);
        });

        return back()->with('status', 'Assistance allocation recorded.');
    }

    public function markDelivered(Request $request, WelfareRequest $welfareRequest, WelfareAssistance $assistance, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($assistance->welfare_request_id === $welfareRequest->id, 404);
        $this->authorize('manageAssistance', $welfareRequest);
        abort_unless($assistance->status === 'planned', 409);

        DB::transaction(function () use ($assistance, $welfareRequest, $request, $auditLogger): void {
            $assistance->status = 'delivered';
            $assistance->delivered_at = now();
            $assistance->save();
            $auditLogger->record($request->user(), 'welfare.assistance_delivered', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);
        });

        return back()->with('status', 'Assistance delivery recorded.');
    }

    public function confirmAssistance(Request $request, WelfareRequest $welfareRequest, WelfareAssistance $assistance, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($assistance->welfare_request_id === $welfareRequest->id, 404);
        $this->authorize('confirmAssistance', $welfareRequest);
        abort_unless($assistance->status === 'delivered', 409);

        DB::transaction(function () use ($assistance, $welfareRequest, $request, $auditLogger): void {
            abort_if($assistance->student_confirmed_at !== null, 409);
            $assistance->status = 'received';
            $assistance->student_confirmed_at = now();
            $assistance->save();
            $hasUnconfirmedAssistance = $welfareRequest->assistance()
                ->whereNotIn('status', ['received'])
                ->exists();
            if (! $hasUnconfirmedAssistance) {
                $welfareRequest->status = 'completed';
                $welfareRequest->save();
            }
            $auditLogger->record($request->user(), 'welfare.assistance_confirmed', $welfareRequest, [
                'status' => $welfareRequest->status,
            ]);
        });

        return back()->with('status', 'Receipt of assistance confirmed.');
    }

    public function addNote(Request $request, WelfareRequest $welfareRequest, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('manageNotes', $welfareRequest);
        $validated = $request->validate([
            'content' => ['required', 'string', 'min:5', 'max:8000'],
        ]);

        DB::transaction(function () use ($validated, $request, $welfareRequest, $auditLogger): void {
            $note = WelfareCaseNote::create([
                'welfare_request_id' => $welfareRequest->id,
                'author_id' => $request->user()->id,
                'content' => $validated['content'],
            ]);
            $auditLogger->record($request->user(), 'welfare.confidential_note_created', $note);
        });

        return back()->with('status', 'Confidential welfare note saved.');
    }
}
