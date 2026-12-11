@extends('layouts.app')

@section('title', 'Scholarship application')

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('scholarships.show', $application->opportunity) }}">Back to opportunity</a>
    <h1 class="h2 mt-2">{{ $application->opportunity->title }} application</h1>
    <p class="samis-muted mb-0">Status: {{ str($application->status)->replace('_', ' ')->title() }}</p>
</div>

<section class="card samis-card mb-4">
    <div class="card-body">
        <h2 class="h5">Application details</h2>
        @if (! $isApplicant)
            <p><strong>Applicant:</strong> {{ $application->applicant->name }}</p>
        @endif
        <p><strong>Submitted:</strong> {{ $application->submitted_at?->format('M j, Y g:i A') }}</p>
        <p class="text-break mb-0">{!! nl2br(e($application->application_response)) !!}</p>
    </div>
</section>

@if ($isApplicant)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Supporting documents</h2>
        @foreach ($documents as $document)
            <p class="border-bottom py-2">
                {{ $document->original_name }} · {{ $document->category }} · {{ number_format($document->size_bytes / 1024, 0) }} KB
                @can('download', $document)
                    · <a href="{{ route('documents.download', $document) }}">Download</a>
                @endcan
            </p>
        @endforeach
        @if ($canUploadDocuments)
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <input type="hidden" name="documentable_type" value="scholarship_application">
                <input type="hidden" name="documentable_id" value="{{ $application->id }}">
                <div class="col-md-4"><label class="form-label" for="scholarship-document-category">Document category</label><input class="form-control" id="scholarship-document-category" name="category" maxlength="60" required></div>
                <div class="col-md-6"><label class="form-label" for="scholarship-document-file">Supporting file (max 10 MB)</label><input class="form-control" id="scholarship-document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required></div>
                <div class="col-auto d-flex align-items-end"><button class="btn btn-outline-primary" type="submit">Upload privately</button></div>
            </form>
        @endif
    </div></section>

    @if ($application->decision_reason)
        <section class="card samis-card mb-4"><div class="card-body">
            <h2 class="h5">Decision update</h2>
            <p class="mb-0">{{ $application->decision_reason }}</p>
        </div></section>
    @endif
    @if ($application->award)
        <section class="card samis-card mb-4"><div class="card-body">
            <h2 class="h5">Award</h2>
            <p class="mb-1"><strong>Amount:</strong> {{ number_format((float) $application->award->amount, 2) }}</p>
            <p class="mb-0"><strong>Payment status:</strong> {{ str($application->award->payment_status)->title() }}</p>
        </div></section>
    @endif
@else
    @if ($application->reviews->isNotEmpty())
        <section class="card samis-card mb-4"><div class="card-body">
            <h2 class="h5">Confidential committee assessments</h2>
            @foreach ($application->reviews as $review)
                <article class="border-bottom py-3">
                    <p class="mb-1"><strong>Eligibility:</strong> {{ str($review->eligibility_assessment)->replace('_', ' ')->title() }}
                        @if ($review->score !== null) · <strong>Score:</strong> {{ $review->score }} / 100 @endif
                    </p>
                    <p class="mb-1">{{ $review->comments }}</p>
                    <span class="small samis-muted">{{ $review->reviewer->name }} · {{ $review->created_at->format('M j, Y') }}</span>
                </article>
            @endforeach
        </div></section>
    @endif

    @if ($canReview)
        <section class="card samis-card mb-4"><div class="card-body">
            <h2 class="h5">Committee assessment</h2>
            <form method="POST" action="{{ route('scholarships.applications.review', $application) }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="eligibility_assessment">Eligibility assessment</label>
                    <select class="form-select" id="eligibility_assessment" name="eligibility_assessment" required>
                        <option value="eligible">Eligible</option>
                        <option value="ineligible">Ineligible</option>
                        <option value="needs_clarification">Needs clarification</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="score">Committee score (optional, 0–100)</label>
                    <input class="form-control" id="score" name="score" type="number" min="0" max="100" step="0.01">
                    <div class="form-text">Scoring criteria and scale must be approved by the university.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="comments">Confidential assessment comments</label>
                    <textarea class="form-control" id="comments" name="comments" rows="3" minlength="5" maxlength="6000" required></textarea>
                </div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Save assessment</button></div>
            </form>
        </div></section>
    @endif

    @if ($canDecide)
        <section class="card samis-card mb-4"><div class="card-body">
            <h2 class="h5">Final decision</h2>
            <form method="POST" action="{{ route('scholarships.applications.decision', $application) }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="decision">Decision</label>
                    <select class="form-select" id="decision" name="decision">
                        <option value="award">Award</option>
                        <option value="reject">Reject</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="amount">Award amount</label>
                    <input class="form-control" id="amount" name="amount" type="number" min="0.01" step="0.01">
                </div>
                <div class="col-12">
                    <label class="form-label" for="decision_reason">Decision reason</label>
                    <textarea class="form-control" id="decision_reason" name="decision_reason" rows="2" minlength="5" maxlength="4000" required></textarea>
                </div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Record final decision</button></div>
            </form>
        </div></section>
    @endif
@endif
@endsection
