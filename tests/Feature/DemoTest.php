<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Demo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.demo' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    private function account(string $role): User
    {
        return User::where('email', Demo::ACCOUNTS[$role]['email'])->firstOrFail();
    }

    public function test_the_login_page_offers_the_demo_accounts_and_they_work(): void
    {
        $this->get('/login')->assertOk()->assertSee(__('app.demo.access_title'));

        $this->post('/login', ['email' => Demo::ACCOUNTS[User::ROLE_USER]['email'], 'password' => Demo::ACCOUNTS[User::ROLE_USER]['password']])
            ->assertRedirect('/dashboard');
    }

    public function test_demo_accounts_cannot_change_their_credentials_or_be_disabled(): void
    {
        $user = $this->account(User::ROLE_USER);

        $this->actingAs($user)->put('/profile', [
            'name' => 'Renamed',
            'email' => 'taken@example.com',
            'current_password' => Demo::ACCOUNTS[User::ROLE_USER]['password'],
        ])->assertSessionHasErrors('email');

        $this->actingAs($this->account(User::ROLE_SUPERADMIN))
            ->patch("/admin/users/{$user->id}/active")
            ->assertSessionHasErrors('user');

        $this->assertSame(Demo::ACCOUNTS[User::ROLE_USER]['email'], $user->fresh()->email);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_installation_settings_are_locked(): void
    {
        $this->actingAs($this->account(User::ROLE_SUPERADMIN))
            ->put('/settings/instance', ['allow_guests' => '0', 'default_palette' => 'teal'])
            ->assertRedirect('/settings');

        $this->assertTrue(Setting::enabled('allow_guests'));
    }
}
