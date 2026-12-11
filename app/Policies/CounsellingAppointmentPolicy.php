<?php

namespace App\Policies;

use App\Models\CounsellingAppointment;
use App\Models\User;

class CounsellingAppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('counselling.appointments.view')
            || $user->hasPermission('counselling.book');
    }

    public function view(User $user, CounsellingAppointment $appointment): bool
    {
        return $appointment->student_id === $user->id
            || ($user->hasPermission('counselling.appointments.view')
                && $appointment->counsellor_id === $user->id);
    }

    public function book(User $user): bool
    {
        return $user->hasPermission('counselling.book');
    }

    public function manageAvailability(User $user): bool
    {
        return $user->hasPermission('counselling.availability.manage');
    }

    public function manage(User $user, CounsellingAppointment $appointment): bool
    {
        return $user->hasPermission('counselling.appointments.manage')
            && $appointment->counsellor_id === $user->id;
    }

    public function cancel(User $user, CounsellingAppointment $appointment): bool
    {
        return $appointment->status === 'scheduled'
            && $appointment->availabilitySlot?->starts_at->isFuture()
            && ($appointment->student_id === $user->id
                || ($user->hasPermission('counselling.appointments.manage')
                    && $appointment->counsellor_id === $user->id));
    }

    public function requestReschedule(User $user, CounsellingAppointment $appointment): bool
    {
        return $appointment->status === 'scheduled'
            && $appointment->student_id === $user->id
            && $appointment->availabilitySlot?->starts_at->isFuture()
            && ! $appointment->reschedules()->where('status', 'pending')->exists();
    }

    public function decideReschedule(User $user, CounsellingAppointment $appointment): bool
    {
        return $user->hasPermission('counselling.appointments.manage')
            && $appointment->counsellor_id === $user->id
            && $appointment->reschedules()->where('status', 'pending')->exists();
    }

    public function recordOutcome(User $user, CounsellingAppointment $appointment): bool
    {
        return $this->manage($user, $appointment)
            && in_array($appointment->status, ['scheduled', 'completed'], true)
            && $appointment->availabilitySlot?->starts_at->isPast();
    }

    public function viewNotes(User $user, CounsellingAppointment $appointment): bool
    {
        return $user->hasPermission('counselling.notes.view')
            && $appointment->counsellor_id === $user->id;
    }

    public function manageNotes(User $user, CounsellingAppointment $appointment): bool
    {
        return $user->hasPermission('counselling.notes.manage')
            && $appointment->counsellor_id === $user->id
            && in_array($appointment->status, ['completed', 'missed'], true);
    }
}
