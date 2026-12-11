<?php

namespace Tests\Feature;

use App\Models\CounsellingAppointment;
use App\Models\CounsellingAvailabilitySlot;
use App\Models\CounsellingCategory;
use App\Models\CounsellingNote;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounsellingConfidentialityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_student_books_an_available_slot_and_only_assigned_counsellor_can_view_session_notes(): void
    {
        $student = $this->userWithRole('student', 'counselling-student@example.test');
        $counsellor = $this->userWithRole('counsellor', 'assigned-counsellor@example.test');
        $otherCounsellor = $this->userWithRole('counsellor', 'other-counsellor@example.test');
        $administrator = $this->userWithRole('system_administrator', 'counselling-admin@example.test');
        $slot = $this->slotFor($counsellor);
        $category = CounsellingCategory::where('name', 'academic')->firstOrFail();

        $this->actingAs($student)->post(route('counselling.booking.store', $slot), [
            'category_id' => $category->id,
            'student_message' => 'Private student message.',
        ])->assertRedirect();
        $appointment = CounsellingAppointment::firstOrFail();
        $this->assertSame('booked', $slot->fresh()->status);
        $this->assertSame('Private student message.', $appointment->fresh()->student_message);

        $this->actingAs($student)->get(route('counselling.appointments.show', $appointment))
            ->assertOk()
            ->assertSee('Private student message.')
            ->assertDontSee('Sensitive session note visible only to assigned counsellor.');

        $this->travelTo($slot->ends_at->copy()->addMinute());
        $this->actingAs($counsellor)->put(route('counselling.appointments.outcome', $appointment), [
            'outcome' => 'completed',
        ])->assertRedirect();
        $appointment->refresh();

        $this->actingAs($counsellor)->get(route('counselling.appointments.show', $appointment))
            ->assertOk()
            ->assertDontSee('Sensitive session note visible only to assigned counsellor.');
        $this->put(route('counselling.notes.update', $appointment), [
            'encrypted_notes' => 'Sensitive session note visible only to assigned counsellor.',
        ])->assertRedirect();
        $note = CounsellingNote::firstOrFail();
        $this->assertNotSame(
            'Sensitive session note visible only to assigned counsellor.',
            $note->getRawOriginal('encrypted_notes'),
        );

        $this->actingAs($student)->get(route('counselling.appointments.show', $appointment))
            ->assertOk()
            ->assertDontSee('Sensitive session note visible only to assigned counsellor.');
        $this->actingAs($otherCounsellor)->get(route('counselling.appointments.show', $appointment))
            ->assertForbidden();
        $this->actingAs($administrator)->get(route('counselling.appointments.show', $appointment))
            ->assertForbidden();

        $this->actingAs($otherCounsellor)->put(route('counselling.notes.update', $appointment), [
            'encrypted_notes' => 'Unauthorized note access attempt.',
        ])->assertForbidden();
    }

    public function test_two_students_cannot_book_the_same_slot(): void
    {
        $student = $this->userWithRole('student', 'slot-student@example.test');
        $otherStudent = $this->userWithRole('student', 'slot-other-student@example.test');
        $counsellor = $this->userWithRole('counsellor', 'slot-counsellor@example.test');
        $slot = $this->slotFor($counsellor);
        $category = CounsellingCategory::where('name', 'career')->firstOrFail();
        $payload = ['category_id' => $category->id];

        $this->actingAs($student)->post(route('counselling.booking.store', $slot), $payload)->assertRedirect();
        $this->actingAs($otherStudent)->post(route('counselling.booking.store', $slot), $payload)
            ->assertStatus(409);

        $this->assertDatabaseCount('counselling_appointments', 1);
        $this->assertSame('booked', $slot->fresh()->status);
    }

    public function test_rescheduling_requires_counsellor_approval_and_releases_the_old_slot(): void
    {
        $student = $this->userWithRole('student', 'reschedule-student@example.test');
        $counsellor = $this->userWithRole('counsellor', 'reschedule-counsellor@example.test');
        $oldSlot = $this->slotFor($counsellor);
        $newSlot = CounsellingAvailabilitySlot::create([
            'counsellor_id' => $counsellor->id,
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
            'status' => 'available',
        ]);
        $appointment = CounsellingAppointment::create([
            'availability_slot_id' => $oldSlot->id,
            'student_id' => $student->id,
            'counsellor_id' => $counsellor->id,
            'category_id' => CounsellingCategory::where('name', 'personal')->firstOrFail()->id,
            'status' => 'scheduled',
        ]);
        $oldSlot->update(['status' => 'booked']);

        $this->actingAs($student)->post(route('counselling.reschedules.store', $appointment), [
            'proposed_slot_id' => $newSlot->id,
            'reason' => 'The original time no longer works.',
        ])->assertRedirect();

        $this->actingAs($student)->put(route('counselling.reschedules.decision', [
            $appointment,
            $appointment->reschedules()->firstOrFail(),
        ]), [
            'decision' => 'approve',
        ])->assertForbidden();

        $this->actingAs($counsellor)->put(route('counselling.reschedules.decision', [
            $appointment,
            $appointment->reschedules()->firstOrFail(),
        ]), [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertSame($newSlot->id, $appointment->fresh()->availability_slot_id);
        $this->assertSame('available', $oldSlot->fresh()->status);
        $this->assertSame('booked', $newSlot->fresh()->status);
    }

    private function userWithRole(string $roleName, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail(), ['assigned_at' => now()]);

        return $user;
    }

    private function slotFor(User $counsellor): CounsellingAvailabilitySlot
    {
        return CounsellingAvailabilitySlot::create([
            'counsellor_id' => $counsellor->id,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHour(),
            'location' => 'Counselling suite',
            'status' => 'available',
        ]);
    }
}
