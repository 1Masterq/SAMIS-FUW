<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganisationRequest;
use App\Models\Document;
use App\Models\Organisation;
use App\Models\OrganisationCategory;
use App\Models\OrganisationExecutive;
use App\Models\OrganisationMembership;
use App\Models\OrganisationRenewal;
use App\Models\OrganisationReview;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganisationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Organisation::class);
        $user = $request->user();
        $query = Organisation::query()->with('category')->withCount('memberships')->latest();

        if (! $user->hasPermission('organisations.view')
            && ! $user->hasPermission('organisations.manage')
            && ! $user->hasPermission('organisations.approve')) {
            $query->where(function ($query) use ($user): void {
                $query->where('created_by', $user->id)
                    ->orWhereHas('executives', fn ($query) => $query
                        ->where('user_id', $user->id)
                        ->where('status', 'active'));
            });
        }

        return view('organisations.index', [
            'organisations' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Organisation::class);

        return view('organisations.create', [
            'categories' => OrganisationCategory::query()
                ->where('is_active', true)
                ->orderBy('label')
                ->get(),
        ]);
    }

    public function store(StoreOrganisationRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $organisation = DB::transaction(function () use ($data, $request, $auditLogger): Organisation {
            $organisation = Organisation::create([
                ...$data,
                'created_by' => $request->user()->id,
                'registration_code' => 'SAMIS-ORG-'.Str::upper(Str::random(8)),
                'status' => 'submitted',
            ]);

            $auditLogger->record($request->user(), 'organisation.registered', $organisation, [
                'status' => $organisation->status,
            ]);

            return $organisation;
        });

        return redirect()->route('organisations.show', $organisation)
            ->with('status', 'Organisation registration submitted for review.');
    }

    public function show(Request $request, Organisation $organisation): View
    {
        $this->authorize('view', $organisation);
        $isOrganisationManager = $request->user()->hasPermission('organisations.manage');
        $isExecutive = $request->user()->organisationsAsExecutive()
            ->whereKey($organisation->id)
            ->wherePivot('status', 'active')
            ->exists();
        $canManageMemberships = $isOrganisationManager || $isExecutive;
        $canViewReviews = $isOrganisationManager
            || $request->user()->hasPermission('organisations.approve')
            || $organisation->created_by === $request->user()->id
            || $isExecutive;

        $organisation->load([
            'category',
            'creator:id,name',
            'executives.user:id,name',
        ]);
        if ($canViewReviews) {
            $organisation->load('reviews.reviewer:id,name');
        }

        return view('organisations.show', [
            'organisation' => $organisation,
            'reviews' => $canViewReviews ? $organisation->reviews()->with('reviewer:id,name')->latest()->get() : collect(),
            'memberships' => $canManageMemberships
                ? $organisation->memberships()->with('user:id,name')->latest()->get()
                : collect(),
            'canManageMemberships' => $canManageMemberships,
            'documents' => $organisation->documents()->with('uploader:id,name')->latest()->get(),
            'canUploadDocuments' => $request->user()->can(
                'upload',
                [Document::class, 'organisation', $organisation->id],
            ),
            'renewals' => $canManageMemberships
                ? $organisation->renewals()->with(['submitter:id,name', 'decider:id,name'])->latest()->get()
                : collect(),
            'userMembership' => $organisation->memberships()
                ->where('user_id', $request->user()->id)
                ->first(),
            'students' => $isOrganisationManager
                ? User::query()
                    ->where('status', User::STATUS_ACTIVE)
                    ->whereHas('roles', fn ($query) => $query->where('roles.name', 'student'))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function update(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $organisation);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:5000'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'adviser_name' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $organisation, $request, $auditLogger): void {
            $changedFields = array_keys(array_diff_assoc($validated, $organisation->only(array_keys($validated))));
            $organisation->fill($validated)->save();
            $auditLogger->record($request->user(), 'organisation.profile_updated', $organisation, [
                'changed_fields' => $changedFields,
            ]);
        });

        return back()->with('status', 'Organisation details updated.');
    }

    public function review(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('review', $organisation);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['recommend', 'changes_requested'])],
            'comments' => ['nullable', 'string', 'max:4000'],
        ]);

        abort_unless(in_array($organisation->status, ['submitted', 'changes_requested'], true), 409);

        DB::transaction(function () use ($validated, $organisation, $request, $auditLogger): void {
            OrganisationReview::create([
                'organisation_id' => $organisation->id,
                'reviewer_id' => $request->user()->id,
                'stage' => 'officer',
                'decision' => $validated['decision'],
                'comments' => $validated['comments'] ?? null,
            ]);
            $organisation->status = $validated['decision'] === 'recommend'
                ? 'awaiting_approval'
                : 'changes_requested';
            $organisation->save();
            $auditLogger->record($request->user(), 'organisation.reviewed', $organisation, [
                'status' => $organisation->status,
            ]);
        });

        return back()->with('status', 'Organisation review recorded.');
    }

    public function decide(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('approve', $organisation);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'comments' => ['nullable', 'string', 'max:4000'],
        ]);
        abort_unless($organisation->status === 'awaiting_approval', 409);

        DB::transaction(function () use ($validated, $organisation, $request, $auditLogger): void {
            OrganisationReview::create([
                'organisation_id' => $organisation->id,
                'reviewer_id' => $request->user()->id,
                'stage' => 'dean',
                'decision' => $validated['decision'],
                'comments' => $validated['comments'] ?? null,
            ]);
            $organisation->status = $validated['decision'];
            $organisation->approved_by = $validated['decision'] === 'approved' ? $request->user()->id : null;
            $organisation->approved_at = $validated['decision'] === 'approved' ? now() : null;
            $organisation->save();
            $auditLogger->record($request->user(), 'organisation.decision_recorded', $organisation, [
                'status' => $organisation->status,
            ]);
        });

        return back()->with('status', 'Organisation decision recorded.');
    }

    public function updateStatus(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('review', $organisation);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['suspended', 'deregistered'])],
        ]);
        abort_unless($organisation->status === 'approved' || $organisation->status === 'suspended', 409);

        $previousStatus = $organisation->status;
        DB::transaction(function () use ($validated, $organisation, $request, $auditLogger, $previousStatus): void {
            $organisation->status = $validated['status'];
            $organisation->save();
            $auditLogger->record($request->user(), 'organisation.status_changed', $organisation, [
                'previous_status' => $previousStatus,
                'status' => $organisation->status,
            ]);
        });

        return back()->with('status', 'Organisation status updated.');
    }

    public function submitRenewal(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('submitRenewal', $organisation);
        $validated = $request->validate([
            'academic_year' => [
                'required',
                'string',
                'max:32',
                Rule::unique('organisation_renewals', 'academic_year')
                    ->where('organisation_id', $organisation->id),
            ],
        ]);

        $renewal = DB::transaction(function () use ($validated, $organisation, $request, $auditLogger): OrganisationRenewal {
            $renewal = $organisation->renewals()->create([
                'submitted_by' => $request->user()->id,
                'academic_year' => $validated['academic_year'],
                'status' => 'submitted',
            ]);
            $auditLogger->record($request->user(), 'organisation.renewal_submitted', $renewal, [
                'status' => $renewal->status,
            ]);

            return $renewal;
        });

        return back()->with('status', 'Renewal submitted for approval.');
    }

    public function decideRenewal(
        Request $request,
        Organisation $organisation,
        OrganisationRenewal $renewal,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($renewal->organisation_id === $organisation->id, 404);
        $this->authorize('decideRenewal', $renewal);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_notes' => ['nullable', 'string', 'max:4000'],
        ]);
        abort_unless($renewal->status === 'submitted', 409);

        DB::transaction(function () use ($validated, $renewal, $request, $auditLogger): void {
            $renewal->status = $validated['decision'];
            $renewal->decided_by = $request->user()->id;
            $renewal->decided_at = now();
            $renewal->decision_notes = $validated['decision_notes'] ?? null;
            $renewal->save();
            $auditLogger->record($request->user(), 'organisation.renewal_decided', $renewal, [
                'status' => $renewal->status,
            ]);
        });

        return back()->with('status', 'Renewal decision recorded.');
    }

    public function assignExecutive(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('manageExecutives', $organisation);
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE)],
            'position' => ['required', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        $user = User::query()->findOrFail($validated['user_id']);
        abort_unless($user->hasRole('student'), 422, 'Only an active student account can be assigned as an executive.');
        $executiveRole = Role::query()->where('name', 'student_organisation_executive')->firstOrFail();

        DB::transaction(function () use ($validated, $organisation, $request, $user, $executiveRole, $auditLogger): void {
            $executive = OrganisationExecutive::updateOrCreate(
                [
                    'organisation_id' => $organisation->id,
                    'user_id' => $user->id,
                    'position' => $validated['position'],
                ],
                [
                    'created_by' => $request->user()->id,
                    'starts_at' => $validated['starts_at'] ?? null,
                    'ends_at' => $validated['ends_at'] ?? null,
                    'status' => 'active',
                ],
            );
            $user->roles()->syncWithoutDetaching([
                $executiveRole->id => [
                    'assigned_by' => $request->user()->id,
                    'assigned_at' => now(),
                ],
            ]);
            $auditLogger->record($request->user(), 'organisation.executive_assigned', $executive);
        });

        return back()->with('status', 'Executive assignment saved.');
    }

    public function requestMembership(Request $request, Organisation $organisation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('join', $organisation);

        $membership = DB::transaction(function () use ($organisation, $request, $auditLogger): OrganisationMembership {
            $membership = OrganisationMembership::query()->firstOrNew([
                'organisation_id' => $organisation->id,
                'user_id' => $request->user()->id,
            ]);
            abort_if(in_array($membership->status, ['pending', 'active'], true), 409, 'A membership request already exists.');
            $membership->status = 'pending';
            $membership->requested_at = now();
            $membership->joined_at = null;
            $membership->save();
            $auditLogger->record($request->user(), 'organisation.membership_requested', $membership, [
                'status' => $membership->status,
            ]);

            return $membership;
        });

        return back()->with('status', 'Membership request submitted.');
    }

    public function decideMembership(
        Request $request,
        Organisation $organisation,
        OrganisationMembership $membership,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($membership->organisation_id === $organisation->id, 404);
        $this->authorize('manageMembership', $membership);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['active', 'rejected'])],
        ]);
        abort_unless($membership->status === 'pending', 409);

        DB::transaction(function () use ($validated, $membership, $request, $auditLogger): void {
            $membership->status = $validated['decision'];
            $membership->joined_at = $validated['decision'] === 'active' ? now() : null;
            $membership->save();
            $auditLogger->record($request->user(), 'organisation.membership_decided', $membership, [
                'status' => $membership->status,
            ]);
        });

        return back()->with('status', 'Membership decision recorded.');
    }
}
