<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;
use App\Support\Transfer\ProjectExporter;
use App\Support\Transfer\ProjectImporter;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Demo boards, written in the export format and loaded through the importer. */
class SampleProject
{
    public static function create(User $user): Project
    {
        return ProjectImporter::import($user, self::data())->first();
    }

    /**
     * The sample board, marked as favorite, plus two smaller projects.
     *
     * @return Collection<int, Project>
     */
    public static function createAll(User $user): Collection
    {
        $projects = ProjectImporter::import($user, self::data(all: true));
        $user->projects()->updateExistingPivot($projects->first()->id, ['is_favorite' => true]);

        return $projects;
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(bool $all = false): array
    {
        $day = fn (int $offset) => today()->addDays($offset)->toDateString();
        $s = fn (string $key) => __('sample.'.$key);

        $tasks = [
            [1, 'research', 'medium', 5, 1, [1], null, -20, 3, [['a', true], ['b', true]], true],
            [2, 'wireframes', 'high', 5, 2, [3], null, -14, 5, [['a', true], ['b', true], ['c', true]], false],
            [3, 'design_system', 'high', 4, [2, 1], [3, 1], 3, -6, 8, [['a', true], ['b', true], ['c', false]], true],
            [4, 'auth', 'highest', 3, [3, 1], [2], 2, -3, 5, [['a', true], ['b', false]], true],
            [5, 'homepage', 'high', 3, 1, [1], 1, -2, 5, [], false],
            [6, 'contact_form_bug', 'highest', 3, [3, 1], [1, 2], -1, -1, 2, [], true],
            [7, 'seo', 'medium', 2, 1, [1], 5, null, 3, [['a', false], ['b', false]], false],
            [8, 'api_docs', 'low', 2, 3, [4], 9, null, 2, [], false],
            [9, 'analytics', 'low', 2, null, [2], 12, null, 1, [], false],
            [10, 'dark_mode', 'medium', 1, 2, [3, 1], null, null, 5, [], false],
            [11, 'performance', 'medium', 1, null, [1], null, null, 3, [], false],
            [12, 'i18n', 'lowest', 1, null, [1, 4], null, null, 8, [], false],
        ];

        $web = [
            'name' => $s('project.name'),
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
                'priority' => $t[2],
                'status' => $t[3],
                'assignees' => (array) $t[4],
                'labels' => $t[5],
                'due_on' => $t[6] === null ? null : $day($t[6]),
                'start_on' => $t[7] === null ? null : $day($t[7]),
                'estimate' => $t[8],
                'subtasks' => array_map(fn (array $sub) => [
                    'title' => $s("tasks.{$t[1]}.subtasks.{$sub[0]}"),
                    'is_done' => $sub[1],
                ], $t[9]),
                'comments' => $t[10] ? [['body' => $s("tasks.{$t[1]}.comment")]] : [],
            ], $tasks),
        ];

        return [
            'format' => ProjectExporter::FORMAT,
            'version' => ProjectExporter::VERSION,
            'projects' => array_map(self::withPhotos(...), $all ? [$web, ...self::extra($day, $s)] : [$web]),
        ];
    }

    /**
     * Contacts get the stock portrait in resources/sample named after their first name (Unsplash license).
     *
     * @param  array<string, mixed>  $project
     * @return array<string, mixed>
     */
    private static function withPhotos(array $project): array
    {
        $project['contacts'] = array_map(function (array $contact) {
            $file = resource_path('sample/'.Str::lower(Str::before($contact['name'], ' ')).'.webp');

            return is_file($file) ? $contact + ['photo' => 'data:image/webp;base64,'.base64_encode((string) file_get_contents($file))] : $contact;
        }, $project['contacts']);

        return $project;
    }

    /**
     * Task rows: number, text key, priority, column, assignees, labels, due and start offsets in days, estimate.
     *
     * @return list<array<string, mixed>>
     */
    private static function extra(\Closure $day, \Closure $s): array
    {
        $column = fn (int $ref, string $name, string $color, bool $done = false) => ['ref' => $ref, 'name' => __('app.templates.columns.'.$name), 'color' => $color, 'is_done' => $done];
        $tasks = fn (string $project, array $rows) => array_map(fn (array $t) => [
            'number' => $t[0],
            'title' => $s("extra.{$project}.tasks.{$t[1]}"),
            'priority' => $t[2],
            'status' => $t[3],
            'assignees' => (array) $t[4],
            'labels' => $t[5],
            'due_on' => $t[6] === null ? null : $day($t[6]),
            'start_on' => $t[7] === null ? null : $day($t[7]),
            'estimate' => $t[8],
        ], $rows);

        return [
            [
                'name' => $s('extra.mobile.name'),
                'description' => $s('extra.mobile.description'),
                'color' => '#14b8a6',
                'starts_on' => $day(-14),
                'ends_on' => $day(60),
                'statuses' => [
                    $column(1, 'backlog', '#94a3b8'),
                    $column(2, 'todo', '#64748b'),
                    $column(3, 'in_progress', '#3b82f6'),
                    $column(4, 'done', '#22c55e', true),
                ],
                'labels' => [
                    ['ref' => 1, 'name' => 'iOS', 'color' => '#64748b'],
                    ['ref' => 2, 'name' => 'Android', 'color' => '#22c55e'],
                    ['ref' => 3, 'name' => 'API', 'color' => '#14b8a6'],
                ],
                'contacts' => [
                    ['ref' => 1, 'name' => 'Alex Rivera', 'email' => 'alex@example.com', 'role' => $s('roles.frontend'), 'color' => '#6366f1'],
                    ['ref' => 2, 'name' => 'Jordan Lee', 'email' => 'jordan@example.com', 'role' => $s('roles.backend'), 'color' => '#14b8a6'],
                    ['ref' => 3, 'name' => 'Iker Sanz', 'email' => 'iker@example.com', 'role' => $s('extra.roles.qa'), 'color' => '#f59e0b'],
                ],
                'tasks' => $tasks('mobile', [
                    [1, 'onboarding', 'high', 4, [1, 2], [1, 2], null, -12, 5],
                    [2, 'push', 'high', 3, 2, [3], 4, -3, 8],
                    [3, 'offline', 'medium', 2, 2, [1, 2], 14, null, 8],
                    [4, 'crash', 'highest', 3, 1, [2], 0, -1, 2],
                    [5, 'store', 'medium', 2, 3, [], 10, null, 2],
                    [6, 'beta', 'low', 1, 3, [], 21, null, 3],
                    [7, 'icon', 'low', 4, 1, [1, 2], null, -8, 1],
                ]),
            ],
            [
                'name' => $s('extra.launch.name'),
                'description' => $s('extra.launch.description'),
                'color' => '#f97316',
                'starts_on' => $day(-7),
                'ends_on' => $day(21),
                'statuses' => [
                    $column(1, 'todo', '#64748b'),
                    $column(2, 'in_progress', '#3b82f6'),
                    $column(3, 'in_review', '#8b5cf6'),
                    $column(4, 'done', '#22c55e', true),
                ],
                'labels' => [
                    ['ref' => 1, 'name' => $s('extra.launch.labels.social'), 'color' => '#ec4899'],
                    ['ref' => 2, 'name' => $s('extra.launch.labels.email'), 'color' => '#6366f1'],
                    ['ref' => 3, 'name' => $s('extra.launch.labels.press'), 'color' => '#f59e0b'],
                ],
                'contacts' => [
                    ['ref' => 1, 'name' => 'Sam Moreno', 'email' => 'sam@example.com', 'role' => $s('roles.designer'), 'color' => '#ec4899'],
                    ['ref' => 2, 'name' => 'Nora Vidal', 'email' => 'nora@example.com', 'role' => $s('extra.roles.marketing'), 'color' => '#f97316'],
                ],
                'tasks' => $tasks('launch', [
                    [1, 'newsletter', 'high', 2, 2, [2], 2, -2, 3],
                    [2, 'social', 'medium', 1, 2, [1], 6, null, 2],
                    [3, 'press', 'medium', 1, null, [3], 9, null, 3],
                    [4, 'video', 'high', 3, [1, 2], [1], 3, -5, 5],
                    [5, 'landing', 'highest', 2, 1, [2], 1, -4, 5],
                    [6, 'ads', 'low', 4, 2, [1], null, -6, 1],
                ]),
            ],
        ];
    }
}
