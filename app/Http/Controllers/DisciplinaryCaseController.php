<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDisciplinaryCaseRequest;
use App\Models\DisciplinaryAppeal;
use App\Models\DisciplinaryCase;
use App\Models\DisciplinaryCategory;
use App\Models\DisciplinaryDecision;
use App\Models\DisciplinaryHearing;
use App\Models\DisciplinaryInvestigationRecord;
use App\Models\Document;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DisciplinaryCaseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', DisciplinaryCase::class);
        $user = $request->user();
        $query = DisciplinaryCase::query()->with('category')->latest();

        if ($user->hasPermission('disciplinary.view_all')) {
            // Authorized case reviewers may see the full queue.
        } elseif ($user->hasPermission('disciplinary.decide')) {
            $query->whereIn('status', ['committee_review', 'decision_pending', 'appealed']);
        } elseif ($user->hasPermission('disciplinary.view_assigned')) {
            $query->where('assigned_investigator_id', $user->id);
        } elseif ($user->hasPermission('disciplinary.view_safety')) {
            $query->where('assigned_security_id', $user->id);
        } else {
            $query->where(function ($query) use ($user): void {
                $query->where('respondent_id', $user->id)
                    ->orWhere('reported_by', $user->id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('disciplinary.index', [
            'cases' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('report', DisciplinaryCase::class);

        return view('disciplinary.create', [
            'categories' => DisciplinaryCategory::query()
                ->where('is_active', true)
                ->orderBy('label')
                ->get(),
        ]);
    }

    public function store(StoreDisciplinaryCaseRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validated();
        $case = DB::transaction(function () use ($validated, $request, $auditLogger): DisciplinaryCase {
            $isAnonymous = (bool) ($validated['is_anonymous_report'] ?? false);
            $case = DisciplinaryCase::create([
                'category_id' => $validated['category_id'],
                'reported_by' => $isAnonymous ? null : $request->user()->id,
                'reference' => 'SAMIS-DIS-'.Str::upper(Str::random(10)),
                'status' => 'reported',
                'is_anonymous_report' => $isAnonymous,
                'incident_at' => $validated['incident_at'] ?? null,
                'location' => $validated['location'] ?? null,
                'description' => $validated['description'],
            ]);
            $auditLogger->record($isAnonymous ? null : $request->user(), 'disciplinary.case_reported', $case, [
                'status' => $case->status,
            ]);

            return $case;
        });

        if ($case->is_anonymous_report) {
            return redirect()->route('disciplinary.index')
                ->with('status', 'Anonymous report submitted. You will not be able to access or track this report.');
        }

        return redirect()->route('disciplinary.show', $case)
            ->with('status', 'Report submitted. Do not use SAMIS for emergencies; contact the university emergency service.');
    }

    public function show(Request $request, DisciplinaryCase $case): View
    {
        $this->authorize('view', $case);
        $user = $request->user();
        $isReporter = $case->reported_by === $user->id
            && ! $user->hasPermission('disciplinary.view_all');
        $isSafetyOnly = $user->hasPermission('disciplinary.view_safety')
            && $case->assigned_security_id === $user->id
            && ! $user->hasPermission('disciplinary.view_all')
            && ! $user->hasPermission('disciplinary.view_assigned')
            && ! $isReporter;
        $isRespondent = $case->respondent_id === $user->id
            && ! $user->hasPermission('disciplinary.view_all')
            && ! $isSafetyOnly;
        $isRestrictedParticipant = $isRespondent || $isReporter;

        $case->load('category');
        if ($isRestrictedParticipant) {
            $case->load([
                'decisions' => fn ($query) => $query->where('approval_status', 'approved'),
                'appeals' => fn ($query) => $query->where('appellant_id', $user->id),
            ]);
        } elseif (! $isSafetyOnly) {
            $case->load([
                'investigator:id,name',
                'investigations.author:id,name',
                'hearings.scheduler:id,name',
                'hearings.recorder:id,name',
                'decisions.recommender:id,name',
                'decisions.approver:id,name',
                'appeals.appellant:id,name',
                'appeals.decider:id,name',
            ]);
        }

        return view('disciplinary.show', [
            'case' => $case,
            'isRespondent' => $isRespondent,
            'isReporter' => $isReporter,
            'isSafetyOnly' => $isSafetyOnly,
            'canReview' => $user->can('review', $case),
            'canAssign' => $user->can('assign', $case),
            'canInvestigate' => $user->can('investigate', $case),
            'canManageHearing' => $user->can('manageHearing', $case),
            'canRecordHearing' => $user->can('recordHearing', $case),
            'canRecommendDecision' => $user->can('recommendDecision', $case),
            'canAppeal' => $user->can('appeal', $case),
            'canDecideAppeal' => $user->can('decideAppeal', $case),
            'investigators' => $user->hasPermission('disciplinary.assign')
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->where('roles.name', 'assigned_investigator'))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
            'students' => $user->hasPermission('disciplinary.assign')
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->where('roles.name', 'student'))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
            'securityPersonnel' => $user->hasPermission('disciplinary.assign')
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->where('roles.name', 'security_personnel'))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
            'pendingDecision' => $case->decisions()->where('approval_status', 'pending')->latest()->first(),
            'pendingAppeal' => $case->appeals()->where('status', 'pending')->latest()->first(),
            'documents' => $isRestrictedParticipant || $isSafetyOnly
                ? collect()
                : $case->documents()->with('uploader:id,name')->latest()->get(),
            'canUploadDocuments' => $user->can('upload', [Document::class, 'disciplinary_case', $case->id]),
        ]);
    }

    public function review(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('review', $case);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['advance', 'dismiss'])],
            'comments' => ['nullable', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($validated, $case, $request, $auditLogger): void {
            $case->status = $validated['decision'] === 'dismiss' ? 'dismissed' : 'under_review';
            if ($case->status === 'dismissed') {
                $case->closed_by = $request->user()->id;
                $case->closed_at = now();
            }
            $case->save();
            if (filled($validated['comments'] ?? null)) {
                DisciplinaryInvestigationRecord::create([
                    'disciplinary_case_id' => $case->id,
                    'author_id' => $request->user()->id,
                    'entry_type' => 'initial_review',
                    'content' => $validated['comments'],
                ]);
            }
            $auditLogger->record($request->user(), 'disciplinary.case_reviewed', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Initial case review recorded.');
    }

    public function assign(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('assign', $case);
        $validated = $request->validate([
            'investigator_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE),
            ],
            'respondent_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE),
            ],
            'due_at' => ['nullable', 'date'],
        ]);
        $investigator = User::query()->findOrFail($validated['investigator_id']);
        abort_unless($investigator->hasRole('assigned_investigator'), 422, 'Select an active assigned investigator.');
        $respondentId = isset($validated['respondent_id'])
            ? (int) $validated['respondent_id']
            : $case->respondent_id;
        abort_if(
            in_array($investigator->id, array_map(
                static fn ($id): ?int => $id === null ? null : (int) $id,
                [$case->reported_by, $respondentId],
            ), true),
            422,
            'A case participant cannot be assigned as its investigator.',
        );
        if ($respondentId !== null) {
            $respondent = User::query()->findOrFail($respondentId);
            abort_unless($respondent->hasRole('student'), 422, 'Select an active student account as the respondent.');
        }

        DB::transaction(function () use ($validated, $case, $investigator, $respondentId, $request, $auditLogger): void {
            $case->assigned_investigator_id = $investigator->id;
            $case->respondent_id = $respondentId;
            $case->assigned_at = now();
            $case->due_at = $validated['due_at'] ?? null;
            $case->status = 'assigned';
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.case_assigned', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Investigator assignment recorded.');
    }

    public function assignSecurity(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('assign', $case);
        $validated = $request->validate([
            'security_personnel_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE),
            ],
        ]);
        $securityPersonnel = User::query()->findOrFail($validated['security_personnel_id']);
        abort_unless($securityPersonnel->hasRole('security_personnel'), 422, 'Select an active security account.');

        DB::transaction(function () use ($case, $securityPersonnel, $request, $auditLogger): void {
            $case->assigned_security_id = $securityPersonnel->id;
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.security_assigned', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Security assignment recorded.');
    }

    public function investigate(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('investigate', $case);
        $validated = $request->validate([
            'entry_type' => ['required', Rule::in(['progress', 'awaiting_response'])],
            'content' => ['required', 'string', 'min:5', 'max:8000'],
        ]);

        DB::transaction(function () use ($validated, $case, $request, $auditLogger): void {
            DisciplinaryInvestigationRecord::create([
                'disciplinary_case_id' => $case->id,
                'author_id' => $request->user()->id,
                'entry_type' => $validated['entry_type'],
                'content' => $validated['content'],
            ]);
            $case->status = $validated['entry_type'] === 'awaiting_response'
                ? 'awaiting_response'
                : 'investigation_ongoing';
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.investigation_updated', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Investigation record saved.');
    }

    public function respond(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('respond', $case);
        $validated = $request->validate([
            'content' => ['required', 'string', 'min:5', 'max:8000'],
        ]);

        DB::transaction(function () use ($validated, $case, $request, $auditLogger): void {
            DisciplinaryInvestigationRecord::create([
                'disciplinary_case_id' => $case->id,
                'author_id' => $request->user()->id,
                'entry_type' => 'respondent_response',
                'content' => $validated['content'],
            ]);
            $case->status = 'investigation_ongoing';
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.response_submitted', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Written response submitted.');
    }

    public function scheduleHearing(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('manageHearing', $case);
        abort_if($case->hearings()->where('status', 'scheduled')->exists(), 409, 'Record or cancel the scheduled hearing before adding another.');
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $case, $request, $auditLogger): void {
            DisciplinaryHearing::create([
                'disciplinary_case_id' => $case->id,
                'scheduled_by' => $request->user()->id,
                'scheduled_at' => $validated['scheduled_at'],
                'location' => $validated['location'] ?? null,
            ]);
            $case->status = 'hearing_scheduled';
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.hearing_scheduled', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Hearing scheduled.');
    }

    public function recordHearing(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('recordHearing', $case);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['held', 'adjourned', 'cancelled'])],
            'attendance_notes' => ['nullable', 'string', 'max:4000'],
        ]);
        $hearing = $case->hearings()->where('status', 'scheduled')->latest('scheduled_at')->firstOrFail();

        DB::transaction(function () use ($validated, $case, $hearing, $request, $auditLogger): void {
            $hearing->status = $validated['status'];
            $hearing->recorded_by = $request->user()->id;
            $hearing->attendance_notes = $validated['attendance_notes'] ?? null;
            $hearing->save();
            $case->status = match ($validated['status']) {
                'held' => 'committee_review',
                'adjourned' => 'hearing_scheduled',
                default => 'investigation_ongoing',
            };
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.hearing_recorded', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Hearing attendance and outcome recorded.');
    }

    public function recommendDecision(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('recommendDecision', $case);
        abort_if($case->decisions()->where('approval_status', 'pending')->exists(), 409);
        $validated = $request->validate([
            'proposed_outcome' => ['required', 'string', 'min:3', 'max:4000'],
            'reasoning' => ['required', 'string', 'min:10', 'max:8000'],
        ]);

        DB::transaction(function () use ($validated, $case, $request, $auditLogger): void {
            DisciplinaryDecision::create([
                'disciplinary_case_id' => $case->id,
                'recommended_by' => $request->user()->id,
                'proposed_outcome' => $validated['proposed_outcome'],
                'reasoning' => $validated['reasoning'],
            ]);
            $case->status = 'decision_pending';
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.decision_recommended', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Committee recommendation submitted for authorized final review.');
    }

    public function finalizeDecision(Request $request, DisciplinaryDecision $decision, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('finalizeDecision', $decision);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'return'])],
            'approved_outcome' => ['required_if:decision,approve', 'nullable', 'string', 'min:3', 'max:4000'],
            'approval_notes' => ['nullable', 'string', 'max:4000'],
        ]);
        $case = $decision->disciplinaryCase;

        DB::transaction(function () use ($validated, $decision, $case, $request, $auditLogger): void {
            $approved = $validated['decision'] === 'approve';
            $decision->approval_status = $approved ? 'approved' : 'returned';
            $decision->approved_by = $request->user()->id;
            $decision->approved_outcome = $approved ? $validated['approved_outcome'] : null;
            $decision->approval_notes = $validated['approval_notes'] ?? null;
            $decision->decided_at = now();
            $decision->save();
            $case->status = $approved ? 'closed' : 'committee_review';
            $case->closed_by = $approved ? $request->user()->id : null;
            $case->closed_at = $approved ? now() : null;
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.decision_finalized', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Final case decision recorded.');
    }

    public function appeal(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('appeal', $case);
        $validated = $request->validate([
            'grounds' => ['required', 'string', 'min:10', 'max:8000'],
        ]);

        DB::transaction(function () use ($validated, $case, $request, $auditLogger): void {
            DisciplinaryAppeal::create([
                'disciplinary_case_id' => $case->id,
                'appellant_id' => $request->user()->id,
                'grounds' => $validated['grounds'],
            ]);
            $case->status = 'appealed';
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.appeal_submitted', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Appeal submitted for review.');
    }

    public function decideAppeal(Request $request, DisciplinaryCase $case, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('decideAppeal', $case);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['uphold', 'allow'])],
            'outcome' => ['required', 'string', 'min:5', 'max:4000'],
        ]);
        $appeal = $case->appeals()->where('status', 'pending')->latest()->firstOrFail();

        DB::transaction(function () use ($validated, $appeal, $case, $request, $auditLogger): void {
            $appeal->status = $validated['decision'] === 'allow' ? 'allowed' : 'rejected';
            $appeal->outcome = $validated['outcome'];
            $appeal->decided_by = $request->user()->id;
            $appeal->decided_at = now();
            $appeal->save();
            $case->status = $validated['decision'] === 'allow' ? 'committee_review' : 'closed';
            if ($case->status === 'committee_review') {
                $case->closed_by = null;
                $case->closed_at = null;
            }
            $case->save();
            $auditLogger->record($request->user(), 'disciplinary.appeal_decided', $case, [
                'status' => $case->status,
            ]);
        });

        return back()->with('status', 'Appeal decision recorded.');
    }
}
