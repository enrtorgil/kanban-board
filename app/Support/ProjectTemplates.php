<?php

namespace App\Support;

use App\Models\Project;

class ProjectTemplates
{
    /** Columns of each template: translation key, color, done flag. */
    public const TEMPLATES = [
        'basic' => [
            ['todo', '#64748b', false],
            ['in_progress', '#3b82f6', false],
            ['done', '#22c55e', true],
        ],
        'software' => [
            ['backlog', '#94a3b8', false],
            ['todo', '#64748b', false],
            ['in_progress', '#3b82f6', false],
            ['in_review', '#8b5cf6', false],
            ['done', '#22c55e', true],
        ],
    ];

    public static function apply(Project $project, string $template): void
    {
        foreach (self::TEMPLATES[$template] ?? self::TEMPLATES['basic'] as $position => [$name, $color, $done]) {
            $project->statuses()->create([
                'name' => __('app.templates.columns.'.$name),
                'color' => $color,
                'is_done' => $done,
                'position' => $position,
            ]);
        }
    }
}
