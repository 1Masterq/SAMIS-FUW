@extends('layouts.app')

@section('title', $opportunity->title)

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('scholarships.index') }}">Back to opportunities</a>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mt-2">
        <div>
            <p class="text-uppercase small fw-semibold samis-muted mb-1">{{ $opportunity->category->label }} · {{ $opportunity->academic_session }}</p>
            <h1 class="h2 mb-1">{{ $opportunity->title }}</h1>
            <p class="samis-muted mb-0">Applications: {{ $opportunity->opens_at->format('M j, Y') }} to {{ $opportunity->closes_at->format('M j, Y') }}</p>
        </div>
        <span class="badge text-bg-secondary fs-6">{{ str($opportunity->status)->title() }}</span>
    </div>
</div>

<section class="card samis-card mb-4">
    <div class="card-body">
        <h2 class="h5">Opportunity details</h2>
        <p class="text-break">{!! nl2br(e($opportunity->description)) !!}</p>
        <h3 class="h6">Eligibility criteria</h3>
        <p class="text-break">{!! nl2br(e($opportunity->eligibility_criteria)) !!}</p>
        @if ($opportunity->award_amount !== null)
            <p class="mb-0"><strong>Published award amount:</strong> {{ number_format((float) $opportunity->award_amount, 2) }}</p>
        @endif
    </div>
</section>

@can('publish', $opportunity)
    <form method="POST" action="{{ route('scholarships.publish', $opportunity) }}" class="card samis-card mb-4">
        @csrf
        <div class="card-body d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <p class="mb-0">Publishing makes this opportunity visible to students during the application window.</p>
            <button class="btn btn-primary" type="submit">Publish opportunity</button>
        </div>
    </form>
@endcan

@if ($canApply)
    <section class="card samis-card mb-4">
        <div class="card-body">
            <h2 class="h5">Apply for this opportunity</h2>
            <form method="POST" action="{{ route('scholarships.applications.store', $opportunity) }}">
                @csrf
                <label class="form-label" for="application_response">Your application</label>
                <textarea class="form-control mb-2" id="application_response" name="application_response" rows="5" minlength="20" maxlength="12000" required>{{ old('application_response') }}</textarea>
                <div class="form-text mb-3">Eligibility is determined by authorized reviewers against the published criteria. Do not include more sensitive information than needed.</div>
                <button class="btn btn-primary" type="submit">Submit application</button>
            </form>
        </div>
    </section>
@endif

<section class="card samis-card">
    <div class="card-body">
        <h2 class="h5">{{ $canReview || $canDecide ? 'Applications' : 'Your application' }}</h2>
        @if ($applications->isEmpty())
            <p class="samis-muted mb-0">{{ $canReview || $canDecide ? 'No applications have been submitted.' : 'You have not applied for this opportunity.' }}</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr>@if ($canReview || $canDecide)<th scope="col">Applicant</th>@endif<th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($applications as $application)
                            <tr>
                                @if ($canReview || $canDecide)<td>{{ $application->applicant->name }}</td>@endif
                                <td>{{ $application->submitted_at?->format('M j, Y') }}</td>
                                <td><span class="badge text-bg-secondary">{{ str($application->status)->replace('_', ' ')->title() }}</span></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('scholarships.applications.show', $application) }}">{{ $canReview || $canDecide ? 'Review' : 'Details' }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($applications instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                {{ $applications->links() }}
            @endif
        @endif
    </div>
</section>
@endsection
