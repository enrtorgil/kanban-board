<?php

namespace App\Enums;

enum TaskType: string
{
    case Task = 'task';
    case Story = 'story';
    case Bug = 'bug';
    case Improvement = 'improvement';

    public function label(): string
    {
        return __('app.type.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Task => '#3b82f6',
            self::Story => '#22c55e',
            self::Bug => '#ef4444',
            self::Improvement => '#8b5cf6',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Task => 'm7.5 12.5 3 3 6-6.5',
            self::Story => 'M8.5 6.5h7v11l-3.5-2.6-3.5 2.6z',
            self::Bug => 'M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z',
            self::Improvement => 'M12 16.5v-9m0 0-3.5 3.5M12 7.5l3.5 3.5',
        };
    }
}
