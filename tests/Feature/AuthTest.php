<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $email): void
    {
        $this->post('/register', [
            'name' => 'Someone',
            'email' => $email,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/dashboard');
    }

    public function test_the_first_account_becomes_superadmin_and_the_next_ones_do_not(): void
    {
        $this->register('first@example.com');
        $this->post('/logout');
        $this->register('second@example.com');

        $this->assertTrue(User::where('email', 'first@example.com')->first()->isSuperadmin());
        $this->assertFalse(User::where('email', 'second@example.com')->first()->isSuperadmin());
    }

    public function test_registration_can_be_closed_once_there_is_an_admin(): void
    {
        User::factory()->superadmin()->create();
        Setting::set('allow_registration', '0');

        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x'])->assertNotFound();
    }

    public function test_disabled_accounts_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password1'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_disabled_account_is_logged_out_on_its_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_superadmin_can_view_as_a_user_and_come_back(): void
    {
        $admin = User::factory()->superadmin()->create();
        $user = User::factory()->create();
        $other = User::factory()->superadmin()->create();

        $this->actingAs($admin)->post("/admin/users/{$other->id}/impersonate")->assertForbidden();
        $this->post("/admin/users/{$user->id}/impersonate")->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/users')->assertForbidden();

        $this->post('/logout')->assertRedirect('/admin/users');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_password_reset_does_not_reveal_whether_an_email_exists(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('app.auth.reset_link_sent'));
    }
}
