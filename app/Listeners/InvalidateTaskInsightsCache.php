<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Services\TaskInsightsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Invalidates the Redis insights cache when a task's status changes.
 *
 * Implements ShouldQueue so the invalidation runs asynchronously —
 * write requests return immediately without waiting for cache operations.
 *
 * Trade-off: ~1–2 second window of stale insights data is acceptable
 * for a dashboard aggregation. For real-time accuracy, remove ShouldQueue.
 */
class InvalidateTaskInsightsCache implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Dedicated queue keeps this lightweight job from competing
     * with heavier compute jobs on the default queue.
     */
    public string $queue = 'cache';

    public int $tries = 2;

    public function __construct(private readonly TaskInsightsService $service) {}

    public function handle(TaskStatusChanged $event): void
    {
        $this->service->invalidate($event->task->user_id);
    }
}
