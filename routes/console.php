<?php

use App\Support\Guests;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('guests:prune {--hours=24 : Inactivity before a guest is deleted}', function () {
    $count = Guests::prune(max(1, (int) $this->option('hours')));

    $this->info("Deleted {$count} guest session(s).");
})->purpose('Delete guest workspaces left inactive');

Schedule::command('guests:prune')->hourly();
