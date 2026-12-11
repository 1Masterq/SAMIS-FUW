<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CoreSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_have_multiple_roles_and_roles_can_have_permissions(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'student', 'label' => 'Student']);
        $permission = Permission::create(['name' => 'welfare.request.create']);

        $role->permissions()->attach($permission);
        $user->roles()->attach($role, ['assigned_at' => now()]);

        $this->assertSame('student', $user->roles()->firstOrFail()->name);
        $this->assertTrue($role->permissions()->whereKey($permission->id)->exists());
    }

    public function test_student_and_staff_profiles_are_related_to_one_user(): void
    {
        $user = User::factory()->create();

        $studentProfile = StudentProfile::create([
            'user_id' => $user->id,
            'student_number' => 'STU-10001',
        ]);
        $staffProfile = StaffProfile::create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-10001',
        ]);

        $this->assertTrue($user->studentProfile->is($studentProfile));
        $this->assertTrue($user->staffProfile->is($staffProfile));
    }

    public function test_audit_events_can_reference_actor_and_polymorphic_subject(): void
    {
        $user = User::factory()->create();
        $profile = StudentProfile::create([
            'user_id' => $user->id,
            'student_number' => 'STU-10002',
        ]);

        $event = AuditEvent::create([
            'actor_id' => $user->id,
            'event' => 'student.profile.updated',
            'auditable_type' => $profile->getMorphClass(),
            'auditable_id' => (string) $profile->id,
            'metadata' => ['changed_fields' => ['student_number']],
        ]);

        $this->assertTrue($event->actor->is($user));
        $this->assertTrue($event->auditable->is($profile));
        $this->assertSame(['changed_fields' => ['student_number']], $event->metadata);
    }

    public function test_database_seeder_is_repeatable_and_creates_no_demo_users(): void
    {
        $this->seed();
        $roleCount = DB::table('roles')->count();

        $this->seed();

        $this->assertSame($roleCount, DB::table('roles')->count());
        $this->assertDatabaseCount('users', 0);
    }
}
