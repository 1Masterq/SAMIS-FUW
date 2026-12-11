@extends('layouts.app')

@section('title', 'Organisations')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Student groups</p>
        <h1 class="h2 mb-0">Organisations</h1>
    </div>
    @can('create', \App\Models\Organisation::class)
        <a class="btn btn-primary" href="{{ route('organisations.create') }}">Register organisation</a>
    @endcan
</div>

<section class="card samis-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th scope="col">Organisation</th><th scope="col">Category</th><th scope="col">Members</th><th scope="col">Status</th><th scope="col"></th></tr></thead>
                <tbody>
                @forelse ($organisations as $organisation)
                    <tr>
                        <td><strong>{{ $organisation->name }}</strong><br><span class="small samis-muted">{{ $organisation->registration_code }}</span></td>
                        <td>{{ $organisation->category->label }}</td>
                        <td>{{ $organisation->memberships_count }}</td>
                        <td><span class="badge text-bg-secondary">{{ str($organisation->status)->replace('_', ' ')->title() }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('organisations.show', $organisation) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td class="text-center samis-muted py-4" colspan="5">No organisations are available.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $organisations->links() }}
    </div>
</section>
@endsection
