<?php

namespace App\Support;

use App\Models\User;

/** Public demo (APP_DEMO=true): one-click accounts, locked down and reseeded every night. */
class Demo
{
    /** Also the accounts of the local seed. */
    public const ACCOUNTS = [
        User::ROLE_SUPERADMIN => ['name' => 'Superadmin', 'email' => 'superadmin@kanban.test', 'password' => 'superadmin1234'],
        User::ROLE_USER => ['name' => 'User', 'email' => 'user@kanban.test', 'password' => 'user1234'],
    ];

    public static function enabled(): bool
    {
        return (bool) config('app.demo');
    }

    public static function protects(User $user): bool
    {
        return self::enabled() && in_array($user->email, array_column(self::ACCOUNTS, 'email'), true);
    }
}
