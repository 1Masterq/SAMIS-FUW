<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedbackDocumentsReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_anonymous_feedback_does_not_store_the_submitter_identity(): void
    {
        $student = $this->userWithRole('student', 'anonymous-feedback@example.test');
        $category = FeedbackCategory::where('name', 'complaint')->firstOrFail();

        $this->actingAs($student)->post(route('feedback.store'), [
            'category_id' => $category->id,
            'message' => 'The service was unavailable during the posted office hours.',
            'urgency' => 'routine',
            'is_anonymous' => true,
        ])->assertRedirect(route('feedback.create'));

        $submission = FeedbackSubmission::firstOrFail();
        $this->assertNull($submission->submitted_by);
        $this->assertTrue($submission->is_anonymous);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'feedback.submitted',
            'actor_id' => null,
            'auditable_id' => (string) $submission->id,
        ]);
    }

    public function test_private_documents_are_available_only_to_authorized_event_viewers(): void
    {
        Storage::fake('private');
        $owner = $this->userWithRole('student', 'document-owner@example.test');
        $otherStudent = $this->userWithRole('student', 'document-other@example.test');
        $event = Event::create([
            'created_by' => $owner->id,
            'category_id' => EventCategory::where('name', 'workshop')->firstOrFail()->id,
            'reference' => 'SAMIS-EVT-DOC001',
            'title' => 'Private supporting document test',
            'description' => 'Testing access restrictions for a private event document.',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
            'status' => 'submitted',
        ]);

        $this->actingAs($owner)->post(route('documents.store'), [
            'documentable_type' => 'event',
            'documentable_id' => $event->id,
            'category' => 'supporting_evidence',
            'file' => UploadedFile::fake()->createWithContent('payload.exe', 'unsupported executable content'),
        ])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('documents', 0);

        $this->actingAs($owner)->post(route('documents.store'), [
            'documentable_type' => 'event',
            'documentable_id' => $event->id,
            'category' => 'supporting_evidence',
            'file' => UploadedFile::fake()->createWithContent('evidence.pdf', '%PDF-1.4 document data'),
        ])->assertRedirect(route('events.show', $event));

        $document = Document::firstOrFail();
        Storage::disk('private')->assertExists($document->path);

        $this->actingAs($otherStudent)->get(route('documents.download', $document))
            ->assertForbidden();
        $this->actingAs($owner)->get(route('documents.download', $document))
            ->assertDownload('evidence.pdf');
    }

    public function test_report_export_is_permission_scoped_and_contains_only_aggregate_data(): void
    {
        $dean = $this->userWithRole('dean_of_student_affairs', 'report-dean@example.test');
        $student = $this->userWithRole('student', 'report-student@example.test');
        FeedbackSubmission::create([
            'category_id' => FeedbackCategory::where('name', 'service_quality')->firstOrFail()->id,
            'submitted_by' => $student->id,
            'reference' => 'SAMIS-FDB-REPORT01',
            'is_anonymous' => false,
            'urgency' => 'routine',
            'status' => 'submitted',
            'subject' => 'Sensitive report subject',
            'message' => 'Private report content must not be included in aggregated exports.',
        ]);

        $this->actingAs($student)->get(route('reports.export', 'feedback'))
            ->assertForbidden();

        $response = $this->actingAs($dean)->get(route('reports.export', [
            'report' => 'feedback',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]))->assertDownload();

        $content = $response->streamedContent();
        $this->assertStringContainsString('Category,Status,Count', $content);
        $this->assertStringContainsString('"Service quality",submitted,1', $content);
        $this->assertStringNotContainsString('Private report content', $content);
    }

    public function test_notifications_cannot_be_read_by_another_account(): void
    {
        $recipient = $this->userWithRole('student', 'notification-recipient@example.test');
        $otherStudent = $this->userWithRole('student', 'notification-other@example.test');
        $recipient->notify(new WorkflowUpdate(
            'Test update',
            'A private notification message.',
            route('dashboard'),
            'test',
        ));
        $notification = $recipient->notifications()->firstOrFail();

        $this->actingAs($otherStudent)
            ->put(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($recipient)
            ->put(route('notifications.read', $notification->id))
            ->assertRedirect(route('dashboard'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    private function userWithRole(string $roleName, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail(), ['assigned_at' => now()]);

        return $user;
    }
}
