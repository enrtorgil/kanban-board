<?php

namespace App\Enums;

enum Priority: string
{
    case Highest = 'highest';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
    case Lowest = 'lowest';

    public function label(): string
    {
        return __('app.priority.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Highest => '#dc2626',
            self::High => '#f97316',
            self::Medium => '#eab308',
            self::Low => '#3b82f6',
            self::Lowest => '#64748b',
        };
    }

    /** Filled signal bars out of three; the highest priority is drawn as an alert instead. */
    public function bars(): int
    {
        return match ($this) {
            self::Highest, self::High => 3,
            self::Medium => 2,
            self::Low => 1,
            self::Lowest => 0,
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Highest => 5,
            self::High => 4,
            self::Medium => 3,
            self::Low => 2,
            self::Lowest => 1,
        };
    }
}
