<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Models\Document;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventCompletionReport;
use App\Models\EventReview;
use App\Models\Organisation;
use App\Models\Venue;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Event::class);
        $user = $request->user();
        $query = Event::query()->with(['organisation', 'category', 'venue'])->latest('starts_at');

        if (! $user->hasPermission('events.view') && ! $user->hasPermission('events.manage')) {
            $query->where(function (Builder $query) use ($user): void {
                $query->where('created_by', $user->id)
                    ->orWhereHas('organisation.executives', fn (Builder $query) => $query
                        ->where('user_id', $user->id)
                        ->where('status', 'active'));
            });
        }

        return view('events.index', ['events' => $query->paginate(20)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Event::class);
        $user = $request->user();
        $organisations = Organisation::query()
            ->where('status', 'approved')
            ->when(
                ! $user->hasPermission('events.manage'),
                fn (Builder $query) => $query->whereHas('executives', fn (Builder $query) => $query
                    ->where('user_id', $user->id)
                    ->where('status', 'active')),
            )
            ->orderBy('name')
            ->get();

        return view('events.create', [
            'categories' => EventCategory::query()->where('is_active', true)->orderBy('label')->get(),
            'venues' => Venue::query()->where('is_active', true)->orderBy('building')->orderBy('name')->get(),
            'organisations' => $organisations,
        ]);
    }

    public function store(StoreEventRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $organisation = isset($data['organisation_id'])
            ? Organisation::query()->findOrFail($data['organisation_id'])
            : null;

        if ($organisation) {
            $this->authorize('update', $organisation);
            abort_unless($organisation->status === 'approved', 422, 'Events can only be submitted for approved organisations.');
        }

        $event = DB::transaction(function () use ($data, $organisation, $request, $auditLogger): Event {
            $venue = null;
            if (! empty($data['venue_id'])) {
                $venue = Venue::query()->whereKey($data['venue_id'])->lockForUpdate()->firstOrFail();
                abort_unless($venue->is_active, 422, 'The selected venue is not available.');

                if ($venue->capacity !== null
                    && isset($data['expected_attendance'])
                    && $data['expected_attendance'] > $venue->capacity) {
                    throw ValidationException::withMessages([
                        'expected_attendance' => 'Expected attendance exceeds the selected venue capacity.',
                    ]);
                }

                $overlap = Event::query()
                    ->where('venue_id', $venue->id)
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->where('starts_at', '<', $data['ends_at'])
                    ->where('ends_at', '>', $data['starts_at'])
                    ->exists();

                if ($overlap) {
                    throw ValidationException::withMessages([
                        'venue_id' => 'The selected venue is already reserved for part of this time.',
                    ]);
                }
            }

            $event = Event::create([
                ...$data,
                'created_by' => $request->user()->id,
                'organisation_id' => $organisation?->id,
                'reference' => 'SAMIS-EVT-'.Str::upper(Str::random(10)),
                'status' => 'submitted',
            ]);
            $auditLogger->record($request->user(), 'event.submitted', $event, [
                'status' => $event->status,
            ]);

            return $event;
        });

        return redirect()->route('events.show', $event)->with('status', 'Event submitted for review.');
    }

    public function show(Request $request, Event $event): View
    {
        $this->authorize('view', $event);

        return view('events.show', [
            'event' => $event->load([
                'organisation',
                'category',
                'venue',
                'creator:id,name',
                'approver:id,name',
                'reviews.reviewer:id,name',
                'completionReport.submitter:id,name',
            ]),
            'documents' => $event->documents()->with('uploader:id,name')->latest()->get(),
            'canUploadDocuments' => $request->user()->can('upload', [Document::class, 'event', $event->id]),
        ]);
    }

    public function review(Request $request, Event $event, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('review', $event);
        $validated = $request->validate([
            'decision' => ['required', 'in:recommend,changes_requested'],
            'comments' => ['nullable', 'string', 'max:4000'],
        ]);
        abort_unless(in_array($event->status, ['submitted', 'changes_requested'], true), 409);

        DB::transaction(function () use ($validated, $event, $request, $auditLogger): void {
            EventReview::create([
                'event_id' => $event->id,
                'reviewer_id' => $request->user()->id,
                'stage' => 'officer',
                'decision' => $validated['decision'],
                'comments' => $validated['comments'] ?? null,
            ]);
            $event->status = $validated['decision'] === 'recommend'
                ? 'awaiting_approval'
                : 'changes_requested';
            $event->save();
            $auditLogger->record($request->user(), 'event.reviewed', $event, [
                'status' => $event->status,
            ]);
        });

        return back()->with('status', 'Event review recorded.');
    }

    public function decide(Request $request, Event $event, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('approve', $event);
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'comments' => ['nullable', 'string', 'max:4000'],
        ]);
        abort_unless($event->status === 'awaiting_approval', 409);

        DB::transaction(function () use ($validated, $event, $request, $auditLogger): void {
            EventReview::create([
                'event_id' => $event->id,
                'reviewer_id' => $request->user()->id,
                'stage' => 'dean',
                'decision' => $validated['decision'],
                'comments' => $validated['comments'] ?? null,
            ]);
            $event->status = $validated['decision'];
            $event->approved_by = $validated['decision'] === 'approved' ? $request->user()->id : null;
            $event->approved_at = $validated['decision'] === 'approved' ? now() : null;
            $event->save();
            $auditLogger->record($request->user(), 'event.decision_recorded', $event, [
                'status' => $event->status,
            ]);
        });

        return back()->with('status', 'Event decision recorded.');
    }

    public function complete(Request $request, Event $event, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('complete', $event);
        $validated = $request->validate([
            'actual_attendance' => ['nullable', 'integer', 'min:0'],
            'actual_cost' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'summary' => ['required', 'string', 'max:10000'],
            'issues' => ['nullable', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($validated, $event, $request, $auditLogger): void {
            EventCompletionReport::updateOrCreate(
                ['event_id' => $event->id],
                [
                    ...$validated,
                    'submitted_by' => $request->user()->id,
                    'submitted_at' => now(),
                ],
            );
            $event->status = 'completed';
            $event->save();
            $auditLogger->record($request->user(), 'event.completion_report_submitted', $event, [
                'status' => $event->status,
            ]);
        });

        return back()->with('status', 'Event completion report submitted.');
    }

    public function cancel(Request $request, Event $event, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('cancel', $event);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $event, $request, $auditLogger): void {
            $event->status = 'cancelled';
            $event->cancellation_reason = $validated['reason'];
            $event->save();
            $auditLogger->record($request->user(), 'event.cancelled', $event, [
                'changed_fields' => ['status'],
            ]);
        });

        return back()->with('status', 'Event cancelled.');
    }
}
