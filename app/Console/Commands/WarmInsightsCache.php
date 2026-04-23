<?php

namespace App\Console\Commands;

use App\Jobs\ComputeTaskInsights;
use App\Models\User;
use Illuminate\Console\Command;

class WarmInsightsCache extends Command
{
    protected $signature   = 'insights:warm {--chunk=100}';
    protected $description = 'Pre-warm the insights cache for recently active users';

    public function handle(): int
    {
        $this->info('Dispatching insights warm jobs...');

        $count = 0;

        // Only warm cache for users with tasks updated in the last 7 days.
        // Avoids wasting compute on dormant accounts.
        User::query()
            ->whereHas('tasks', fn ($q) => $q->where('updated_at', '>=', now()->subDays(7)))
            ->select('id')
            ->chunkById((int) $this->option('chunk'), function ($users) use (&$count) {
                foreach ($users as $user) {
                    ComputeTaskInsights::dispatch($user->id);
                    $count++;
                }
            });

        $this->info("Dispatched {$count} warm jobs.");

        return self::SUCCESS;
    }
}
