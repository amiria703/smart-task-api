<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TaskInsightsService;
use Illuminate\Http\JsonResponse;

/**
 * Single-action controller for the insights endpoint.
 *
 * Keeping this separate from TaskController prevents that controller
 * from growing into a "god" controller. Insights is a reporting concern,
 * not a CRUD concern.
 */
class TaskInsightsController extends Controller
{
    public function __construct(private readonly TaskInsightsService $insightsService)
    {
        // Service injected — easy to mock in feature tests
    }

    /**
     * GET /api/tasks/insights
     *
     * Returns aggregated statistics for the authenticated user's tasks.
     * Response is cached in Redis (TTL: 5 minutes) and invalidated on writes.
     */
    public function __invoke(): JsonResponse
    {
        $userId   = request()->user()->id;
        $insights = $this->insightsService->forUser($userId);

        // Surface cache metadata to the client for debugging/monitoring
        $wasCached = $insights['_cached'] ?? false;
        unset($insights['_cached']);

        return response()->json([
            'data' => $insights,
            'meta' => [
                'cached'        => $wasCached,
                'cache_ttl_sec' => TaskInsightsService::TTL,
                'generated_at'  => now()->toIso8601String(),
            ],
        ]);
    }
}
