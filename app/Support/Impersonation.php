<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/** A superadmin can see the app as another account, for support, and return to their own. */
class Impersonation
{
    private const SESSION_KEY = 'impersonator_id';

    public static function active(): bool
    {
        return Session::has(self::SESSION_KEY);
    }

    public static function impersonator(): ?User
    {
        $id = Session::get(self::SESSION_KEY);

        return $id === null ? null : User::query()->find($id);
    }

    /** Never yourself, another superadmin, a guest or a deactivated account. */
    public static function allows(User $actor, User $target): bool
    {
        return $actor->isSuperadmin()
            && ! self::active()
            && ! $actor->is($target)
            && ! $target->isSuperadmin()
            && ! $target->is_guest
            && $target->is_active;
    }

    public static function start(User $actor, User $target): void
    {
        Auth::login($target);
        Session::put(self::SESSION_KEY, $actor->id);
    }

    /** Hands the session back to the superadmin. */
    public static function stop(): ?User
    {
        $impersonator = self::impersonator();
        Session::forget(self::SESSION_KEY);

        if ($impersonator !== null) {
            Auth::login($impersonator);
        }

        return $impersonator;
    }
}
