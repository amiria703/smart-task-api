<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Services\TaskInsightsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TaskInsightsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Cache::flush(); // Clean slate for each test
    }

    public function test_insights_endpoint_returns_correct_structure(): void
    {
        Task::factory(5)->for($this->user)->completed()->create();
        Task::factory(3)->for($this->user)->pending()->create();

        $this->actingAs($this->user, 'sanctum')
             ->getJson('/api/tasks/insights')
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     'summary' => [
                         'total', 'completed', 'pending', 'in_progress',
                         'cancelled', 'overdue', 'high_priority_open',
                         'completion_rate', 'avg_completion_hours',
                     ],
                     'by_category',
                     'recent_activity',
                 ],
                 'meta' => ['cached', 'cache_ttl_sec', 'generated_at'],
             ]);
    }

    public function test_insights_are_cached_on_second_request(): void
    {
        Task::factory(3)->for($this->user)->create();

        $this->actingAs($this->user, 'sanctum')->getJson('/api/tasks/insights');

        // Second request should hit the cache
        $this->actingAs($this->user, 'sanctum')
             ->getJson('/api/tasks/insights')
             ->assertJsonPath('meta.cached', true);
    }

    public function test_insights_counts_are_accurate(): void
    {
        Task::factory(4)->for($this->user)->completed()->create();
        Task::factory(2)->for($this->user)->pending()->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/tasks/insights');

        $response->assertOk();
        $this->assertEquals(6, $response->json('data.summary.total'));
        $this->assertEquals(4, $response->json('data.summary.completed'));
        $this->assertEquals(2, $response->json('data.summary.pending'));
    }

    public function test_insights_cache_is_invalidated_on_task_update(): void
    {
        $task = Task::factory()->for($this->user)->pending()->create();

        // Warm the cache
        $this->actingAs($this->user, 'sanctum')->getJson('/api/tasks/insights');

        $this->assertTrue(
            Cache::has(TaskInsightsService::cacheKey($this->user->id))
        );

        // Update task status — should invalidate cache via event/listener
        $this->actingAs($this->user, 'sanctum')
             ->putJson("/api/tasks/{$task->id}", ['status' => 'completed']);

        // Process queued jobs synchronously in tests
        $this->artisan('queue:work', ['--once' => true, '--queue' => 'cache']);

        $this->assertFalse(
            Cache::has(TaskInsightsService::cacheKey($this->user->id))
        );
    }

    public function test_unauthenticated_user_cannot_access_insights(): void
    {
        $this->getJson('/api/tasks/insights')->assertUnauthorized();
    }

    public function test_completion_rate_calculation(): void
    {
        Task::factory(3)->for($this->user)->completed()->create();
        Task::factory(1)->for($this->user)->pending()->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/tasks/insights');

        // 3 completed out of 4 total = 75%
        $this->assertEquals(75.0, $response->json('data.summary.completion_rate'));
    }
}
