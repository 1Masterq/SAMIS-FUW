@extends('layouts.app')

@section('title', 'Counselling appointments')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Confidential support</p>
        <h1 class="h2 mb-1">{{ $isCounsellor ? 'Counsellor appointments' : 'Counselling appointments' }}</h1>
        <p class="samis-muted mb-0">Appointments are confidential. This service is not an emergency response service.</p>
    </div>
</div>

@if (! $isCounsellor)
    <div class="alert alert-warning" role="note">If you or someone else is in immediate danger, contact the university's designated emergency service. Do not rely on this appointment system for urgent response.</div>
@endif

@if ($isCounsellor)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Publish appointment availability</h2>
        <form method="POST" action="{{ route('counselling.availability.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="starts_at">Start time</label>
                <input class="form-control" id="starts_at" name="starts_at" type="datetime-local" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="ends_at">End time</label>
                <input class="form-control" id="ends_at" name="ends_at" type="datetime-local" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="location">Location (optional)</label>
                <input class="form-control" id="location" name="location" maxlength="255">
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Publish availability</button></div>
        </form>
    </div></section>
@else
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Available appointment slots</h2>
        @forelse ($availableSlots as $slot)
            <article class="border-bottom py-3">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                    <div>
                        <p class="mb-1"><strong>{{ $slot->starts_at->format('D, M j, Y · g:i A') }}</strong> – {{ $slot->ends_at->format('g:i A') }}</p>
                        <p class="small samis-muted mb-0">{{ $slot->counsellor->name }} · {{ $slot->location ?: 'Location provided after booking' }}</p>
                    </div>
                    <form method="POST" action="{{ route('counselling.booking.store', $slot) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col">
                            <label class="form-label small" for="category-{{ $slot->id }}">Appointment category</label>
                            <select class="form-select" id="category-{{ $slot->id }}" name="category_id" required>
                                <option value="">Select category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small" for="message-{{ $slot->id }}">Message for counsellor (optional)</label>
                            <textarea class="form-control" id="message-{{ $slot->id }}" name="student_message" rows="2" maxlength="8000"></textarea>
                        </div>
                        <div class="col-auto"><button class="btn btn-primary" type="submit">Book slot</button></div>
                    </form>
                </div>
            </article>
        @empty
            <p class="samis-muted mb-0">There are no future appointment slots currently available.</p>
        @endforelse
    </div></section>
@endif

<section class="card samis-card"><div class="card-body">
    <h2 class="h5">{{ $isCounsellor ? 'Assigned appointments' : 'Your appointments' }}</h2>
    @if ($appointments->isEmpty())
        <p class="samis-muted mb-0">Appointments will appear here when available.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr>@if ($isCounsellor)<th scope="col">Student</th>@endif<th scope="col">Category</th><th scope="col">Date and time</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            @if ($isCounsellor)<td>{{ $appointment->student->name }}</td>@endif
                            <td>{{ $appointment->category->label }}</td>
                            <td>{{ $appointment->availabilitySlot->starts_at->format('M j, Y g:i A') }}</td>
                            <td><span class="badge text-bg-secondary">{{ str($appointment->status)->replace('_', ' ')->title() }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('counselling.appointments.show', $appointment) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $appointments->links() }}
    @endif
</div></section>
@endsection
