<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_account_administration_requires_a_server_side_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();

        $administrator = User::factory()->create();
        $administrator->roles()->attach(
            Role::where('name', 'system_administrator')->firstOrFail(),
            ['assigned_at' => now()],
        );

        $this->actingAs($administrator)->get(route('admin.users.index'))->assertOk();
    }

    public function test_system_administrator_has_no_counselling_note_access(): void
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(
            Role::where('name', 'system_administrator')->firstOrFail(),
            ['assigned_at' => now()],
        );

        $counsellor = User::factory()->create();
        $counsellor->roles()->attach(
            Role::where('name', 'counsellor')->firstOrFail(),
            ['assigned_at' => now()],
        );

        $this->assertFalse($administrator->hasPermission('counselling.notes.view'));
        $this->assertTrue($counsellor->hasPermission('counselling.notes.view'));
    }

    public function test_standard_administrator_cannot_assign_counsellor_role(): void
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(
            Role::where('name', 'system_administrator')->firstOrFail(),
            ['assigned_at' => now()],
        );

        $this->actingAs($administrator)
            ->post(route('admin.users.store'), [
                'name' => 'Restricted Account',
                'email' => 'restricted@example.test',
                'role' => 'counsellor',
                'password' => 'University!2026',
                'password_confirmation' => 'University!2026',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'restricted@example.test']);
    }

    public function test_authorised_administrator_can_create_and_activate_a_standard_account(): void
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(
            Role::where('name', 'system_administrator')->firstOrFail(),
            ['assigned_at' => now()],
        );

        $this->actingAs($administrator)
            ->post(route('admin.users.store'), [
                'name' => 'New Student',
                'email' => 'new-student@example.test',
                'role' => 'student',
                'student_number' => 'STU-555',
                'password' => 'University!2026',
                'password_confirmation' => 'University!2026',
            ])
            ->assertRedirect(route('admin.users.index'));

        $student = User::where('email', 'new-student@example.test')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING, $student->status);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'student_number' => 'STU-555',
        ]);

        $this->put(route('admin.users.status', $student), ['status' => User::STATUS_ACTIVE])
            ->assertRedirect();

        $this->assertSame(User::STATUS_ACTIVE, $student->fresh()->status);
        $this->assertNotNull($student->fresh()->activated_at);
    }
}
