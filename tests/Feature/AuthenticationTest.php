<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_login_page_is_available_and_active_users_can_sign_in(): void
    {
        $user = User::factory()->create();

        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_pending_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_PENDING]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_student_registration_creates_a_pending_account_and_profile(): void
    {
        $this->get(route('register'))->assertOk();
        $this->post(route('register.store'), [
            'name' => 'Student Example',
            'email' => 'student@example.test',
            'student_number' => 'STU-2048',
            'password' => 'University!2026',
            'password_confirmation' => 'University!2026',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'student@example.test')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING, $user->status);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $user->id,
            'student_number' => 'STU-2048',
        ]);
        $this->assertTrue($user->hasRole('student'));
        $this->assertGuest();
    }

    public function test_registration_allows_fifteen_attempts_per_hour_from_one_ip(): void
    {
        for ($attempt = 0; $attempt < 15; $attempt++) {
            $this->post(route('register.store'), [])
                ->assertSessionHasErrors('name');
        }

        $this->post(route('register.store'), [])
            ->assertTooManyRequests();
    }

    public function test_reset_link_response_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();

        $response = $this->post(route('password.email'), ['email' => 'missing@example.test']);
        $response->assertRedirect();
        $response->assertSessionHas('status');

        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_token_changes_the_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewUniversity!2026',
            'password_confirmation' => 'NewUniversity!2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewUniversity!2026', $user->fresh()->password));
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'incorrect',
                'password' => 'NewUniversity!2026',
                'password_confirmation' => 'NewUniversity!2026',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'NewUniversity!2026',
                'password_confirmation' => 'NewUniversity!2026',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewUniversity!2026', $user->fresh()->password));
    }
}
