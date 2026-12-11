<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('articles:publish-scheduled')->everyMinute()->withoutOverlapping();
// DB-IP publishes a new country file each month.
Schedule::command('geoip:update')->monthlyOn(2, '03:30');
