<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_page_is_linked_from_login_and_shows_registration_fields(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Create an account');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create an employee account')
            ->assertSee('name="email"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee('The whole future lies');
    }

    public function test_active_employee_can_register_and_must_verify_their_email(): void
    {
        $employee = Employee::factory()->create([
            'email' => 'employee@example.test',
            'first_name' => 'Sam',
            'last_name' => 'Employee',
        ]);
        $otherEmployee = Employee::factory()->create();
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'email' => $employee->email,
            'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
            'employee_id' => $otherEmployee->id,
            'role' => User::ROLE_ADMIN,
        ]);

        $user = User::query()->where('email', $employee->email)->firstOrFail();

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'employee_id' => $employee->id,
            'role' => User::ROLE_EMPLOYEE,
            'name' => 'Sam Employee',
            'email_verified_at' => null,
        ]);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_an_employee_who_already_has_an_account(): void
    {
        $employee = Employee::factory()->create();
        User::factory()
            ->forEmployee($employee)
            ->create(['email' => $employee->email]);

        $this->post(route('register.store'), [
            'email' => $employee->email,
            'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
        ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registration_rejects_an_inactive_or_unmatched_employee_email(): void
    {
        Employee::factory()->inactive()->create(['email' => 'inactive@example.test']);

        $response = $this->post(route('register.store'), [
            'email' => 'inactive@example.test',
            'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_verified_employee_can_view_only_their_linked_profile(): void
    {
        $user = $this->employeeAccount();
        $otherEmployee = Employee::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee($user->employee->employee_code);

        $this->assertFalse($user->can('view', $otherEmployee));
    }

    public function test_employee_cannot_modify_another_employee_record(): void
    {
        $user = $this->employeeAccount();
        $otherEmployee = Employee::factory()->create();
        $originalName = $otherEmployee->first_name;

        $this->actingAs($user)
            ->put(route('employees.update', $otherEmployee), [])
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('error', 'Only administrators may access that area.');

        $this->assertSame($originalName, $otherEmployee->fresh()->first_name);
    }

    public function test_inactive_admin_is_logged_out_of_protected_areas(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->get(route('employees.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your account is inactive.');

        $this->assertGuest();
    }

    public function test_login_remember_option_issues_a_persistent_cookie(): void
    {
        $user = User::factory()->admin()->create(['remember_token' => null]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'test-password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('employees.index'));
        $response->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_does_not_issue_a_persistent_cookie(): void
    {
        $user = User::factory()->admin()->create(['remember_token' => null]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'test-password',
        ]);

        $response->assertRedirect(route('employees.index'));
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_reset_link_request_uses_a_generic_confirmation(): void
    {
        $user = User::factory()->create();
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');

        Notification::assertSentTo($user, ResetPassword::class);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');
    }

    public function test_password_reset_link_changes_the_password_and_rotates_the_remember_token(): void
    {
        $user = User::factory()->create();
        $originalRememberToken = $user->remember_token;
        Notification::fake();

        $this->post(route('password.email'), ['email' => $user->email]);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-strong-password-456',
            'password_confirmation' => 'new-strong-password-456',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password has been reset. You can now sign in.');

        $user->refresh();
        $this->assertTrue(Hash::check('new-strong-password-456', $user->password));
        $this->assertNotSame($originalRememberToken, $user->remember_token);
    }

    public function test_unverified_account_is_redirected_to_email_verification(): void
    {
        $user = $this->employeeAccount();
        $user->markEmailAsUnverified();

        $this->actingAs($user)
            ->get(route('employees.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_signed_verification_link_marks_email_as_verified(): void
    {
        $user = $this->employeeAccount();
        $user->markEmailAsUnverified();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('success', 'Your email address has been verified.');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    private function employeeAccount(): User
    {
        $employee = Employee::factory()->create();

        return User::factory()
            ->forEmployee($employee)
            ->create(['email' => $employee->email]);
    }
}
