<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Guests;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_session_starts_with_the_sample_projects(): void
    {
        $this->post('/guest')->assertRedirect('/dashboard');

        $guest = auth()->user();
        $this->assertTrue($guest->is_guest);
        $this->assertSame(3, $guest->projects()->count());
        $this->assertSame(12, $guest->projects()->where('is_favorite', true)->sole()->tasks()->count());
        $this->get('/dashboard')->assertOk();
    }

    public function test_guests_can_be_turned_off(): void
    {
        Setting::set('allow_guests', '0');

        $this->post('/guest')->assertNotFound();
    }

    public function test_logging_out_deletes_the_guest_and_its_data(): void
    {
        $this->post('/guest');
        $id = auth()->id();

        $this->post('/logout')->assertRedirect('/login');

        $this->assertDatabaseMissing('users', ['id' => $id]);
        $this->assertDatabaseMissing('projects', ['user_id' => $id]);
        $this->assertDatabaseMissing('contacts', ['user_id' => $id]);
    }

    public function test_only_inactive_guests_are_pruned(): void
    {
        $old = User::factory()->guest()->create(['last_seen_at' => now()->subHours(Guests::TTL_HOURS + 1)]);
        $recent = User::factory()->guest()->create(['last_seen_at' => now()->subHour()]);
        $account = User::factory()->create(['last_seen_at' => now()->subYear()]);

        $this->assertSame(1, Guests::prune());

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertModelExists($account);
    }

    public function test_a_guest_can_keep_its_work_as_an_account(): void
    {
        User::factory()->superadmin()->create();
        $this->post('/guest');
        $guest = auth()->user();

        $this->post('/profile/claim', [
            'name' => 'Kept',
            'email' => 'kept@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/dashboard');

        $guest->refresh();
        $this->assertFalse($guest->is_guest);
        $this->assertSame('kept@example.com', $guest->email);
        $this->assertSame(3, $guest->projects()->count());
        $this->assertFalse($guest->isSuperadmin());
    }
}
