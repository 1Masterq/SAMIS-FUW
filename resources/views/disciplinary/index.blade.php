@extends('layouts.app')

@section('title', 'Disciplinary cases')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Student Affairs</p>
        <h1 class="h2 mb-1">Disciplinary cases</h1>
        <p class="samis-muted mb-0">Access is limited to the assigned roles and participants permitted to see case status.</p>
    </div>
    @can('report', \App\Models\DisciplinaryCase::class)
        <a class="btn btn-primary" href="{{ route('disciplinary.create') }}">Submit a report</a>
    @endcan
</div>

<section class="card samis-card">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end mb-3">
            <div class="col-sm-8 col-md-5">
                <label class="form-label" for="status">Filter by status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (['reported', 'under_review', 'assigned', 'investigation_ongoing', 'awaiting_response', 'hearing_scheduled', 'committee_review', 'decision_pending', 'appealed', 'closed', 'dismissed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Apply filter</button></div>
        </form>

        @if ($cases->isEmpty())
            <div class="text-center py-5">
                <h2 class="h5">No cases to display</h2>
                <p class="samis-muted mb-0">Cases available to your account will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th scope="col">Reference</th><th scope="col">Category</th><th scope="col">Incident date</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($cases as $case)
                            <tr>
                                <td class="fw-semibold">{{ $case->reference }}</td>
                                <td>{{ $case->category->label }}</td>
                                <td>{{ $case->incident_at?->format('M j, Y') ?? 'Not recorded' }}</td>
                                <td><span class="badge text-bg-secondary">{{ str($case->status)->replace('_', ' ')->title() }}</span></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('disciplinary.show', $case) }}">Open case</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $cases->links() }}
        @endif
    </div>
</section>
@endsection
