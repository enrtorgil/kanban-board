<?php

namespace App\Support;

/** Public demo (APP_DEMO=true): guests only, no accounts, reseeded every night. */
class Demo
{
    public static function enabled(): bool
    {
        return (bool) config('app.demo');
    }
}
