<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipCategory;
use App\Models\ScholarshipOpportunity;
use App\Models\User;
use App\Models\WelfareCategory;
use App\Models\WelfareRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScholarshipWelfareWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_scholarship_application_is_private_and_requires_committee_assessment_before_award(): void
    {
        $officer = $this->userWithRole('student_affairs_officer', 'scholarship-officer@example.test');
        $student = $this->userWithRole('student', 'scholarship-student@example.test');
        $otherStudent = $this->userWithRole('student', 'other-scholarship-student@example.test');
        $dean = $this->userWithRole('dean_of_student_affairs', 'scholarship-dean@example.test');

        $this->actingAs($officer)->post(route('scholarships.store'), [
            'category_id' => ScholarshipCategory::where('name', 'merit')->firstOrFail()->id,
            'title' => 'Merit award',
            'description' => 'Financial support for students meeting published criteria.',
            'eligibility_criteria' => 'Eligibility is assessed by an authorized committee.',
            'award_amount' => '500.00',
            'academic_session' => '2026/2027',
            'opens_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            'closes_at' => now()->addDays(15)->format('Y-m-d H:i:s'),
        ])->assertRedirect();
        $opportunity = ScholarshipOpportunity::firstOrFail();
        $this->assertSame('draft', $opportunity->status);

        $this->post(route('scholarships.publish', $opportunity))->assertRedirect();
        $this->assertSame('published', $opportunity->fresh()->status);

        $this->actingAs($student)->post(route('scholarships.applications.store', $opportunity), [
            'application_response' => 'I am applying with a response to the published opportunity criteria.',
        ])->assertRedirect();
        $application = ScholarshipApplication::firstOrFail();
        $this->assertSame('submitted', $application->status);

        $this->post(route('scholarships.applications.store', $opportunity), [
            'application_response' => 'This duplicate application should be rejected.',
        ])->assertStatus(409);

        $this->actingAs($otherStudent)->get(route('scholarships.applications.show', $application))
            ->assertForbidden();

        $this->actingAs($officer)->post(route('scholarships.applications.review', $application), [
            'eligibility_assessment' => 'eligible',
            'score' => '87.50',
            'comments' => 'Confidential committee assessment not visible to applicants.',
        ])->assertRedirect();

        $this->actingAs($student)->get(route('scholarships.applications.show', $application))
            ->assertOk()
            ->assertDontSee('Confidential committee assessment not visible to applicants.')
            ->assertDontSee('87.50');

        $this->actingAs($otherStudent)->post(route('scholarships.applications.decision', $application), [
            'decision' => 'award',
            'amount' => '300.00',
            'decision_reason' => 'Unauthorized award attempt.',
        ])->assertForbidden();

        $this->actingAs($dean)->post(route('scholarships.applications.decision', $application), [
            'decision' => 'award',
            'amount' => '600.00',
            'decision_reason' => 'This amount exceeds the published opportunity limit.',
        ])->assertSessionHasErrors('amount');
        $this->assertSame('under_review', $application->fresh()->status);

        $this->post(route('scholarships.applications.decision', $application), [
            'decision' => 'award',
            'amount' => '450.00',
            'decision_reason' => 'Award approved by the authorized reviewer.',
        ])->assertRedirect();

        $this->assertSame('awarded', $application->fresh()->status);
        $this->assertDatabaseHas('scholarship_awards', [
            'scholarship_application_id' => $application->id,
            'amount' => '450.00',
            'payment_status' => 'pending',
        ]);
    }

    public function test_scholarship_award_requires_eligible_assessment(): void
    {
        $officer = $this->userWithRole('student_affairs_officer', 'ineligible-officer@example.test');
        $student = $this->userWithRole('student', 'ineligible-student@example.test');
        $dean = $this->userWithRole('dean_of_student_affairs', 'ineligible-dean@example.test');
        $opportunity = $this->publishedOpportunity($officer);
        $application = $this->applyAs($student, $opportunity);

        $this->actingAs($officer)->post(route('scholarships.applications.review', $application), [
            'eligibility_assessment' => 'ineligible',
            'comments' => 'The submitted application does not meet the stated criteria.',
        ])->assertRedirect();

        $this->actingAs($dean)->post(route('scholarships.applications.decision', $application), [
            'decision' => 'award',
            'amount' => '10.00',
            'decision_reason' => 'Attempted award despite ineligibility.',
        ])->assertStatus(422);
        $this->assertSame('under_review', $application->fresh()->status);
    }

    public function test_welfare_request_notes_are_confidential_and_assistance_requires_approval(): void
    {
        $student = $this->userWithRole('student', 'welfare-student@example.test');
        $otherStudent = $this->userWithRole('student', 'other-welfare-student@example.test');
        $officer = $this->userWithRole('welfare_officer', 'welfare-officer@example.test');
        $dean = $this->userWithRole('dean_of_student_affairs', 'welfare-dean@example.test');

        $this->actingAs($student)->post(route('welfare.store'), [
            'category_id' => WelfareCategory::where('name', 'financial_hardship')->firstOrFail()->id,
            'urgency' => 'high',
            'description' => 'I need confidential support to address an immediate financial hardship.',
            'requested_amount' => '200.00',
        ])->assertRedirect();
        $welfareRequest = WelfareRequest::firstOrFail();

        $this->actingAs($otherStudent)->get(route('welfare.show', $welfareRequest))
            ->assertForbidden();

        $this->actingAs($officer)->post(route('welfare.assign', $welfareRequest), [
            'officer_id' => $officer->id,
        ])->assertRedirect();

        $this->actingAs($officer)->post(route('welfare.assessment', $welfareRequest), [
            'recommendation' => 'recommend',
            'recommended_amount' => '150.00',
            'summary' => 'Assessment summary visible only to the assigned welfare officer.',
            'confidential_note' => 'Private note hidden from students and the dean.',
        ])->assertRedirect();

        $this->actingAs($student)->get(route('welfare.show', $welfareRequest))
            ->assertOk()
            ->assertDontSee('Assessment summary visible only to the assigned welfare officer.')
            ->assertDontSee('Private note hidden from students and the dean.');

        $this->actingAs($dean)->get(route('welfare.show', $welfareRequest))
            ->assertOk()
            ->assertSee('Recommend')
            ->assertDontSee('Assessment summary visible only to the assigned welfare officer.')
            ->assertDontSee('Private note hidden from students and the dean.');

        $this->actingAs($dean)->post(route('welfare.decision', $welfareRequest), [
            'decision' => 'approve',
            'approved_amount' => '100.00',
            'decision_reason' => 'Final assistance approval recorded.',
        ])->assertRedirect();
        $this->assertSame('approved', $welfareRequest->fresh()->status);

        $this->actingAs($officer)->post(route('welfare.assistance.store', $welfareRequest), [
            'assistance_type' => 'Financial assistance',
            'description' => 'Approved student support allocation.',
            'amount' => '101.00',
        ])->assertStatus(422);

        $this->post(route('welfare.assistance.store', $welfareRequest), [
            'assistance_type' => 'Financial assistance',
            'description' => 'Approved student support allocation.',
            'amount' => '100.00',
        ])->assertRedirect();
        $assistance = $welfareRequest->assistance()->firstOrFail();

        $this->put(route('welfare.assistance.delivery', [$welfareRequest, $assistance]))->assertRedirect();
        $this->actingAs($student)->put(route('welfare.assistance.receipt', [$welfareRequest, $assistance]))
            ->assertRedirect();
        $this->assertSame('completed', $welfareRequest->fresh()->status);
    }

    private function userWithRole(string $roleName, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail(), ['assigned_at' => now()]);

        return $user;
    }

    private function publishedOpportunity(User $creator): ScholarshipOpportunity
    {
        return ScholarshipOpportunity::create([
            'category_id' => ScholarshipCategory::where('name', 'merit')->firstOrFail()->id,
            'created_by' => $creator->id,
            'title' => 'Published test opportunity',
            'description' => 'An opportunity to test confidential application decisions.',
            'eligibility_criteria' => 'Eligibility criteria supplied by the university.',
            'award_amount' => '500.00',
            'academic_session' => '2026/2027',
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDays(15),
            'status' => 'published',
        ]);
    }

    private function applyAs(User $student, ScholarshipOpportunity $opportunity): ScholarshipApplication
    {
        $this->actingAs($student)->post(route('scholarships.applications.store', $opportunity), [
            'application_response' => 'An application response that meets the minimum required length.',
        ])->assertRedirect();

        return ScholarshipApplication::query()->where('applicant_id', $student->id)->firstOrFail();
    }
}
