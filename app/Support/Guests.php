<?php

namespace App\Support;

use App\Models\User;

/** Guest sessions: real users flagged `is_guest`, removed on logout or after inactivity. */
class Guests
{
    public const TTL_HOURS = 24;

    public static function prune(int $hours = self::TTL_HOURS): int
    {
        $limit = now()->subHours($hours);
        $count = 0;

        User::query()
            ->where('is_guest', true)
            ->where(fn ($query) => $query
                ->where('last_seen_at', '<', $limit)
                ->orWhere(fn ($q) => $q->whereNull('last_seen_at')->where('created_at', '<', $limit)))
            ->each(function (User $user) use (&$count) {
                $user->delete();
                $count++;
            });

        return $count;
    }
}
