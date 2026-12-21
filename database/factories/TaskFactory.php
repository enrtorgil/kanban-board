<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'type' => 'task',
            'priority' => 'medium',
        ];
    }

    /** Places the task in a column of the project with the next free number. */
    public function in(Project $project, ?int $statusIndex = 0): static
    {
        return $this->afterMaking(function (Task $task) use ($project, $statusIndex) {
            $task->project_id = $project->id;
            $task->status_id = $project->statuses()->get()[$statusIndex]->id;
            $task->number = $project->takeNumber();
        });
    }
}
