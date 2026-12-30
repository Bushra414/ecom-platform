<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('settlements:generate-weekly')
    ->weeklyOn(4, '08:00')
    ->timezone('Africa/Cairo')
    ->withoutOverlapping();
