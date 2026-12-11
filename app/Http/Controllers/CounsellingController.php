<?php

namespace App\Http\Controllers;

use App\Models\CounsellingAppointment;
use App\Models\CounsellingAppointmentEvent;
use App\Models\CounsellingAppointmentReschedule;
use App\Models\CounsellingAvailabilitySlot;
use App\Models\CounsellingCategory;
use App\Models\CounsellingNote;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CounsellingController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CounsellingAppointment::class);
        $user = $request->user();
        $isCounsellor = $user->hasPermission('counselling.appointments.view');
        $appointments = $isCounsellor
            ? $user->counsellingAppointmentsAsCounsellor()
                ->with(['student:id,name', 'category', 'availabilitySlot'])
                ->latest()
                ->paginate(20)
                ->withQueryString()
            : $user->counsellingAppointmentsAsStudent()
                ->with(['category', 'availabilitySlot.counsellor:id,name'])
                ->latest()
                ->paginate(20)
                ->withQueryString();

        return view('counselling.index', [
            'appointments' => $appointments,
            'isCounsellor' => $isCounsellor,
            'availableSlots' => $isCounsellor
                ? collect()
                : CounsellingAvailabilitySlot::query()
                    ->with('counsellor:id,name')
                    ->where('status', 'available')
                    ->where('starts_at', '>', now())
                    ->orderBy('starts_at')
                    ->limit(100)
                    ->get(),
            'categories' => $user->can('book', CounsellingAppointment::class)
                ? CounsellingCategory::query()->where('is_active', true)->orderBy('label')->get()
                : collect(),
        ]);
    }

    public function storeAvailability(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()->can('manageCounsellingAvailability'), 403);
        $validated = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request, $auditLogger): void {
            $counsellor = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $overlapExists = CounsellingAvailabilitySlot::query()
                ->where('counsellor_id', $counsellor->id)
                ->where('starts_at', '<', $validated['ends_at'])
                ->where('ends_at', '>', $validated['starts_at'])
                ->exists();
            abort_if($overlapExists, 409, 'This availability overlaps an existing appointment slot.');

            $slot = CounsellingAvailabilitySlot::create([
                'counsellor_id' => $counsellor->id,
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'location' => $validated['location'] ?? null,
                'status' => 'available',
            ]);
            $auditLogger->record($request->user(), 'counselling.availability_created', $slot);
        });

        return back()->with('status', 'Counsellor availability published.');
    }

    public function book(
        Request $request,
        CounsellingAvailabilitySlot $slot,
        AuditLogger $auditLogger,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->authorize('book', CounsellingAppointment::class);
        abort_unless($slot->status === 'available' && $slot->starts_at->isFuture(), 409, 'This appointment slot is no longer available.');
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('counselling_categories', 'id')->where('is_active', true)],
            'student_message' => ['nullable', 'string', 'max:8000'],
        ]);

        $appointment = DB::transaction(function () use ($validated, $slot, $request, $auditLogger): CounsellingAppointment {
            $lockedSlot = CounsellingAvailabilitySlot::query()->whereKey($slot->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedSlot->status === 'available' && $lockedSlot->starts_at->isFuture(), 409, 'This appointment slot is no longer available.');

            $appointment = CounsellingAppointment::create([
                'availability_slot_id' => $lockedSlot->id,
                'student_id' => $request->user()->id,
                'counsellor_id' => $lockedSlot->counsellor_id,
                'category_id' => $validated['category_id'],
                'student_message' => $validated['student_message'] ?? null,
                'status' => 'scheduled',
            ]);
            $lockedSlot->status = 'booked';
            $lockedSlot->save();
            $this->recordAppointmentEvent($appointment, $request->user(), 'appointment_booked', null, 'scheduled');
            $auditLogger->record($request->user(), 'counselling.appointment_booked', $appointment, [
                'status' => $appointment->status,
            ]);

            return $appointment;
        });
        $notifier->send(
            $appointment->counsellor,
            'Counselling appointment scheduled',
            'A student has booked an appointment in your published availability.',
            route('counselling.appointments.show', $appointment),
            'counselling',
        );

        return redirect()->route('counselling.appointments.show', $appointment)
            ->with('status', 'Counselling appointment booked. This service is not an emergency response service.');
    }

    public function show(Request $request, CounsellingAppointment $appointment): View
    {
        $this->authorize('view', $appointment);
        $user = $request->user();
        $appointment->load([
            'category',
            'availabilitySlot.counsellor:id,name',
            'student:id,name',
            'reschedules.proposedSlot.counsellor:id,name',
            'reschedules.requester:id,name',
            'reschedules.decider:id,name',
            'events.actor:id,name',
        ]);
        $canViewNotes = $user->can('viewNotes', $appointment);
        $note = $canViewNotes ? $appointment->confidentialNote()->first() : null;

        return view('counselling.show', [
            'appointment' => $appointment,
            'isStudent' => $appointment->student_id === $user->id,
            'canCancel' => $user->can('cancel', $appointment),
            'canRequestReschedule' => $user->can('requestReschedule', $appointment),
            'canDecideReschedule' => $user->can('decideReschedule', $appointment),
            'canRecordOutcome' => $user->can('recordOutcome', $appointment),
            'canViewNotes' => $canViewNotes,
            'canManageNotes' => $user->can('manageNotes', $appointment),
            'availableSlots' => $appointment->student_id === $user->id
                ? CounsellingAvailabilitySlot::query()
                    ->with('counsellor:id,name')
                    ->where('status', 'available')
                    ->where('starts_at', '>', now())
                    ->where('id', '<>', $appointment->availability_slot_id)
                    ->orderBy('starts_at')
                    ->limit(100)
                    ->get()
                : collect(),
            'note' => $note,
        ]);
    }

    public function requestReschedule(Request $request, CounsellingAppointment $appointment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('requestReschedule', $appointment);
        $validated = $request->validate([
            'proposed_slot_id' => ['required', 'integer', Rule::exists('counselling_availability_slots', 'id')],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $slot = CounsellingAvailabilitySlot::query()->findOrFail($validated['proposed_slot_id']);
        abort_unless($slot->status === 'available' && $slot->starts_at->isFuture(), 409, 'The requested new slot is no longer available.');
        abort_if($slot->id === $appointment->availability_slot_id, 422, 'Choose a different appointment slot.');

        DB::transaction(function () use ($validated, $slot, $appointment, $request, $auditLogger): void {
            CounsellingAppointmentReschedule::create([
                'counselling_appointment_id' => $appointment->id,
                'proposed_slot_id' => $slot->id,
                'requested_by' => $request->user()->id,
                'status' => 'pending',
                'reason' => $validated['reason'] ?? null,
            ]);
            $this->recordAppointmentEvent($appointment, $request->user(), 'reschedule_requested', $appointment->status, $appointment->status);
            $auditLogger->record($request->user(), 'counselling.reschedule_requested', $appointment, [
                'status' => $appointment->status,
            ]);
        });

        return back()->with('status', 'Rescheduling request submitted to the assigned counsellor.');
    }

    public function decideReschedule(
        Request $request,
        CounsellingAppointment $appointment,
        CounsellingAppointmentReschedule $reschedule,
        AuditLogger $auditLogger,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        abort_unless($reschedule->counselling_appointment_id === $appointment->id, 404);
        $this->authorize('decideReschedule', $appointment);
        abort_unless($reschedule->status === 'pending', 409);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $reschedule, $appointment, $request, $auditLogger): void {
            $reschedule = CounsellingAppointmentReschedule::query()
                ->whereKey($reschedule->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($reschedule->status === 'pending', 409);
            if ($validated['decision'] === 'approve') {
                $newSlot = CounsellingAvailabilitySlot::query()
                    ->whereKey($reschedule->proposed_slot_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $oldSlot = CounsellingAvailabilitySlot::query()
                    ->whereKey($appointment->availability_slot_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless($newSlot->status === 'available' && $newSlot->starts_at->isFuture(), 409, 'The requested new slot is no longer available.');

                $oldSlot->status = 'available';
                $oldSlot->save();
                $newSlot->status = 'booked';
                $newSlot->save();
                $appointment->availability_slot_id = $newSlot->id;
                $appointment->counsellor_id = $newSlot->counsellor_id;
                $appointment->save();
                $this->recordAppointmentEvent($appointment, $request->user(), 'appointment_rescheduled', 'scheduled', 'scheduled');
            }

            $reschedule->status = $validated['decision'] === 'approve' ? 'approved' : 'rejected';
            $reschedule->decided_by = $request->user()->id;
            $reschedule->decision_notes = $validated['decision_notes'] ?? null;
            $reschedule->decided_at = now();
            $reschedule->save();
            $auditLogger->record($request->user(), 'counselling.reschedule_decided', $appointment, [
                'status' => $appointment->status,
            ]);
        });
        if ($validated['decision'] === 'approve') {
            $notifier->send(
                $appointment->student,
                'Counselling appointment rescheduled',
                'Your assigned counsellor approved the requested schedule change.',
                route('counselling.appointments.show', $appointment),
                'counselling',
            );
        }

        return back()->with('status', 'Rescheduling decision recorded.');
    }

    public function cancel(Request $request, CounsellingAppointment $appointment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('cancel', $appointment);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($appointment, $request, $auditLogger): void {
            $slot = CounsellingAvailabilitySlot::query()
                ->whereKey($appointment->availability_slot_id)
                ->lockForUpdate()
                ->firstOrFail();
            $previousStatus = $appointment->status;
            $appointment->status = 'cancelled';
            $appointment->save();
            $slot->status = 'available';
            $slot->save();
            $appointment->reschedules()->where('status', 'pending')->update([
                'status' => 'cancelled',
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
            ]);
            $this->recordAppointmentEvent($appointment, $request->user(), 'appointment_cancelled', $previousStatus, 'cancelled');
            $auditLogger->record($request->user(), 'counselling.appointment_cancelled', $appointment, [
                'previous_status' => $previousStatus,
                'status' => $appointment->status,
            ]);
        });

        return redirect()->route('counselling.appointments.show', $appointment)
            ->with('status', 'Counselling appointment cancelled.');
    }

    public function recordOutcome(Request $request, CounsellingAppointment $appointment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('recordOutcome', $appointment);
        $validated = $request->validate([
            'outcome' => ['required', Rule::in(['completed', 'missed'])],
        ]);

        DB::transaction(function () use ($validated, $appointment, $request, $auditLogger): void {
            $previousStatus = $appointment->status;
            $appointment->status = $validated['outcome'];
            $appointment->save();
            $this->recordAppointmentEvent($appointment, $request->user(), 'appointment_outcome_recorded', $previousStatus, $appointment->status);
            $auditLogger->record($request->user(), 'counselling.appointment_outcome_recorded', $appointment, [
                'status' => $appointment->status,
            ]);
        });

        return back()->with('status', 'Appointment attendance recorded.');
    }

    public function saveNotes(Request $request, CounsellingAppointment $appointment, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('manageNotes', $appointment);
        $validated = $request->validate([
            'encrypted_notes' => ['required', 'string', 'min:5', 'max:12000'],
        ]);

        DB::transaction(function () use ($validated, $appointment, $request, $auditLogger): void {
            $note = CounsellingNote::updateOrCreate(
                ['counselling_appointment_id' => $appointment->id],
                [
                    'counsellor_id' => $request->user()->id,
                    'encrypted_notes' => $validated['encrypted_notes'],
                ],
            );
            $auditLogger->record($request->user(), 'counselling.confidential_note_saved', $note);
        });

        return back()->with('status', 'Confidential counselling note saved securely.');
    }

    /**
     * @param  array<string, string>  $metadata
     */
    private function recordAppointmentEvent(
        CounsellingAppointment $appointment,
        ?User $actor,
        string $event,
        ?string $fromStatus,
        ?string $toStatus,
        array $metadata = [],
    ): void {
        CounsellingAppointmentEvent::create([
            'counselling_appointment_id' => $appointment->id,
            'actor_id' => $actor?->id,
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'metadata' => $metadata,
        ]);
    }
}
