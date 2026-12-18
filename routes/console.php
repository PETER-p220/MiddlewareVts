<?php

use Illuminate\Support\Facades\Schedule;

// Offline detection runs every minute (start with: php artisan schedule:work)
Schedule::command('tracker:check-offline')->everyMinute()->withoutOverlapping();
