<?php

namespace App\Providers;

use App\Events\TaskStatusChanged;
use App\Listeners\InvalidateTaskInsightsCache;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Event → Listener mappings.
     *
     * Using an event bus here keeps write controllers free of any
     * cache or side-effect knowledge. Every path that mutates tasks
     * simply fires the event; infrastructure concerns live here.
     */
    protected $listen = [
        TaskStatusChanged::class => [
            InvalidateTaskInsightsCache::class,
        ],
    ];

    public function boot(): void {}

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
