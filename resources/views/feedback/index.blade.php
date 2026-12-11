@extends('layouts.app')

@section('title', 'Feedback and complaints')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Student voice</p>
        <h1 class="h2 mb-1">Feedback and complaints</h1>
        <p class="samis-muted mb-0">Anonymous feedback is not linked to your account, but may limit follow-up and personal status updates.</p>
    </div>
    @can('create', \App\Models\FeedbackSubmission::class)
        <a class="btn btn-primary" href="{{ route('feedback.create') }}">Submit feedback</a>
    @endcan
</div>

<section class="card samis-card">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end mb-3">
            <div class="col-sm-8 col-md-5">
                <label class="form-label" for="status">Filter by status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (['submitted', 'assigned', 'investigating', 'escalated', 'resolved'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Apply filter</button></div>
        </form>

        @if ($submissions->isEmpty())
            <div class="text-center py-5">
                <h2 class="h5">No feedback to display</h2>
                <p class="samis-muted mb-0">Feedback available to your account will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr>@if (auth()->user()->hasPermission('feedback.view'))<th scope="col">Reference</th>@endif<th scope="col">Category</th><th scope="col">Urgency</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($submissions as $submission)
                            <tr>
                                @if (auth()->user()->hasPermission('feedback.view'))<td class="fw-semibold">{{ $submission->reference }}</td>@endif
                                <td>{{ $submission->category->label }}</td>
                                <td><span class="badge {{ $submission->urgency === 'urgent' ? 'text-bg-danger' : 'text-bg-secondary' }}">{{ str($submission->urgency)->title() }}</span></td>
                                <td>{{ $submission->created_at->format('M j, Y') }}</td>
                                <td><span class="badge text-bg-secondary">{{ str($submission->status)->title() }}</span></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('feedback.show', $submission) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $submissions->links() }}
        @endif
    </div>
</section>
@endsection
