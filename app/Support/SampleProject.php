<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;
use App\Support\Transfer\ProjectExporter;
use App\Support\Transfer\ProjectImporter;

/** Demo board, written in the export format and loaded through the importer. */
class SampleProject
{
    public static function create(User $user): Project
    {
        return ProjectImporter::import($user, self::data())->first();
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $day = fn (int $offset) => today()->addDays($offset)->toDateString();
        $s = fn (string $key) => __('sample.'.$key);

        $tasks = [
            [1, 'research', 'story', 'medium', 5, 1, [1], null, -20, 3, [['a', true], ['b', true]], true],
            [2, 'wireframes', 'task', 'high', 5, 2, [3], null, -14, 5, [['a', true], ['b', true], ['c', true]], false],
            [3, 'design_system', 'story', 'high', 4, 2, [3, 1], 3, -6, 8, [['a', true], ['b', true], ['c', false]], true],
            [4, 'auth', 'task', 'highest', 3, 3, [2], 2, -3, 5, [['a', true], ['b', false]], true],
            [5, 'homepage', 'task', 'high', 3, 1, [1], 1, -2, 5, [], false],
            [6, 'contact_form_bug', 'bug', 'highest', 3, 3, [1, 2], -1, -1, 2, [], true],
            [7, 'seo', 'improvement', 'medium', 2, 1, [1], 5, null, 3, [['a', false], ['b', false]], false],
            [8, 'api_docs', 'task', 'low', 2, 3, [4], 9, null, 2, [], false],
            [9, 'analytics', 'improvement', 'low', 2, null, [2], 12, null, 1, [], false],
            [10, 'dark_mode', 'story', 'medium', 1, 2, [3, 1], null, null, 5, [], false],
            [11, 'performance', 'improvement', 'medium', 1, null, [1], null, null, 3, [], false],
            [12, 'i18n', 'story', 'lowest', 1, null, [1, 4], null, null, 8, [], false],
        ];

        return [
            'format' => ProjectExporter::FORMAT,
            'version' => ProjectExporter::VERSION,
            'projects' => [[
                'name' => $s('project.name'),
                'key' => 'WEB',
                'description' => $s('project.description'),
                'color' => '#6366f1',
                'starts_on' => $day(-21),
                'ends_on' => $day(30),
                'statuses' => [
                    ['ref' => 1, 'name' => __('app.templates.columns.backlog'), 'color' => '#94a3b8'],
                    ['ref' => 2, 'name' => __('app.templates.columns.todo'), 'color' => '#64748b'],
                    ['ref' => 3, 'name' => __('app.templates.columns.in_progress'), 'color' => '#3b82f6', 'wip_limit' => 3],
                    ['ref' => 4, 'name' => __('app.templates.columns.in_review'), 'color' => '#8b5cf6'],
                    ['ref' => 5, 'name' => __('app.templates.columns.done'), 'color' => '#22c55e', 'is_done' => true],
                ],
                'labels' => [
                    ['ref' => 1, 'name' => 'Frontend', 'color' => '#3b82f6'],
                    ['ref' => 2, 'name' => 'Backend', 'color' => '#14b8a6'],
                    ['ref' => 3, 'name' => $s('labels.design'), 'color' => '#ec4899'],
                    ['ref' => 4, 'name' => $s('labels.docs'), 'color' => '#f59e0b'],
                ],
                'contacts' => [
                    ['ref' => 1, 'name' => 'Alex Rivera', 'email' => 'alex@example.com', 'role' => $s('roles.frontend'), 'color' => '#6366f1'],
                    ['ref' => 2, 'name' => 'Sam Moreno', 'email' => 'sam@example.com', 'role' => $s('roles.designer'), 'color' => '#ec4899'],
                    ['ref' => 3, 'name' => 'Jordan Lee', 'email' => 'jordan@example.com', 'role' => $s('roles.backend'), 'color' => '#14b8a6'],
                ],
                'tasks' => array_map(fn (array $t) => [
                    'number' => $t[0],
                    'title' => $s("tasks.{$t[1]}.title"),
                    'description' => $s("tasks.{$t[1]}.description"),
                    'type' => $t[2],
                    'priority' => $t[3],
                    'status' => $t[4],
                    'assignee' => $t[5],
                    'labels' => $t[6],
                    'due_on' => $t[7] === null ? null : $day($t[7]),
                    'start_on' => $t[8] === null ? null : $day($t[8]),
                    'estimate' => $t[9],
                    'subtasks' => array_map(fn (array $sub) => [
                        'title' => $s("tasks.{$t[1]}.subtasks.{$sub[0]}"),
                        'is_done' => $sub[1],
                    ], $t[10]),
                    'comments' => $t[11] ? [['body' => $s("tasks.{$t[1]}.comment")]] : [],
                ], $tasks),
            ]],
        ];
    }
}
