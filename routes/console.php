<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('relaydeck:send-reminders')
    ->dailyAt(config('relaydeck.reminders.send_at'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('relaydeck:trial-reminders')
    ->dailyAt('10:15')
    ->withoutOverlapping()
    ->onOneServer();
