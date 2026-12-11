@extends('layouts.app')

@section('title', 'Counselling appointment')

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('counselling.index') }}">Back to appointments</a>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mt-2">
        <div>
            <p class="text-uppercase small fw-semibold samis-muted mb-1">Confidential counselling</p>
            <h1 class="h2 mb-1">{{ $appointment->category->label }} appointment</h1>
            <p class="samis-muted mb-0">{{ $appointment->availabilitySlot->starts_at->format('D, M j, Y · g:i A') }} – {{ $appointment->availabilitySlot->ends_at->format('g:i A') }}</p>
        </div>
        <span class="badge text-bg-secondary fs-6">{{ str($appointment->status)->replace('_', ' ')->title() }}</span>
    </div>
</div>

<div class="alert alert-warning" role="note">This appointment service is not an emergency response service. For immediate danger, contact the university's designated emergency service.</div>

<section class="card samis-card mb-4"><div class="card-body">
    <h2 class="h5">Appointment details</h2>
    @if ($isStudent)
        <p><strong>Counsellor:</strong> {{ $appointment->availabilitySlot->counsellor->name }}</p>
    @else
        <p><strong>Student:</strong> {{ $appointment->student->name }}</p>
    @endif
    <p><strong>Location:</strong> {{ $appointment->availabilitySlot->location ?: 'To be confirmed by the counsellor' }}</p>
    @if ($appointment->student_message)
        <div class="border-top pt-3">
            <h3 class="h6">Private appointment message</h3>
            <p class="mb-0 text-break">{!! nl2br(e($appointment->student_message)) !!}</p>
        </div>
    @endif
</div></section>

@if ($canCancel)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Cancel appointment</h2>
        <form method="POST" action="{{ route('counselling.appointments.cancel', $appointment) }}" class="row g-2 align-items-end">
            @csrf
            @method('PUT')
            <div class="col-md-8">
                <label class="form-label" for="cancel-reason">Reason (shared with assigned counsellor)</label>
                <input class="form-control" id="cancel-reason" name="reason" maxlength="2000" required>
            </div>
            <div class="col-auto"><button class="btn btn-outline-danger" type="submit">Cancel appointment</button></div>
        </form>
    </div></section>
@endif

@if ($canRequestReschedule)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Request a reschedule</h2>
        <p class="samis-muted">Your current appointment remains in place until the counsellor approves this request.</p>
        <form method="POST" action="{{ route('counselling.reschedules.store', $appointment) }}" class="row g-3">
            @csrf
            <div class="col-md-8">
                <label class="form-label" for="proposed_slot_id">Requested new slot</label>
                <select class="form-select" id="proposed_slot_id" name="proposed_slot_id" required>
                    <option value="">Select an available slot</option>
                    @foreach ($availableSlots as $slot)
                        <option value="{{ $slot->id }}">{{ $slot->starts_at->format('M j, Y g:i A') }} – {{ $slot->ends_at->format('g:i A') }} · {{ $slot->counsellor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="reschedule-reason">Reason (optional)</label>
                <input class="form-control" id="reschedule-reason" name="reason" maxlength="2000">
            </div>
            <div class="col-12"><button class="btn btn-outline-primary" type="submit">Submit reschedule request</button></div>
        </form>
    </div></section>
@endif

@if ($appointment->reschedules->isNotEmpty())
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Reschedule requests</h2>
        @foreach ($appointment->reschedules as $reschedule)
            <article class="border-bottom py-3">
                <p class="mb-1"><strong>{{ $reschedule->proposedSlot->starts_at->format('M j, Y g:i A') }}</strong> · {{ $reschedule->proposedSlot->counsellor->name }} · {{ str($reschedule->status)->title() }}</p>
                @if ($reschedule->reason)<p class="mb-2">{{ $reschedule->reason }}</p>@endif
                @if ($canDecideReschedule && $reschedule->status === 'pending')
                    <form method="POST" action="{{ route('counselling.reschedules.decision', [$appointment, $reschedule]) }}" class="d-flex flex-wrap gap-2">
                        @csrf
                        @method('PUT')
                        <label class="visually-hidden" for="decision-{{ $reschedule->id }}">Decision</label>
                        <select class="form-select form-select-sm w-auto" id="decision-{{ $reschedule->id }}" name="decision">
                            <option value="approve">Approve</option>
                            <option value="reject">Decline</option>
                        </select>
                        <label class="visually-hidden" for="decision-notes-{{ $reschedule->id }}">Decision notes</label>
                        <input class="form-control form-control-sm w-auto" id="decision-notes-{{ $reschedule->id }}" name="decision_notes" maxlength="2000" placeholder="Optional notes">
                        <button class="btn btn-sm btn-outline-primary" type="submit">Record decision</button>
                    </form>
                @endif
            </article>
        @endforeach
    </div></section>
@endif

@if ($canRecordOutcome)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Record appointment attendance</h2>
        <form method="POST" action="{{ route('counselling.appointments.outcome', $appointment) }}" class="d-flex flex-wrap gap-2">
            @csrf
            @method('PUT')
            <label class="visually-hidden" for="outcome">Appointment outcome</label>
            <select class="form-select w-auto" id="outcome" name="outcome">
                <option value="completed">Attended and completed</option>
                <option value="missed">Missed</option>
            </select>
            <button class="btn btn-primary" type="submit">Save outcome</button>
        </form>
    </div></section>
@endif

@if ($canViewNotes)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Restricted counselling record</h2>
        <p class="small samis-muted">Encrypted at rest. Available only to the assigned counsellor.</p>
        @if ($note)
            <p class="text-break">{!! nl2br(e($note->encrypted_notes)) !!}</p>
        @else
            <p class="samis-muted">No session note has been recorded.</p>
        @endif
        @if ($canManageNotes)
            <form method="POST" action="{{ route('counselling.notes.update', $appointment) }}">
                @csrf
                @method('PUT')
                <label class="form-label" for="encrypted_notes">Session notes</label>
                <textarea class="form-control mb-2" id="encrypted_notes" name="encrypted_notes" rows="5" minlength="5" maxlength="12000" required>{{ old('encrypted_notes', $note?->encrypted_notes) }}</textarea>
                <button class="btn btn-outline-primary" type="submit">Save encrypted note</button>
            </form>
        @endif
    </div></section>
@endif

<section class="card samis-card"><div class="card-body">
    <h2 class="h5">Appointment history</h2>
    @forelse ($appointment->events as $event)
        <p class="border-bottom py-2 mb-0">
            {{ str($event->event)->replace('_', ' ')->title() }} · {{ $event->created_at->format('M j, Y g:i A') }}
            @if ($event->actor) · {{ $event->actor->name }}@endif
        </p>
    @empty
        <p class="samis-muted mb-0">No status changes recorded.</p>
    @endforelse
</div></section>
@endsection
