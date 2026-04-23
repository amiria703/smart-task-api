<?php

namespace App\Jobs;

use App\Services\TaskInsightsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Precomputes and warms the insights cache for a given user.
 *
 * Two use cases:
 *   1. Dispatched after task mutations to eagerly prime the cache before
 *      the next /insights request arrives.
 *   2. Dispatched by the `insights:warm` Artisan command on a schedule
 *      (every 5 minutes) to keep caches warm for active users.
 */
class ComputeTaskInsights implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $queue   = 'insights';
    public int    $tries   = 3;
    public int    $timeout = 30; // Aggregation should never exceed 30s

    public function __construct(private readonly int $userId) {}

    public function handle(TaskInsightsService $service): void
    {
        // Invalidate first to force a fresh computation on the next call
        $service->invalidate($this->userId);
        $service->forUser($this->userId);
    }

    /**
     * Exponential-ish backoff to avoid hammering the DB during outages.
     */
    public function backoff(): array
    {
        return [5, 30]; // Wait 5s then 30s between retries
    }
}
