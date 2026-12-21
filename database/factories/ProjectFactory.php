<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use App\Support\Colors;
use App\Support\ProjectTemplates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'key' => strtoupper(fake()->unique()->lexify('???')),
            'color' => Colors::random(),
        ];
    }

    /** Adds the basic columns: to do, in progress, done. */
    public function withColumns(): static
    {
        return $this->afterCreating(fn (Project $project) => ProjectTemplates::apply($project, 'basic'));
    }
}
