@extends('layouts.app')

@section('title', 'Feedback '.$submission->reference)

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('feedback.index') }}">Back to feedback</a>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mt-2">
        <div>
            <p class="text-uppercase small fw-semibold samis-muted mb-1">{{ $submission->category->label }} · {{ $submission->reference }}</p>
            <h1 class="h2 mb-1">{{ $submission->subject ?: 'Feedback submission' }}</h1>
        </div>
        <span class="badge text-bg-secondary fs-6">{{ str($submission->status)->title() }}</span>
    </div>
</div>

<section class="card samis-card mb-4"><div class="card-body">
    <h2 class="h5">Submission</h2>
    <p><strong>Submitted:</strong> {{ $submission->created_at->format('M j, Y g:i A') }}</p>
    @if (! $isSubmitter)
        <p><strong>Submitter:</strong> {{ $submission->is_anonymous ? 'Anonymous' : ($submission->submitter?->name ?? 'Account not available') }}</p>
        <p><strong>Urgency:</strong> {{ str($submission->urgency)->title() }}</p>
        <p><strong>Assigned reviewer:</strong> {{ $submission->assignee?->name ?? 'Not assigned' }}</p>
    @endif
    <p class="text-break mb-0">{!! nl2br(e($submission->message)) !!}</p>
</div></section>

@if ($submission->resolution)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Resolution</h2>
        <p class="mb-0">{!! nl2br(e($submission->resolution)) !!}</p>
    </div></section>
@endif

@if ($canManage)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Review and escalation</h2>
        <form method="POST" action="{{ route('feedback.update', $submission) }}" class="row g-3">
            @csrf
            @method('PUT')
            <div class="col-md-4">
                <label class="form-label" for="action">Action</label>
                <select class="form-select" id="action" name="action" required>
                    <option value="assign">Assign</option>
                    <option value="investigate">Investigate</option>
                    <option value="escalate">Escalate</option>
                    <option value="resolve">Resolve</option>
                    <option value="reopen">Reopen</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="assigned_to">Assigned reviewer</label>
                <select class="form-select" id="assigned_to" name="assigned_to">
                    <option value="">Keep current assignment</option>
                    @foreach ($reviewers as $reviewer)
                        <option value="{{ $reviewer->id }}" @selected($submission->assigned_to === $reviewer->id)>{{ $reviewer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="resolution">Resolution (required when resolving)</label>
                <textarea class="form-control" id="resolution" name="resolution" rows="3" maxlength="6000">{{ old('resolution', $submission->resolution) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="internal_notes">Internal review notes (optional)</label>
                <textarea class="form-control" id="internal_notes" name="internal_notes" rows="2" maxlength="8000"></textarea>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Save review</button></div>
        </form>
    </div></section>

    @if ($submission->reviews->isNotEmpty())
        <section class="card samis-card"><div class="card-body">
            <h2 class="h5">Internal review history</h2>
            @foreach ($submission->reviews as $review)
                <article class="border-bottom py-2">
                    <p class="mb-1"><strong>{{ str($review->action)->title() }}</strong> · {{ $review->reviewer->name }}</p>
                    @if ($review->internal_notes)<p class="mb-1">{{ $review->internal_notes }}</p>@endif
                    <span class="small samis-muted">{{ $review->created_at->format('M j, Y g:i A') }}</span>
                </article>
            @endforeach
        </div></section>
    @endif
@endif
@endsection
