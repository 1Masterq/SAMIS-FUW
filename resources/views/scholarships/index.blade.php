@extends('layouts.app')

@section('title', 'Scholarships and bursaries')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Student support</p>
        <h1 class="h2 mb-1">Scholarships and bursaries</h1>
        <p class="samis-muted mb-0">Review current opportunities and their stated eligibility requirements.</p>
    </div>
    @can('create', \App\Models\ScholarshipOpportunity::class)
        <a class="btn btn-primary" href="{{ route('scholarships.create') }}">Create opportunity</a>
    @endcan
</div>

<section class="card samis-card">
    <div class="card-body">
        @if ($opportunities->isEmpty())
            <div class="text-center py-5">
                <h2 class="h5">No opportunities are available</h2>
                <p class="samis-muted mb-0">Published opportunities will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th scope="col">Opportunity</th><th scope="col">Category</th><th scope="col">Application period</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($opportunities as $opportunity)
                            <tr>
                                <td class="fw-semibold">{{ $opportunity->title }}</td>
                                <td>{{ $opportunity->category->label }}</td>
                                <td>{{ $opportunity->opens_at->format('M j, Y') }} – {{ $opportunity->closes_at->format('M j, Y') }}</td>
                                <td><span class="badge text-bg-secondary">{{ str($opportunity->status)->title() }}</span></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('scholarships.show', $opportunity) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $opportunities->links() }}
        @endif
    </div>
</section>
@endsection
