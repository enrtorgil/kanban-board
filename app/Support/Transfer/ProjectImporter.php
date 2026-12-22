<?php

namespace App\Support\Transfer;

use App\Enums\Priority;
use App\Models\Contact;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\Colors;
use App\Support\Photo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProjectImporter
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function decode(string $json): array
    {
        try {
            $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('app.transfer.invalid_json')]);
        }

        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => __('app.transfer.invalid_format')]);
        }

        return $data;
    }

    /**
     * Creates every project of the document for the user. All or nothing. With `$replace`, a project the user
     * already owns (same `uid`) is rebuilt from the file and keeps its members; otherwise it comes in as a copy.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, Project>
     *
     * @throws ValidationException
     */
    public static function import(User $user, array $data, bool $replace = false): Collection
    {
        $validator = Validator::make($data, self::rules());

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'file' => __('app.transfer.invalid_format').' '.$validator->errors()->first(),
            ]);
        }

        return DB::transaction(fn () => collect($data['projects'])
            ->map(fn (array $project) => self::project($user, $project, $replace)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function rules(): array
    {
        $p = 'projects.*.';
        $t = 'projects.*.tasks.*.';

        return [
            'format' => ['required', Rule::in([ProjectExporter::FORMAT])],
            'version' => ['required', 'integer', Rule::in([ProjectExporter::VERSION])],
            'projects' => ['required', 'array', 'min:1', 'max:50'],
            $p.'uid' => ['nullable', 'uuid'],
            $p.'name' => ['required', 'string', 'max:120'],
            $p.'description' => ['nullable', 'string', 'max:10000'],
            $p.'color' => ['nullable', 'string', 'max:7'],
            $p.'starts_on' => ['nullable', 'date'],
            $p.'ends_on' => ['nullable', 'date'],
            $p.'archived' => ['nullable', 'boolean'],
            $p.'statuses' => ['required', 'array', 'min:1', 'max:30'],
            $p.'statuses.*.ref' => ['required', 'integer'],
            $p.'statuses.*.name' => ['required', 'string', 'max:60'],
            $p.'statuses.*.color' => ['nullable', 'string', 'max:7'],
            $p.'statuses.*.description' => ['nullable', 'string', 'max:255'],
            $p.'statuses.*.is_done' => ['nullable', 'boolean'],
            $p.'statuses.*.wip_limit' => ['nullable', 'integer', 'min:1', 'max:999'],
            $p.'labels' => ['nullable', 'array', 'max:100'],
            $p.'labels.*.ref' => ['required', 'integer'],
            $p.'labels.*.name' => ['required', 'string', 'max:40'],
            $p.'labels.*.color' => ['nullable', 'string', 'max:7'],
            $p.'contacts' => ['nullable', 'array', 'max:500'],
            $p.'contacts.*.ref' => ['required', 'integer'],
            $p.'contacts.*.name' => ['required', 'string', 'max:120'],
            $p.'contacts.*.email' => ['nullable', 'string', 'max:255'],
            $p.'contacts.*.phone' => ['nullable', 'string', 'max:40'],
            $p.'contacts.*.role' => ['nullable', 'string', 'max:120'],
            $p.'contacts.*.color' => ['nullable', 'string', 'max:7'],
            $p.'contacts.*.notes' => ['nullable', 'string', 'max:5000'],
            $p.'contacts.*.photo' => ['nullable', 'string', 'max:1000000'],
            $p.'tasks' => ['nullable', 'array', 'max:2000'],
            $t.'number' => ['nullable', 'integer', 'min:1'],
            $t.'title' => ['required', 'string', 'max:200'],
            $t.'description' => ['nullable', 'string', 'max:20000'],
            $t.'priority' => ['nullable', Rule::enum(Priority::class)],
            $t.'status' => ['nullable', 'integer'],
            $t.'assignee' => ['nullable', 'integer'],
            $t.'assignees' => ['nullable', 'array', 'max:20'],
            $t.'assignees.*' => ['integer'],
            $t.'labels' => ['nullable', 'array', 'max:20'],
            $t.'labels.*' => ['integer'],
            $t.'position' => ['nullable', 'integer', 'min:0'],
            $t.'start_on' => ['nullable', 'date'],
            $t.'due_on' => ['nullable', 'date'],
            $t.'estimate' => ['nullable', 'integer', 'min:0', 'max:999'],
            $t.'completed_at' => ['nullable', 'date'],
            $t.'created_at' => ['nullable', 'date'],
            $t.'subtasks' => ['nullable', 'array', 'max:100'],
            $t.'subtasks.*.title' => ['required', 'string', 'max:200'],
            $t.'subtasks.*.is_done' => ['nullable', 'boolean'],
            $t.'comments' => ['nullable', 'array', 'max:200'],
            $t.'comments.*.body' => ['required', 'string', 'max:10000'],
            $t.'comments.*.created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function project(User $user, array $data, bool $replace): Project
    {
        $uid = $data['uid'] ?? null;
        $existing = $uid ? Project::query()->where('uuid', $uid)->first() : null;
        $kept = null;

        if ($existing && $replace && $existing->isOwnedBy($user)) {
            $kept = self::keep($existing, $user);
            $existing->delete();
            $existing = null;
        }

        $project = new Project([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => Colors::sanitize($data['color'] ?? null, Colors::random()),
            'starts_on' => self::date($data['starts_on'] ?? null),
            'ends_on' => self::date($data['ends_on'] ?? null),
        ]);
        $project->user()->associate($user);
        $project->uuid = $existing ? null : $uid;
        $project->archived_at = ($data['archived'] ?? false) ? now() : null;
        $project->save();

        if ($kept) {
            self::restore($project, $user, $kept);
        }

        $statuses = [];
        foreach (array_values($data['statuses']) as $position => $status) {
            $statuses[$status['ref']] = $project->statuses()->create([
                'name' => $status['name'],
                'color' => Colors::sanitize($status['color'] ?? null),
                'description' => $status['description'] ?? null,
                'is_done' => (bool) ($status['is_done'] ?? false),
                'wip_limit' => $status['wip_limit'] ?? null,
                'position' => $position,
            ]);
        }

        $labels = [];
        foreach ($data['labels'] ?? [] as $label) {
            $labels[$label['ref']] ??= $project->labels()->firstOrCreate(
                ['name' => $label['name']],
                ['color' => Colors::sanitize($label['color'] ?? null)],
            );
        }

        $contacts = self::contacts($user, $data['contacts'] ?? []);
        $fallbackStatus = reset($statuses);
        $taken = [];
        $positions = [];

        foreach ($data['tasks'] ?? [] as $row) {
            $status = $statuses[$row['status'] ?? null] ?? $fallbackStatus;
            $number = (int) ($row['number'] ?? 0);
            if ($number < 1 || isset($taken[$number])) {
                $number = max(array_keys($taken) ?: [0]) + 1;
            }
            $taken[$number] = true;

            $task = new Task([
                'title' => $row['title'],
                'description' => $row['description'] ?? null,
                'priority' => $row['priority'] ?? Priority::Medium->value,
                'start_on' => self::date($row['start_on'] ?? null),
                'due_on' => self::date($row['due_on'] ?? null),
                'estimate' => $row['estimate'] ?? null,
            ]);
            $task->project()->associate($project);
            $task->status()->associate($status);
            $task->created_by = $user->id;
            $task->number = $number;
            $task->position = $row['position'] ?? ($positions[$status->id] ?? 0);
            $positions[$status->id] = $task->position + 1;
            $task->completed_at = $status->is_done ? (self::moment($row['completed_at'] ?? null) ?? now()) : null;
            $task->created_at = self::moment($row['created_at'] ?? null) ?? now();

            Task::withoutEvents(fn () => $task->save());

            $labelIds = collect($row['labels'] ?? [])->map(fn ($ref) => $labels[$ref]->id ?? null)->filter()->unique();
            $task->labels()->sync($labelIds->all());

            $assigneeRefs = $row['assignees'] ?? (isset($row['assignee']) ? [$row['assignee']] : []);
            $task->assignees()->sync(collect($assigneeRefs)->map(fn ($ref) => $contacts[$ref]->id ?? null)->filter()->unique()->all());

            foreach (array_values($row['subtasks'] ?? []) as $position => $subtask) {
                $task->subtasks()->create([
                    'title' => $subtask['title'],
                    'is_done' => (bool) ($subtask['is_done'] ?? false),
                    'position' => $position,
                ]);
            }

            foreach ($row['comments'] ?? [] as $comment) {
                $created = $task->comments()->make(['body' => $comment['body'], 'user_id' => $user->id]);
                $created->created_at = self::moment($comment['created_at'] ?? null) ?? now();
                $created->save();
            }

            $task->activities()->create(['event' => 'imported', 'user_id' => $user->id]);
        }

        $project->next_number = max(array_keys($taken) ?: [0]) + 1;
        $project->save();

        return $project;
    }

    /**
     * Members, invitations and the owner's favorite mark of a project about to be replaced.
     *
     * @return array{members: array<int, array<string, mixed>>, invitations: list<array<string, mixed>>, favorite: bool}
     */
    private static function keep(Project $project, User $owner): array
    {
        return [
            'members' => $project->members()->where('users.id', '!=', $owner->id)->get()
                ->mapWithKeys(fn (User $member) => [$member->id => ['role' => $member->pivot->role, 'is_favorite' => (bool) $member->pivot->is_favorite]])
                ->all(),
            'invitations' => $project->invitations()->get()
                ->map(fn ($invitation) => $invitation->only(['email', 'role', 'token', 'invited_by']))
                ->all(),
            'favorite' => $project->isFavoriteFor($owner),
        ];
    }

    /**
     * @param  array{members: array<int, array<string, mixed>>, invitations: list<array<string, mixed>>, favorite: bool}  $kept
     */
    private static function restore(Project $project, User $owner, array $kept): void
    {
        $project->members()->attach($kept['members']);
        $project->members()->updateExistingPivot($owner->id, ['is_favorite' => $kept['favorite']]);

        foreach ($kept['invitations'] as $row) {
            $invitation = $project->invitations()->make(['email' => $row['email'], 'role' => $row['role']]);
            $invitation->token = $row['token'];
            $invitation->invited_by = $row['invited_by'];
            $invitation->save();
        }
    }

    /**
     * Reuses the user's contacts with the same email or name instead of duplicating them.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<int, Contact>
     */
    private static function contacts(User $user, array $rows): array
    {
        $existing = $user->contacts()->get();
        $map = [];

        foreach ($rows as $row) {
            $email = filled($row['email'] ?? null) && filter_var($row['email'], FILTER_VALIDATE_EMAIL) ? $row['email'] : null;

            $contact = $existing->first(fn (Contact $c) => $email && $c->email && strcasecmp($c->email, $email) === 0)
                ?? $existing->first(fn (Contact $c) => mb_strtolower($c->name) === mb_strtolower($row['name']));

            if (! $contact) {
                $contact = $user->contacts()->create([
                    'name' => $row['name'],
                    'email' => $email,
                    'phone' => $row['phone'] ?? null,
                    'role' => $row['role'] ?? null,
                    'color' => Colors::sanitize($row['color'] ?? null, Colors::random()),
                    'notes' => $row['notes'] ?? null,
                ]);
                $existing->push($contact);
            }

            if (! $contact->photo && filled($row['photo'] ?? null)) {
                Photo::fromDataUri($contact, $row['photo']);
            }

            $map[$row['ref']] = $contact;
        }

        return $map;
    }

    private static function date(?string $value): ?string
    {
        return self::moment($value)?->toDateString();
    }

    private static function moment(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
