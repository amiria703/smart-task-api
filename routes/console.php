<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Scheduled task: warm insights cache every 5 minutes for active users.
 * This ensures /insights responses are served from cache (not cold-computed)
 * even after the 5-minute TTL expires.
 */
Schedule::command('insights:warm')->everyFiveMinutes();
