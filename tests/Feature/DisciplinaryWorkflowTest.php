<?php

namespace Tests\Feature;

use App\Models\DisciplinaryCase;
use App\Models\DisciplinaryCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisciplinaryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_case_moves_through_review_hearing_decision_and_appeal_with_role_checks(): void
    {
        $student = $this->userWithRole('student', 'case-student@example.test');
        $officer = $this->userWithRole('student_affairs_officer', 'case-officer@example.test');
        $investigator = $this->userWithRole('assigned_investigator', 'case-investigator@example.test');
        $committee = $this->userWithRole('disciplinary_committee_member', 'case-committee@example.test');
        $dean = $this->userWithRole('dean_of_student_affairs', 'case-dean@example.test');
        $category = DisciplinaryCategory::where('name', 'harassment')->firstOrFail();

        $this->actingAs($student)->post(route('disciplinary.store'), [
            'category_id' => $category->id,
            'incident_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'description' => 'A detailed account of an incident for the test workflow.',
        ])->assertRedirect();
        $case = DisciplinaryCase::firstOrFail();

        $this->actingAs($officer)->post(route('disciplinary.review', $case), [
            'decision' => 'advance',
            'comments' => 'Internal review note not visible to the student.',
        ])->assertRedirect();
        $this->assertSame('under_review', $case->fresh()->status);

        $this->post(route('disciplinary.assign', $case), [
            'investigator_id' => $investigator->id,
            'respondent_id' => $student->id,
        ])->assertRedirect();

        $this->actingAs($investigator)->post(route('disciplinary.investigation', $case), [
            'entry_type' => 'awaiting_response',
            'content' => 'Please provide a written response to the reported incident.',
        ])->assertRedirect();
        $this->assertSame('awaiting_response', $case->fresh()->status);

        $this->actingAs($student)->post(route('disciplinary.response', $case), [
            'content' => 'This is the student response to the report.',
        ])->assertRedirect();
        $this->assertSame('investigation_ongoing', $case->fresh()->status);

        $this->actingAs($officer)->post(route('disciplinary.hearings.store', $case), [
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'location' => 'Private hearing room',
        ])->assertRedirect();

        $this->put(route('disciplinary.hearings.update', $case), [
            'status' => 'held',
            'attendance_notes' => 'Attendance was recorded.',
        ])->assertRedirect();
        $this->assertSame('committee_review', $case->fresh()->status);

        $this->actingAs($committee)->post(route('disciplinary.decisions.store', $case), [
            'proposed_outcome' => 'Committee proposed outcome for review.',
            'reasoning' => 'Reasoning recorded for an authorized human review.',
        ])->assertRedirect();
        $decision = $case->decisions()->firstOrFail();

        $this->actingAs($student)->get(route('disciplinary.show', $case))
            ->assertOk()
            ->assertDontSee('Internal review note not visible to the student.')
            ->assertDontSee('Please provide a written response to the reported incident.');

        $this->actingAs($dean)->put(route('disciplinary.decisions.finalize', $decision), [
            'decision' => 'approve',
            'approved_outcome' => 'Authorized outcome entered by the dean.',
            'approval_notes' => 'Reviewed the recommendation.',
        ])->assertRedirect();
        $this->assertSame('closed', $case->fresh()->status);

        $this->actingAs($student)->post(route('disciplinary.appeals.store', $case), [
            'grounds' => 'The student requests review on these stated grounds.',
        ])->assertRedirect();
        $this->assertSame('appealed', $case->fresh()->status);

        $this->actingAs($dean)->put(route('disciplinary.appeals.update', $case), [
            'decision' => 'uphold',
            'outcome' => 'Appeal reviewed and the original decision is upheld.',
        ])->assertRedirect();
        $this->assertSame('closed', $case->fresh()->status);
        $this->assertDatabaseHas('disciplinary_appeals', [
            'disciplinary_case_id' => $case->id,
            'status' => 'rejected',
        ]);
    }

    public function test_anonymous_report_does_not_store_reporter_identity(): void
    {
        $student = $this->userWithRole('student', 'anonymous-reporter@example.test');
        $category = DisciplinaryCategory::where('name', 'theft')->firstOrFail();

        $this->actingAs($student)->post(route('disciplinary.store'), [
            'category_id' => $category->id,
            'description' => 'A report submitted anonymously for this workflow test.',
            'is_anonymous_report' => '1',
        ])->assertRedirect(route('disciplinary.index'));

        $case = DisciplinaryCase::firstOrFail();
        $this->assertTrue($case->is_anonymous_report);
        $this->assertNull($case->reported_by);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'disciplinary.case_reported',
            'actor_id' => null,
            'auditable_id' => (string) $case->id,
        ]);
        $this->actingAs($student)->get(route('disciplinary.show', $case))->assertForbidden();
    }

    public function test_security_personnel_see_only_their_assigned_limited_summary(): void
    {
        $officer = $this->userWithRole('student_affairs_officer', 'safety-officer@example.test');
        $security = $this->userWithRole('security_personnel', 'security@example.test');
        $case = DisciplinaryCase::create([
            'category_id' => DisciplinaryCategory::where('name', 'threats')->firstOrFail()->id,
            'reported_by' => $officer->id,
            'reference' => 'SAMIS-DIS-SAFETY01',
            'status' => 'under_review',
            'incident_at' => now()->subHour(),
            'location' => 'North entrance',
            'description' => 'Confidential narrative must not be visible to security personnel.',
        ]);

        $this->actingAs($officer)->post(route('disciplinary.assign-security', $case), [
            'security_personnel_id' => $security->id,
        ])->assertRedirect();

        $this->actingAs($security)->get(route('disciplinary.show', $case))
            ->assertOk()
            ->assertSee('Limited safety summary')
            ->assertSee('North entrance')
            ->assertDontSee('Confidential narrative must not be visible to security personnel.');
        $this->actingAs($security)->get(route('disciplinary.show', $case))->assertOk();
    }

    private function userWithRole(string $roleName, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail(), ['assigned_at' => now()]);

        return $user;
    }
}
