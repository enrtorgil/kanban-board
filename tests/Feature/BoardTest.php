<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\Alerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::factory()->withColumns()->for($this->user)->create();
    }

    public function test_quick_add_returns_the_card_with_the_next_number(): void
    {
        $todo = $this->project->statuses()->first();

        $this->actingAs($this->user)
            ->postJson("/projects/{$this->project->id}/tasks", ['title' => 'First', 'status_id' => $todo->id])
            ->assertCreated()
            ->assertJsonPath('status_id', $todo->id)
            ->assertJsonPath('card', fn (string $html) => str_contains($html, 'data-card="1"'));

        $task = $this->project->tasks()->first();
        $this->assertSame('medium', $task->priority->value);
        $this->assertSame('created', $task->activities()->first()->event);
    }

    public function test_moving_a_card_to_a_done_column_completes_it_and_keeps_the_order(): void
    {
        [$todo, , $done] = $this->project->statuses()->get()->all();
        $a = Task::factory()->in($this->project, 0)->create();
        $b = Task::factory()->in($this->project, 2)->create();

        $this->actingAs($this->user)
            ->postJson("/projects/{$this->project->id}/board/move", [
                'task' => $a->number,
                'status_id' => $done->id,
                'order' => [$a->number, $b->number],
            ])
            ->assertOk()
            ->assertJson(['done' => true]);

        $a->refresh();
        $this->assertSame($done->id, $a->status_id);
        $this->assertNotNull($a->completed_at);
        $this->assertSame([$a->id, $b->id], $done->tasks()->pluck('id')->all());
        $this->assertSame('status', $a->activities()->first()->event);
        $this->assertSame($todo->name, $a->activities()->first()->old_value);
    }

    public function test_a_column_of_another_project_is_rejected(): void
    {
        $other = Project::factory()->withColumns()->for($this->user)->create();
        $task = Task::factory()->in($this->project)->create();

        $this->actingAs($this->user)
            ->patchJson("/projects/{$this->project->id}/tasks/{$task->number}", ['status_id' => $other->statuses()->first()->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_id');
    }

    public function test_tasks_can_only_be_assigned_to_own_contacts(): void
    {
        $task = Task::factory()->in($this->project)->create();
        $foreign = Contact::factory()->for(User::factory())->create();
        $own = Contact::factory()->for($this->user)->create();

        $this->actingAs($this->user)
            ->patchJson("/projects/{$this->project->id}/tasks/{$task->number}", ['assignees' => [$foreign->id]])
            ->assertJsonValidationErrors('assignees.0');

        $this->actingAs($this->user)
            ->patchJson("/projects/{$this->project->id}/tasks/{$task->number}", ['assignees' => [$own->id]])
            ->assertOk();

        $this->assertSame($own->name, $task->activities()->first()->new_value);
    }

    public function test_projects_of_other_users_are_off_limits(): void
    {
        $task = Task::factory()->in($this->project)->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/projects/{$this->project->id}")->assertForbidden();
        $this->actingAs($intruder)->get("/projects/{$this->project->id}/tasks/{$task->number}")->assertForbidden();
        $this->actingAs($intruder)->get("/projects/{$this->project->id}/export")->assertForbidden();
        $this->actingAs($intruder)->deleteJson("/projects/{$this->project->id}/tasks/{$task->number}")->assertForbidden();
    }

    public function test_deleting_a_column_moves_its_tasks(): void
    {
        [$todo, $doing] = $this->project->statuses()->get()->all();
        $task = Task::factory()->in($this->project, 0)->create();

        $this->actingAs($this->user)
            ->delete("/projects/{$this->project->id}/statuses/{$todo->id}", ['move_to' => $doing->id])
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($todo);
        $this->assertSame($doing->id, $task->refresh()->status_id);
    }

    public function test_home_opens_the_favorite_board_and_only_one_is_kept(): void
    {
        $other = Project::factory()->withColumns()->for($this->user)->create(['updated_at' => now()->addMinute()]);

        $this->actingAs($this->user)->patch("/projects/{$other->id}/favorite")->assertRedirect();
        $this->actingAs($this->user)->patch("/projects/{$this->project->id}/favorite")->assertRedirect();

        $this->assertTrue($this->project->isFavoriteFor($this->user));
        $this->assertFalse($other->isFavoriteFor($this->user));
        $this->actingAs($this->user)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('project', fn (Project $project) => $project->is($this->project));
    }

    public function test_alerts_point_to_due_tasks_until_they_are_silenced(): void
    {
        $task = Task::factory()->in($this->project)->create(['due_on' => today()->subDay()]);

        $alerts = Alerts::for($this->user);
        $this->assertSame(['overdue'], $alerts->pluck('kind')->all());
        $this->assertStringEndsWith("/projects/{$this->project->id}/tasks/{$task->number}", $alerts->first()['url']);

        $this->actingAs($this->user)->postJson('/alerts/dismiss', ['key' => $alerts->first()['key']])->assertJson(['count' => 0]);
        $this->assertTrue(Alerts::for($this->user->refresh())->isEmpty());

        $task->update(['due_on' => today()->subDays(2)]);
        $this->assertCount(1, Alerts::for($this->user->refresh()));
    }
}
