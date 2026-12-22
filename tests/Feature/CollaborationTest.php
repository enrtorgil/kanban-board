<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ProjectShared;
use App\Support\Transfer\ProjectExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CollaborationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->project = Project::factory()->withColumns()->for($this->owner)->create();
    }

    public function test_roles_decide_what_members_can_do(): void
    {
        Notification::fake();
        $member = User::factory()->create(['email' => 'ana@example.com']);
        $task = Task::factory()->in($this->project)->create();
        $base = "/projects/{$this->project->id}";

        $this->actingAs($this->owner)->post("$base/members", ['email' => 'ANA@example.com', 'role' => 'viewer'])->assertSessionHasNoErrors();
        Notification::assertSentOnDemand(ProjectShared::class);
        $this->actingAs($member)->get($base)->assertForbidden();

        $this->actingAs($member)->get(Invitation::query()->firstOrFail()->url())->assertRedirect($base);
        $this->actingAs($member)->get($base)->assertOk()->assertDontSee('data-card-menu', false);
        $this->actingAs($member)->patchJson("$base/tasks/{$task->number}", ['title' => 'No'])->assertForbidden();
        $this->actingAs($member)->get("$base/settings")->assertForbidden();

        $this->actingAs($this->owner)->patch("$base/members/{$member->id}", ['role' => 'editor'])->assertRedirect();
        $contact = Contact::query()->where('user_id', $this->owner->id)->where('member_id', $member->id)->firstOrFail();

        $this->actingAs($member)->patchJson("$base/tasks/{$task->number}", ['title' => 'Yes', 'assignees' => [$contact->id]])->assertOk();
        $this->assertSame('Yes', $task->refresh()->title);
        $this->actingAs($member)->get('/projects')->assertSee($this->project->name);
        $this->actingAs(User::factory()->create())->get($base)->assertForbidden();

        $this->actingAs($member)->delete("$base/leave")->assertRedirect('/projects');
        $this->actingAs($member)->get($base)->assertForbidden();
    }

    public function test_an_invitation_link_joins_the_account_created_with_it(): void
    {
        Notification::fake();

        $this->actingAs($this->owner)->post("/projects/{$this->project->id}/members", ['email' => 'new@example.com', 'role' => 'editor']);
        $invitation = Invitation::query()->firstOrFail();
        auth()->logout();

        $this->get($invitation->url())->assertRedirect(route('register', ['email' => 'new@example.com']));
        $this->post('/register', [
            'name' => 'New', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect("/projects/{$this->project->id}");

        $this->assertSame('editor', $this->project->roleFor(User::query()->where('email', 'new@example.com')->first())?->value);
        $this->assertModelMissing($invitation);
    }

    public function test_ownership_moves_with_the_assignees(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member->id, ['role' => 'editor']);
        $contact = Contact::factory()->for($this->owner)->create(['name' => 'Lu']);
        $task = Task::factory()->in($this->project)->create();
        $task->assignees()->attach($contact);

        $this->actingAs($this->owner)->patch("/projects/{$this->project->id}/members/{$member->id}/owner")->assertRedirect();

        $this->assertTrue($this->project->refresh()->isOwnedBy($member));
        $this->assertSame('editor', $this->project->roleFor($this->owner)?->value);
        $this->assertSame([$member->id], $task->assignees()->pluck('contacts.user_id')->unique()->all());
        $this->actingAs($this->owner)->get("/projects/{$this->project->id}/settings")->assertForbidden();
    }

    public function test_a_save_based_on_an_old_version_is_refused(): void
    {
        $task = Task::factory()->in($this->project)->create();
        $url = "/projects/{$this->project->id}/tasks/{$task->number}";

        $this->actingAs($this->owner)->patchJson($url, ['title' => 'First', 'version' => 1])->assertOk()->assertJsonPath('version', 2);
        $this->actingAs($this->owner)->patchJson($url, ['title' => 'Late', 'version' => 1])->assertStatus(409)->assertJsonPath('conflict', true);

        $this->assertSame('First', $task->refresh()->title);
        $this->actingAs($this->owner)->getJson("$url/version")->assertJsonPath('version', 2);
    }

    public function test_the_board_sync_sends_changed_cards_and_every_column_order(): void
    {
        $task = Task::factory()->in($this->project)->create();
        $url = "/projects/{$this->project->id}/board/sync";

        $this->actingAs($this->owner)->getJson("$url?since=".now()->subMinute()->getTimestamp())
            ->assertOk()
            ->assertJsonPath("columns.{$task->status_id}", [$task->number])
            ->assertJsonPath("cards.{$task->number}", fn (string $html) => str_contains($html, 'data-card="'.$task->number.'"'));

        $this->actingAs($this->owner)->getJson("$url?since=".now()->addMinute()->getTimestamp())
            ->assertJsonPath('cards', []);
    }

    public function test_importing_with_replace_rebuilds_the_project_and_keeps_its_members(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member->id, ['role' => 'editor']);
        $json = json_encode(ProjectExporter::export(collect([$this->project])));

        $this->actingAs($this->owner)->post('/projects/import', [
            'replace' => '1',
            'file' => UploadedFile::fake()->createWithContent('board.json', $json),
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($this->project);
        $copy = Project::query()->where('uuid', $this->project->uuid)->firstOrFail();
        $this->assertSame('editor', $copy->roleFor($member)?->value);
        $this->assertSame(1, $this->owner->ownedProjects()->count());
    }
}
