<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TaskInsightsService
{
    /**
     * Cache TTL in seconds. Public so the controller can expose it in meta.
     * 5 minutes balances freshness with DB load reduction.
     */
    public const TTL = 300;

    /**
     * Return cached insights for a user, computing on a cache miss.
     *
     * Cache::remember is safe under Octane because it operates on Redis,
     * not shared in-process memory. No mutable static state here.
     */
    public function forUser(int $userId): array
    {
        $cacheKey = self::cacheKey($userId);

        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            $cached['_cached'] = true;
            return $cached;
        }

        $data = $this->compute($userId);
        Cache::put($cacheKey, $data, self::TTL);
        $data['_cached'] = false;

        return $data;
    }

    /**
     * Compute fresh aggregations from the database.
     *
     * Uses a single query with CASE WHEN conditional counts rather than
     * multiple separate count() calls — one DB round-trip instead of N.
     * On large datasets this can be 5-10x faster.
     */
    private function compute(int $userId): array
    {
        // ── Main aggregation ─────────────────────────────────────────────────
        $stats = Task::query()
            ->where('user_id', $userId)
            ->select([
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'completed'  THEN 1 ELSE 0 END) as completed"),
                DB::raw("SUM(CASE WHEN status = 'pending'    THEN 1 ELSE 0 END) as pending"),
                DB::raw("SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress"),
                DB::raw("SUM(CASE WHEN status = 'cancelled'  THEN 1 ELSE 0 END) as cancelled"),
                DB::raw("SUM(CASE WHEN priority = 'high' AND status NOT IN ('completed','cancelled') THEN 1 ELSE 0 END) as high_priority_open"),
                DB::raw("SUM(CASE WHEN due_date < NOW() AND status NOT IN ('completed','cancelled') THEN 1 ELSE 0 END) as overdue"),
                DB::raw('AVG(CASE WHEN completed_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, created_at, completed_at) END) as avg_completion_hours'),
            ])
            ->first();

        // ── Breakdown by category (top 10) ──────────────────────────────────
        $byCategory = Task::query()
            ->where('user_id', $userId)
            ->whereNotNull('category')
            ->select('category', DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->orderByDesc('count')
            ->limit(10)
            ->pluck('count', 'category')
            ->toArray();

        // ── Daily activity for the last 30 days ─────────────────────────────
        $recentActivity = Task::query()
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subDays(30))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as created'),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed")
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();

        $total = max((int) $stats->total, 1); // Prevent division by zero

        return [
            'summary' => [
                'total'               => (int) $stats->total,
                'completed'           => (int) $stats->completed,
                'pending'             => (int) $stats->pending,
                'in_progress'         => (int) $stats->in_progress,
                'cancelled'           => (int) $stats->cancelled,
                'overdue'             => (int) $stats->overdue,
                'high_priority_open'  => (int) $stats->high_priority_open,
                'completion_rate'     => round((int) $stats->completed / $total * 100, 1),
                'avg_completion_hours'=> round((float) ($stats->avg_completion_hours ?? 0), 1),
            ],
            'by_category'     => $byCategory,
            'recent_activity' => $recentActivity,
        ];
    }

    /**
     * Consistent key format — enables pattern-based bulk deletion if needed.
     * e.g., Redis SCAN 0 MATCH "insights:user:*"
     */
    public static function cacheKey(int $userId): string
    {
        return "insights:user:{$userId}";
    }

    /**
     * Invalidate the cache for a specific user.
     * Called by the InvalidateTaskInsightsCache listener.
     */
    public function invalidate(int $userId): void
    {
        Cache::forget(self::cacheKey($userId));
    }
}
