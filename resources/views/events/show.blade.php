@extends('layouts.app')

@section('title', $event->title)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">{{ $event->reference }} · {{ $event->category->label }}</p>
        <h1 class="h2 mb-2">{{ $event->title }}</h1>
        <span class="badge text-bg-secondary">{{ str($event->status)->replace('_', ' ')->title() }}</span>
    </div>
    <a class="btn btn-outline-secondary align-self-start" href="{{ route('events.index') }}">Back to events</a>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <section class="card samis-card mb-4"><div class="card-body">
            <h2 class="h5">Event details</h2>
            <p>{{ $event->description }}</p>
            @if ($event->cancellation_reason)
                <div class="alert alert-warning" role="status"><strong>Cancellation reason:</strong> {{ $event->cancellation_reason }}</div>
            @endif
            <dl class="row mb-0">
                <dt class="col-sm-4">Organisation</dt><dd class="col-sm-8">{{ $event->organisation?->name ?: 'Independent event' }}</dd>
                <dt class="col-sm-4">Venue</dt><dd class="col-sm-8">{{ $event->venue?->name ?: 'No physical venue' }}</dd>
                <dt class="col-sm-4">Schedule</dt><dd class="col-sm-8">{{ $event->starts_at->format('Y-m-d H:i') }} – {{ $event->ends_at->format('Y-m-d H:i') }}</dd>
                <dt class="col-sm-4">Expected attendance</dt><dd class="col-sm-8">{{ $event->expected_attendance ?? 'Not provided' }}</dd>
                <dt class="col-sm-4">Budget</dt><dd class="col-sm-8">{{ $event->budget ? number_format((float) $event->budget, 2) : 'Not provided' }}</dd>
                <dt class="col-sm-4">Funding source</dt><dd class="col-sm-8">{{ $event->funding_source ?: 'Not provided' }}</dd>
                <dt class="col-sm-4">Risk classification</dt><dd class="col-sm-8">{{ $event->risk_level }}</dd>
            </dl>
        </div></section>

        @if ($documents->isNotEmpty() || $canUploadDocuments)
            <section class="card samis-card mb-4"><div class="card-body">
                <h2 class="h5">Event documents</h2>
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
                        <input type="hidden" name="documentable_type" value="event">
                        <input type="hidden" name="documentable_id" value="{{ $event->id }}">
                        <div class="col-md-4"><label class="form-label" for="event-document-category">Document category</label><input class="form-control" id="event-document-category" name="category" maxlength="60" required></div>
                        <div class="col-md-6"><label class="form-label" for="event-document-file">Supporting file (max 10 MB)</label><input class="form-control" id="event-document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required></div>
                        <div class="col-auto d-flex align-items-end"><button class="btn btn-outline-primary" type="submit">Upload privately</button></div>
                    </form>
                @endif
            </div></section>
        @endif

        @if ($event->completionReport)
            <section class="card samis-card mb-4"><div class="card-body">
                <h2 class="h5">Completion report</h2>
                <p>{{ $event->completionReport->summary }}</p>
                <p class="small samis-muted mb-1">Attendance: {{ $event->completionReport->actual_attendance ?? 'Not recorded' }} · Actual cost: {{ $event->completionReport->actual_cost ?? 'Not recorded' }}</p>
                @if ($event->completionReport->issues)<p class="mb-0">{{ $event->completionReport->issues }}</p>@endif
            </div></section>
        @elseif (auth()->user()->can('complete', $event))
            <section class="card samis-card mb-4"><div class="card-body">
                <h2 class="h5">Submit completion report</h2>
                <form method="POST" action="{{ route('events.completion', $event) }}">
                    @csrf
                    <div class="mb-3"><label class="form-label" for="summary">Summary</label><textarea class="form-control" id="summary" name="summary" rows="4" required></textarea></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="actual_attendance">Actual attendance</label><input class="form-control" id="actual_attendance" name="actual_attendance" type="number" min="0"></div>
                        <div class="col-md-6"><label class="form-label" for="actual_cost">Actual cost</label><input class="form-control" id="actual_cost" name="actual_cost" type="number" min="0" step="0.01"></div>
                    </div>
                    <div class="my-3"><label class="form-label" for="issues">Issues or follow-up</label><textarea class="form-control" id="issues" name="issues" rows="3"></textarea></div>
                    <button class="btn btn-primary" type="submit">Submit completion report</button>
                </form>
            </div></section>
        @endif

        @can('cancel', $event)
            <section class="card border-danger samis-card"><div class="card-body">
                <h2 class="h5">Cancel event</h2>
                <form method="POST" action="{{ route('events.cancel', $event) }}">
                    @csrf
                    <label class="form-label" for="cancel-reason">Reason</label>
                    <textarea class="form-control mb-3" id="cancel-reason" name="reason" rows="2" required></textarea>
                    <button class="btn btn-outline-danger" type="submit">Cancel event</button>
                </form>
            </div></section>
        @endcan
    </div>

    <div class="col-12 col-lg-5">
        @can('review', $event)
            @if (in_array($event->status, ['submitted', 'changes_requested'], true))
                <section class="card samis-card mb-4"><div class="card-body">
                    <h2 class="h5">Officer review</h2>
                    <form method="POST" action="{{ route('events.review', $event) }}">
                        @csrf
                        <label class="form-label" for="review-decision">Review outcome</label>
                        <select class="form-select mb-3" id="review-decision" name="decision"><option value="recommend">Recommend for Dean approval</option><option value="changes_requested">Request changes</option></select>
                        <label class="form-label" for="review-comments">Comments</label>
                        <textarea class="form-control mb-3" id="review-comments" name="comments" rows="3"></textarea>
                        <button class="btn btn-primary" type="submit">Record review</button>
                    </form>
                </div></section>
            @endif
        @endcan

        @can('approve', $event)
            @if ($event->status === 'awaiting_approval')
                <section class="card samis-card mb-4"><div class="card-body">
                    <h2 class="h5">Final event decision</h2>
                    <form method="POST" action="{{ route('events.decision', $event) }}">
                        @csrf
                        <label class="form-label" for="event-decision">Decision</label>
                        <select class="form-select mb-3" id="event-decision" name="decision"><option value="approved">Approve</option><option value="rejected">Reject</option></select>
                        <label class="form-label" for="decision-comments">Comments</label>
                        <textarea class="form-control mb-3" id="decision-comments" name="comments" rows="3"></textarea>
                        <button class="btn btn-primary" type="submit">Save decision</button>
                    </form>
                </div></section>
            @endif
        @endcan

        @if ($event->reviews->isNotEmpty())
            <section class="card samis-card"><div class="card-body">
                <h2 class="h5">Review history</h2>
                @foreach ($event->reviews as $review)
                    <article class="border-top py-2">
                        <strong>{{ str($review->decision)->replace('_', ' ')->title() }}</strong>
                        <p class="small samis-muted mb-1">{{ $review->stage }} · {{ $review->reviewer->name }}</p>
                        @if ($review->comments)<p class="mb-0">{{ $review->comments }}</p>@endif
                    </article>
                @endforeach
            </div></section>
        @endif
    </div>
</div>
@endsection
