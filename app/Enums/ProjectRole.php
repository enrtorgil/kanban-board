<?php

namespace App\Enums;

enum ProjectRole: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return __('app.members.roles.'.$this->value);
    }

    public function canEdit(): bool
    {
        return $this !== self::Viewer;
    }

    /** Roles the owner can hand out. */
    public static function assignable(): array
    {
        return [self::Editor, self::Viewer];
    }
}
