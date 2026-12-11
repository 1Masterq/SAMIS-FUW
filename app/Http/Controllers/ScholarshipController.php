<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipApplicationReview;
use App\Models\ScholarshipAward;
use App\Models\ScholarshipCategory;
use App\Models\ScholarshipOpportunity;
use App\Services\AuditLogger;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ScholarshipOpportunity::class);
        $user = $request->user();
        $opportunities = ScholarshipOpportunity::query()
            ->with('category')
            ->when(
                ! $user->hasPermission('scholarships.view') && ! $user->hasPermission('scholarships.create'),
                fn ($query) => $query->where('status', 'published'),
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('scholarships.index', ['opportunities' => $opportunities]);
    }

    public function create(): View
    {
        $this->authorize('create', ScholarshipOpportunity::class);

        return view('scholarships.create', [
            'categories' => ScholarshipCategory::query()->where('is_active', true)->orderBy('label')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('create', ScholarshipOpportunity::class);
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('scholarship_categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:8000'],
            'eligibility_criteria' => ['required', 'string', 'min:10', 'max:8000'],
            'award_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'academic_session' => ['required', 'string', 'max:40'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
        ]);

        $opportunity = DB::transaction(function () use ($validated, $request, $auditLogger): ScholarshipOpportunity {
            $opportunity = ScholarshipOpportunity::create([
                ...$validated,
                'created_by' => $request->user()->id,
                'status' => 'draft',
            ]);
            $auditLogger->record($request->user(), 'scholarship.opportunity_created', $opportunity, [
                'status' => $opportunity->status,
            ]);

            return $opportunity;
        });

        return redirect()->route('scholarships.show', $opportunity)
            ->with('status', 'Opportunity saved as a draft. Publish it when ready.');
    }

    public function show(Request $request, ScholarshipOpportunity $opportunity): View
    {
        $this->authorize('view', $opportunity);
        $user = $request->user();
        $canReview = $user->hasPermission('scholarships.review');
        $canDecide = $user->hasPermission('scholarships.approve');
        $canViewAllApplications = $canReview || $canDecide;

        $opportunity->load('category');
        $applications = $canViewAllApplications
            ? $opportunity->applications()->with(['applicant:id,name', 'award'])->latest()->paginate(20)
            : $opportunity->applications()
                ->where('applicant_id', $user->id)
                ->with('award')
                ->latest()
                ->get();

        return view('scholarships.show', [
            'opportunity' => $opportunity,
            'applications' => $applications,
            'canReview' => $canReview,
            'canDecide' => $canDecide,
            'canApply' => $user->can('submit', ScholarshipApplication::class)
                && $opportunity->status === 'published'
                && now()->betweenIncluded($opportunity->opens_at, $opportunity->closes_at)
                && ! $opportunity->applications()->where('applicant_id', $user->id)->exists(),
        ]);
    }

    public function publish(Request $request, ScholarshipOpportunity $opportunity, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('publish', $opportunity);
        abort_if($opportunity->opens_at->isPast() && $opportunity->closes_at->isPast(), 409, 'The application window has ended.');

        DB::transaction(function () use ($opportunity, $request, $auditLogger): void {
            $opportunity->status = 'published';
            $opportunity->save();
            $auditLogger->record($request->user(), 'scholarship.opportunity_published', $opportunity, [
                'status' => $opportunity->status,
            ]);
        });

        return back()->with('status', 'Scholarship opportunity published.');
    }

    public function apply(Request $request, ScholarshipOpportunity $opportunity, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('submit', ScholarshipApplication::class);
        abort_unless($opportunity->status === 'published'
            && now()->betweenIncluded($opportunity->opens_at, $opportunity->closes_at), 409, 'Applications are not currently open.');

        $validated = $request->validate([
            'application_response' => ['required', 'string', 'min:20', 'max:12000'],
        ]);

        $application = DB::transaction(function () use ($validated, $opportunity, $request, $auditLogger): ScholarshipApplication {
            abort_if(
                $opportunity->applications()->where('applicant_id', $request->user()->id)->exists(),
                409,
                'You have already applied for this opportunity.',
            );
            $application = ScholarshipApplication::create([
                'scholarship_opportunity_id' => $opportunity->id,
                'applicant_id' => $request->user()->id,
                'application_response' => $validated['application_response'],
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);
            $auditLogger->record($request->user(), 'scholarship.application_submitted', $application, [
                'status' => $application->status,
            ]);

            return $application;
        });

        return redirect()->route('scholarships.applications.show', $application)
            ->with('status', 'Scholarship application submitted.');
    }

    public function showApplication(Request $request, ScholarshipApplication $application): View
    {
        $this->authorize('view', $application);
        $user = $request->user();
        $isApplicant = $application->applicant_id === $user->id;
        $application->load('opportunity.category', 'award');
        if (! $isApplicant) {
            $application->load('applicant:id,name', 'reviews.reviewer:id,name');
        }

        return view('scholarships.application', [
            'application' => $application,
            'isApplicant' => $isApplicant,
            'canReview' => ! $isApplicant && $user->can('review', $application),
            'canDecide' => ! $isApplicant && $user->can('decide', $application),
            'documents' => $application->documents()->with('uploader:id,name')->latest()->get(),
            'canUploadDocuments' => $user->can(
                'upload',
                [Document::class, 'scholarship_application', $application->id],
            ),
        ]);
    }

    public function review(
        Request $request,
        ScholarshipApplication $application,
        AuditLogger $auditLogger,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->authorize('review', $application);
        $validated = $request->validate([
            'eligibility_assessment' => ['required', Rule::in(['eligible', 'ineligible', 'needs_clarification'])],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'comments' => ['required', 'string', 'min:5', 'max:6000'],
        ]);

        DB::transaction(function () use ($validated, $application, $request, $auditLogger): void {
            ScholarshipApplicationReview::create([
                'scholarship_application_id' => $application->id,
                'reviewer_id' => $request->user()->id,
                ...$validated,
            ]);
            $application->eligibility_status = $validated['eligibility_assessment'];
            $application->status = 'under_review';
            $application->save();
            $auditLogger->record($request->user(), 'scholarship.application_reviewed', $application, [
                'status' => $application->status,
            ]);
        });
        $notifier->send(
            $application->applicant,
            'Scholarship application updated',
            'An authorized committee has updated your application status.',
            route('scholarships.applications.show', $application),
            'scholarship',
        );

        return back()->with('status', 'Confidential committee assessment recorded.');
    }

    public function decide(
        Request $request,
        ScholarshipApplication $application,
        AuditLogger $auditLogger,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->authorize('decide', $application);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['award', 'reject'])],
            'amount' => ['required_if:decision,award', 'nullable', 'numeric', 'min:0.01', 'decimal:0,2'],
            'decision_reason' => ['required', 'string', 'min:5', 'max:4000'],
        ]);
        $opportunity = $application->opportunity;
        if ($validated['decision'] === 'award') {
            abort_unless($application->eligibility_status === 'eligible', 422, 'Only applications assessed as eligible can be awarded.');
            if ($opportunity->award_amount !== null && (float) $validated['amount'] > (float) $opportunity->award_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'The award amount cannot exceed the amount set for this opportunity.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $application, $request, $auditLogger, $opportunity): void {
            if ($validated['decision'] === 'award') {
                ScholarshipAward::create([
                    'scholarship_application_id' => $application->id,
                    'approved_by' => $request->user()->id,
                    'amount' => $validated['amount'],
                    'academic_session' => $opportunity->academic_session,
                    'payment_status' => 'pending',
                    'awarded_at' => now(),
                ]);
                $application->status = 'awarded';
            } else {
                $application->status = 'rejected';
            }
            $application->decision_reason = $validated['decision_reason'];
            $application->save();
            $auditLogger->record($request->user(), 'scholarship.application_decided', $application, [
                'status' => $application->status,
            ]);
        });
        $notifier->send(
            $application->applicant,
            'Scholarship decision recorded',
            'An authorized reviewer has recorded a decision for your scholarship application.',
            route('scholarships.applications.show', $application),
            'scholarship',
        );

        return back()->with('status', 'Final scholarship decision recorded.');
    }
}
