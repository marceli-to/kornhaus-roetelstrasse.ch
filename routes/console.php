<?php

use Illuminate\Support\Facades\Schedule;

// Hostpoint has no queue daemon: cron runs schedule:run every minute
Schedule::command('queue:work --stop-when-empty --max-time=50')
	->everyMinute()
	->withoutOverlapping();
