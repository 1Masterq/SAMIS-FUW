@extends('layouts.app')

@section('title', 'Student welfare')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Confidential student support</p>
        <h1 class="h2 mb-1">Welfare requests</h1>
        <p class="samis-muted mb-0">Request details are visible only to the requesting student and authorized welfare staff.</p>
    </div>
    @can('request', \App\Models\WelfareRequest::class)
        <a class="btn btn-primary" href="{{ route('welfare.create') }}">Create welfare request</a>
    @endcan
</div>

<section class="card samis-card">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end mb-3">
            <div class="col-sm-8 col-md-5">
                <label class="form-label" for="status">Filter by status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (['submitted', 'assigned', 'recommended', 'approved', 'rejected', 'assistance_in_progress', 'completed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Apply filter</button></div>
        </form>

        @if ($requests->isEmpty())
            <div class="text-center py-5">
                <h2 class="h5">No requests to display</h2>
                <p class="samis-muted mb-0">Welfare requests available to your account will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr>@if (auth()->user()->hasPermission('welfare.view'))<th scope="col">Reference</th>@endif<th scope="col">Category</th><th scope="col">Urgency</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($requests as $welfareRequest)
                            <tr>
                                @if (auth()->user()->hasPermission('welfare.view'))<td class="fw-semibold">{{ $welfareRequest->reference }}</td>@endif
                                <td>{{ $welfareRequest->category->label }}</td>
                                <td><span class="badge {{ $welfareRequest->urgency === 'urgent' ? 'text-bg-danger' : 'text-bg-secondary' }}">{{ str($welfareRequest->urgency)->title() }}</span></td>
                                <td>{{ $welfareRequest->submitted_at->format('M j, Y') }}</td>
                                <td><span class="badge text-bg-secondary">{{ str($welfareRequest->status)->replace('_', ' ')->title() }}</span></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('welfare.show', $welfareRequest) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $requests->links() }}
        @endif
    </div>
</section>
@endsection
