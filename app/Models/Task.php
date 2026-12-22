<?php

namespace App\Models;

use App\Enums\Priority;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /** Fields whose changes are written to the history, with how to read the stored value. */
    public const TRACKED = [
        'status_id' => 'status',
        'priority' => 'priority',
        'title' => 'title',
        'description' => 'description',
        'start_on' => 'start_on',
        'due_on' => 'due_on',
        'estimate' => 'estimate',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['version' => 1];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title', 'description', 'priority', 'status_id',
        'start_on', 'due_on', 'estimate', 'position',
    ];

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'start_on' => 'date',
            'due_on' => 'date',
            'completed_at' => 'datetime',
            'estimate' => 'integer',
            'position' => 'integer',
            'number' => 'integer',
            'version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            if ($task->isDirty('status_id')) {
                $done = (bool) Status::query()->whereKey($task->status_id)->value('is_done');
                $task->completed_at = $done ? ($task->completed_at ?? now()) : null;
            }
        });

        static::updating(function (Task $task) {
            if ($task->isDirty(array_keys(self::TRACKED))) {
                $task->version++;
            }
        });

        static::created(function (Task $task) {
            $task->activities()->create(['event' => 'created', 'user_id' => auth()->id()]);
        });

        static::updated(function (Task $task) {
            foreach (self::TRACKED as $field => $event) {
                if (! $task->wasChanged($field)) {
                    continue;
                }

                $task->activities()->create([
                    'event' => $event,
                    'user_id' => auth()->id(),
                    'old_value' => $event === 'description' ? null : $task->readable($field, $task->getOriginal($field)),
                    'new_value' => $event === 'description' ? null : $task->readable($field, $task->getAttribute($field)),
                ]);
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class)->orderBy('name');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->orderBy('name');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class)->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest()->latest('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest()->latest('id');
    }

    public function key(): string
    {
        return '#'.$this->number;
    }

    /** Number with the project name, for lists that mix projects. */
    public function reference(): string
    {
        return $this->project->name.' #'.$this->number;
    }

    public function isOverdue(): bool
    {
        return $this->due_on !== null && $this->completed_at === null && $this->due_on->isBefore(today());
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** Human value stored in the history, so it still reads well after the status is gone. */
    private function readable(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $text = match ($field) {
            'status_id' => Status::query()->whereKey($value)->value('name'),
            'priority' => ($value instanceof Priority ? $value : Priority::tryFrom($value))?->value,
            'start_on', 'due_on' => is_string($value) ? substr($value, 0, 10) : $value->format('Y-m-d'),
            default => (string) $value,
        };

        return $text === null ? null : mb_substr($text, 0, 255);
    }
}
