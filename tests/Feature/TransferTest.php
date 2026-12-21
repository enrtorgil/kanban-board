<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SampleProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_export_imports_back_with_the_same_content(): void
    {
        $owner = User::factory()->create();
        $project = SampleProject::create($owner);

        $json = $this->actingAs($owner)->get("/projects/{$project->id}/export")->assertOk()->streamedContent();

        $other = User::factory()->create();
        $this->actingAs($other)
            ->post('/projects/import', ['file' => UploadedFile::fake()->createWithContent('board.json', $json)])
            ->assertSessionHasNoErrors();

        $copy = $other->projects()->with(['statuses', 'labels', 'tasks.subtasks', 'tasks.comments'])->firstOrFail();
        $this->assertSame($project->key, $copy->key);
        $this->assertSame($project->statuses()->count(), $copy->statuses->count());
        $this->assertSame($project->labels()->count(), $copy->labels->count());
        $this->assertSame(12, $copy->tasks->count());
        $this->assertSame($owner->contacts()->count(), $other->contacts()->count());
        $this->assertSame(
            $project->tasks()->withCount('subtasks')->get()->sum('subtasks_count'),
            $copy->tasks->sum(fn ($task) => $task->subtasks->count()),
        );
        $this->assertSame($project->tasks()->whereNotNull('completed_at')->count(), $copy->tasks->whereNotNull('completed_at')->count());
    }

    public function test_importing_twice_keeps_both_with_different_keys(): void
    {
        $user = User::factory()->create();
        $project = SampleProject::create($user);
        $json = $this->actingAs($user)->get("/projects/{$project->id}/export")->streamedContent();

        $this->post('/projects/import', ['file' => UploadedFile::fake()->createWithContent('board.json', $json)])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $user->projects()->count());
        $this->assertSame(2, $user->projects()->distinct()->count('key'));
    }

    public function test_invalid_files_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/projects/import', ['file' => UploadedFile::fake()->createWithContent('board.json', '{not json')])
            ->assertSessionHasErrors('file');

        $this->post('/projects/import', ['file' => UploadedFile::fake()->createWithContent('board.json', '{"format":"other","projects":[]}')])
            ->assertSessionHasErrors('file');

        $this->post('/projects/import', ['file' => UploadedFile::fake()->createWithContent('board.json', json_encode([
            'format' => 'kanbanboard',
            'version' => 1,
            'projects' => [['name' => 'X', 'key' => 'X1', 'statuses' => [], 'tasks' => [['title' => 'T', 'status' => 99]]]],
        ]))])->assertSessionHasErrors('file');

        $this->assertSame(0, $user->projects()->count());
    }
}
