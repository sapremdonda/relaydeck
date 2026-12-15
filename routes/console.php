<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('relaydeck:send-reminders')
    ->dailyAt(config('relaydeck.reminders.send_at'))
    ->withoutOverlapping()
    ->onOneServer();
