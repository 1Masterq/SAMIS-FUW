@extends('layouts.app')

@section('title', 'Events')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div><p class="text-uppercase small fw-semibold samis-muted mb-1">Activities and approvals</p><h1 class="h2 mb-0">Events</h1></div>
    @can('create', \App\Models\Event::class)
        <a class="btn btn-primary" href="{{ route('events.create') }}">Submit event</a>
    @endcan
</div>
<section class="card samis-card"><div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th scope="col">Event</th><th scope="col">Organisation</th><th scope="col">Schedule</th><th scope="col">Venue</th><th scope="col">Status</th><th scope="col"></th></tr></thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td><strong>{{ $event->title }}</strong><br><span class="small samis-muted">{{ $event->reference }} · {{ $event->category->label }}</span></td>
                    <td>{{ $event->organisation?->name ?: 'Independent' }}</td>
                    <td>{{ $event->starts_at->format('Y-m-d H:i') }}<br><span class="small samis-muted">to {{ $event->ends_at->format('H:i') }}</span></td>
                    <td>{{ $event->venue?->name ?: 'No venue' }}</td>
                    <td><span class="badge text-bg-secondary">{{ str($event->status)->replace('_', ' ')->title() }}</span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('events.show', $event) }}">Open</a></td>
                </tr>
            @empty
                <tr><td class="text-center samis-muted py-4" colspan="6">No events are available.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $events->links() }}
</div></section>
@endsection
