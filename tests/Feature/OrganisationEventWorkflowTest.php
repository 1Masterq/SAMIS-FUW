<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\OrganisationCategory;
use App\Models\OrganisationMembership;
use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationEventWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_organisation_registration_requires_officer_review_and_dean_decision(): void
    {
        $student = $this->userWithRole('student', 'student-org@example.test');
        $officer = $this->userWithRole('student_affairs_officer', 'officer@example.test');
        $dean = $this->userWithRole('dean_of_student_affairs', 'dean@example.test');
        $category = OrganisationCategory::where('name', 'academic')->firstOrFail();

        $this->actingAs($student)->post(route('organisations.store'), [
            'category_id' => $category->id,
            'name' => 'Example Academic Society',
            'purpose' => 'Support academic learning and peer discussion.',
            'faculty' => 'Faculty supplied by applicant',
        ])->assertRedirect();

        $organisation = Organisation::where('name', 'Example Academic Society')->firstOrFail();
        $this->assertSame('submitted', $organisation->status);

        $this->actingAs($officer)->post(route('organisations.review', $organisation), [
            'decision' => 'recommend',
            'comments' => 'Forwarded for final review.',
        ])->assertRedirect();
        $this->assertSame('awaiting_approval', $organisation->fresh()->status);

        $this->actingAs($officer)->post(route('organisations.decision', $organisation), [
            'decision' => 'approved',
        ])->assertForbidden();

        $this->actingAs($dean)->post(route('organisations.decision', $organisation), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame('approved', $organisation->fresh()->status);
        $this->assertDatabaseCount('organisation_reviews', 2);
    }

    public function test_executives_can_decide_membership_requests_only_for_their_organisation(): void
    {
        $manager = $this->userWithRole('student_affairs_officer', 'manager@example.test');
        $executive = $this->userWithRole('student', 'executive@example.test');
        $member = $this->userWithRole('student', 'member@example.test');
        $organisation = $this->approvedOrganisation($manager);

        $this->actingAs($manager)->post(route('organisations.executives.store', $organisation), [
            'user_id' => $executive->id,
            'position' => 'President',
        ])->assertRedirect();

        $this->actingAs($member)->post(route('organisations.memberships.store', $organisation))
            ->assertRedirect();
        $membership = OrganisationMembership::where('organisation_id', $organisation->id)
            ->where('user_id', $member->id)
            ->firstOrFail();

        $this->actingAs($executive)
            ->put(route('organisations.memberships.decision', [$organisation, $membership]), [
                'decision' => 'active',
            ])
            ->assertRedirect();

        $this->assertSame('active', $membership->fresh()->status);
        $this->assertNotNull($membership->fresh()->joined_at);
    }

    public function test_student_cannot_read_another_students_private_event(): void
    {
        $owner = $this->userWithRole('student', 'event-owner@example.test');
        $otherStudent = $this->userWithRole('student', 'other-student@example.test');
        $event = $this->createEvent($owner);

        $this->actingAs($otherStudent)->get(route('events.show', $event))->assertForbidden();
    }

    public function test_event_submission_rejects_overlapping_venue_reservations(): void
    {
        $student = $this->userWithRole('student', 'event-student@example.test');
        $venue = Venue::create([
            'name' => 'Test Venue',
            'capacity' => 80,
            'is_active' => true,
        ]);
        $category = EventCategory::where('name', 'workshop')->firstOrFail();
        $start = now()->addDays(2)->setTime(9, 0);
        $end = $start->copy()->addHours(2);
        $payload = [
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Student Workshop',
            'description' => 'A test event for room scheduling.',
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $end->format('Y-m-d H:i:s'),
            'expected_attendance' => 40,
            'risk_level' => 'standard',
        ];

        $this->actingAs($student)->post(route('events.store'), $payload)->assertRedirect();
        $this->assertDatabaseCount('events', 1);

        $payload['title'] = 'Overlapping Workshop';
        $payload['starts_at'] = $start->copy()->addHour()->format('Y-m-d H:i:s');
        $payload['ends_at'] = $end->copy()->addHour()->format('Y-m-d H:i:s');

        $this->post(route('events.store'), $payload)->assertSessionHasErrors('venue_id');
        $this->assertDatabaseCount('events', 1);
    }

    public function test_event_approval_and_completion_report_are_recorded(): void
    {
        $student = $this->userWithRole('student', 'event-applicant@example.test');
        $officer = $this->userWithRole('student_affairs_officer', 'event-officer@example.test');
        $dean = $this->userWithRole('dean_of_student_affairs', 'event-dean@example.test');
        $event = $this->createEvent($student);

        $this->actingAs($officer)->post(route('events.review', $event), [
            'decision' => 'recommend',
            'comments' => 'Reviewed for final approval.',
        ])->assertRedirect();

        $this->actingAs($dean)->post(route('events.decision', $event), [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->actingAs($student)->post(route('events.completion', $event), [
            'summary' => 'The event was completed.',
            'actual_attendance' => 32,
        ])->assertRedirect();

        $this->assertSame('completed', $event->fresh()->status);
        $this->assertDatabaseHas('event_completion_reports', [
            'event_id' => $event->id,
            'actual_attendance' => 32,
        ]);
    }

    private function userWithRole(string $roleName, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $role = Role::where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role, ['assigned_at' => now()]);

        return $user;
    }

    private function approvedOrganisation(User $creator): Organisation
    {
        return Organisation::create([
            'category_id' => OrganisationCategory::where('name', 'academic')->firstOrFail()->id,
            'created_by' => $creator->id,
            'approved_by' => $creator->id,
            'registration_code' => 'SAMIS-ORG-TEST01',
            'name' => 'Approved Test Organisation',
            'purpose' => 'Test purpose.',
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    private function createEvent(User $creator): Event
    {
        return Event::create([
            'created_by' => $creator->id,
            'category_id' => EventCategory::where('name', 'workshop')->firstOrFail()->id,
            'reference' => 'SAMIS-EVT-'.str()->upper(str()->random(10)),
            'title' => 'Example Student Event',
            'description' => 'An event used for a workflow test.',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
            'risk_level' => 'standard',
            'status' => 'submitted',
        ]);
    }
}
