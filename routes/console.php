<?php

use App\Demo\Demo;
use Illuminate\Support\Facades\Schedule;

// The real app has no schedule. The public demo resets itself every night
// (docs/decisions/0006-public-demo.md).
if (Demo::on()) {
    Schedule::command('fingerprint:demo-reset')
        ->dailyAt('03:00')
        ->timezone('Europe/Amsterdam')
        ->withoutOverlapping();
}
