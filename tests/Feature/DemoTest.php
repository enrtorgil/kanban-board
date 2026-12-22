<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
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
    }

    public function test_the_demo_only_takes_guests(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, User::count());

        $this->get('/login')->assertOk()->assertSee(__('app.demo.title'))->assertDontSee('name="password"', false);
        $this->get('/register')->assertNotFound();

        $this->post('/guest')->assertRedirect('/dashboard');
        $this->assertTrue(auth()->user()->is_guest);

        $this->post('/profile/claim', ['name' => 'Me', 'email' => 'me@example.com', 'password' => 'secret12345', 'password_confirmation' => 'secret12345'])
            ->assertForbidden();
    }

    public function test_installation_settings_are_locked(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)
            ->put('/settings/instance', ['allow_guests' => '0', 'default_palette' => 'teal'])
            ->assertRedirect('/settings');

        $this->assertTrue(Setting::enabled('allow_guests'));
    }
}
