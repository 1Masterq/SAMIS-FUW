@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<div class="mb-4">
    <p class="text-uppercase small fw-semibold samis-muted mb-1">Department insights</p>
    <h1 class="h2 mb-1">Reports</h1>
    <p class="samis-muted mb-0">Export authorized aggregate workflow counts as CSV. Confidential case details and counselling notes are not included.</p>
</div>

<div class="row g-3">
    @forelse ($reports as $report)
        <div class="col-12 col-xl-6">
            <section class="card samis-card h-100">
                <div class="card-body">
                    <h2 class="h5">{{ $report['title'] }}</h2>
                    <form method="GET" action="{{ route('reports.export', $report['key']) }}" class="row g-3 align-items-end">
                        <div class="col-sm-6">
                            <label class="form-label" for="{{ $report['key'] }}-from">From</label>
                            <input class="form-control" type="date" id="{{ $report['key'] }}-from" name="date_from" value="{{ request('date_from') }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="{{ $report['key'] }}-to">To</label>
                            <input class="form-control" type="date" id="{{ $report['key'] }}-to" name="date_to" value="{{ request('date_to') }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="{{ $report['key'] }}-status">Status</label>
                            <select class="form-select" id="{{ $report['key'] }}-status" name="status">
                                <option value="">All statuses</option>
                                @foreach ($report['statuses'] as $status)
                                    <option value="{{ $status }}">{{ str($status)->replace('_', ' ')->title() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <button class="btn btn-primary w-100" type="submit">Download CSV</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-info mb-0">No reports are available for your account.</div>
        </div>
    @endforelse
</div>
@endsection
