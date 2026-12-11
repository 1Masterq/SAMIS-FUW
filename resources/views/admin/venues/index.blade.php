@extends('layouts.app')

@section('title', 'Venue settings')

@section('content')
<h1 class="h2 mb-4">Venue settings</h1>
<div class="row g-4">
    <div class="col-12 col-lg-5">
        <section class="card samis-card"><div class="card-body">
            <h2 class="h5">Add venue</h2>
            <form method="POST" action="{{ route('admin.venues.store') }}">
                @csrf
                <div class="mb-3"><label class="form-label" for="name">Venue name</label><input class="form-control" id="name" name="name" required></div>
                <div class="mb-3"><label class="form-label" for="building">Building or area</label><input class="form-control" id="building" name="building"></div>
                <div class="mb-3"><label class="form-label" for="capacity">Capacity (optional)</label><input class="form-control" id="capacity" name="capacity" type="number" min="1"></div>
                <button class="btn btn-primary" type="submit">Save venue</button>
            </form>
        </div></section>
    </div>
    <div class="col-12 col-lg-7">
        <section class="card samis-card"><div class="card-body">
            <h2 class="h5">Configured venues</h2>
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th scope="col">Venue</th><th scope="col">Capacity</th><th scope="col">Availability</th><th scope="col"></th></tr></thead>
                <tbody>
                @forelse ($venues as $venue)
                    <tr>
                        <td>{{ $venue->building ? $venue->building.' · ' : '' }}{{ $venue->name }}</td>
                        <td>{{ $venue->capacity ?? 'Not set' }}</td>
                        <td>{{ $venue->is_active ? 'Available' : 'Unavailable' }}</td>
                        <td><form method="POST" action="{{ route('admin.venues.update', $venue) }}">@csrf @method('PUT')<input type="hidden" name="is_active" value="{{ $venue->is_active ? '0' : '1' }}"><button class="btn btn-sm btn-outline-primary" type="submit">{{ $venue->is_active ? 'Disable' : 'Enable' }}</button></form></td>
                    </tr>
                @empty
                    <tr><td class="samis-muted" colspan="4">No venues have been configured.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            {{ $venues->links() }}
        </div></section>
    </div>
</div>
@endsection
