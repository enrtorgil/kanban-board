<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Activity extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['event', 'user_id', 'old_value', 'new_value'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function display(?string $value): string
    {
        if ($value === null || $value === '') {
            return __('app.activity.none');
        }

        return match ($this->event) {
            'priority' => Priority::tryFrom($value)?->label() ?? $value,
            'type' => TaskType::tryFrom($value)?->label() ?? $value,
            'start_on', 'due_on' => Carbon::parse($value)->isoFormat('ll'),
            default => $value,
        };
    }

    public function hasValues(): bool
    {
        return ! in_array($this->event, ['created', 'description', 'imported'], true);
    }
}
