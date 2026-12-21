<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SampleProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders(): void
    {
        $admin = User::factory()->superadmin()->create();
        $project = SampleProject::create($admin);
        $contact = $admin->contacts()->first();

        foreach ([
            '/dashboard', '/summary', '/projects', '/projects?archived=1', '/projects/create',
            "/projects/{$project->id}", "/projects/{$project->id}/settings",
            "/projects/{$project->id}/tasks/1", "/projects/{$project->id}/tasks/6",
            '/contacts', '/contacts/create', "/contacts/{$contact->id}/edit",
            '/settings', '/profile', '/admin/users',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_home_without_projects_shows_the_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertViewIs('home');
    }

    public function test_language_can_be_saved_on_its_own(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings', ['locale' => 'es'])->assertSessionHasNoErrors();
        $this->assertSame('es', $user->refresh()->locale);
    }

    public function test_auth_pages_render_for_visitors(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/token'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_regular_users_cannot_reach_admin_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->put('/settings/instance', ['default_palette' => 'red'])->assertForbidden();
    }

    public function test_responses_carry_the_security_headers(): void
    {
        $response = $this->get('/login');

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[^']+'/", $response->headers->get('Content-Security-Policy'));
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_markdown_in_tasks_is_escaped(): void
    {
        $user = User::factory()->create();
        $project = SampleProject::create($user);
        $project->tasks()->where('number', 1)->update(['description' => "<script>alert(1)</script>\n\n[x](javascript:alert(1))"]);

        $this->actingAs($user)->get("/projects/{$project->id}/tasks/1")
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('href="javascript:', false);
    }
}
