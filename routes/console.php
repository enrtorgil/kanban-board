<?php

use App\Support\Demo;
use App\Support\Guests;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('guests:prune {--hours=24 : Inactivity before a guest is deleted}', function () {
    $count = Guests::prune(max(1, (int) $this->option('hours')));

    $this->info("Deleted {$count} guest session(s).");
})->purpose('Delete guest workspaces left inactive');

Artisan::command('demo:reset', function () {
    if (! Demo::enabled()) {
        $this->error('Only with APP_DEMO=true: it wipes the whole database.');

        return 1;
    }

    if ($this->call('migrate:fresh', ['--seed' => true, '--force' => true]) !== 0) {
        return 1;
    }

    Storage::disk('local')->deleteDirectory('contacts');
    Storage::disk('local')->deleteDirectory('users');
    Cache::flush();

    return 0;
})->purpose('Wipe and reseed the demo database');

Schedule::command('guests:prune')->hourly();

if (Demo::enabled()) {
    Schedule::command('demo:reset')->dailyAt('03:30');
}
