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

    public function icon(): string
    {
        return match ($this) {
            self::Highest => 'm4.5 12.75 7.5-7.5 7.5 7.5m-15 6 7.5-7.5 7.5 7.5',
            self::High => 'm4.5 15.75 7.5-7.5 7.5 7.5',
            self::Medium => 'M4.5 9.75h15m-15 4.5h15',
            self::Low => 'm19.5 8.25-7.5 7.5-7.5-7.5',
            self::Lowest => 'm4.5 5.25 7.5 7.5 7.5-7.5m-15 6 7.5 7.5 7.5-7.5',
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
