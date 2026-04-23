<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_authenticated_user_can_list_tasks(): void
    {
        Task::factory(5)->for($this->user)->create();

        $this->actingAs($this->user, 'sanctum')
             ->getJson('/api/tasks')
             ->assertOk()
             ->assertJsonStructure([
                 'data'  => [['id', 'title', 'status', 'priority']],
                 'meta'  => ['total', 'per_page', 'current_page'],
                 'links' => ['first', 'last', 'prev', 'next'],
             ]);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
    }

    public function test_user_can_create_task(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/tasks', [
                'title'    => 'Build the API',
                'priority' => 'high',
                'category' => 'backend',
            ]);

        $response->assertCreated()
                 ->assertJsonPath('title', 'Build the API')
                 ->assertJsonPath('priority', 'high');

        $this->assertDatabaseHas('tasks', ['title' => 'Build the API', 'user_id' => $this->user->id]);
    }

    public function test_task_creation_requires_title(): void
    {
        $this->actingAs($this->user, 'sanctum')
             ->postJson('/api/tasks', [])
             ->assertUnprocessable()
             ->assertJsonValidationErrors(['title']);
    }

    public function test_user_can_update_task(): void
    {
        $task = Task::factory()->for($this->user)->create(['status' => 'pending']);

        $this->actingAs($this->user, 'sanctum')
             ->putJson("/api/tasks/{$task->id}", ['status' => 'completed'])
             ->assertOk()
             ->assertJsonPath('status', 'completed');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'completed']);
    }

    public function test_completed_at_is_set_when_status_becomes_completed(): void
    {
        $task = Task::factory()->for($this->user)->pending()->create();

        $this->actingAs($this->user, 'sanctum')
             ->putJson("/api/tasks/{$task->id}", ['status' => 'completed'])
             ->assertOk();

        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $other = User::factory()->create();
        $task  = Task::factory()->for($other)->create();

        $this->actingAs($this->user, 'sanctum')
             ->putJson("/api/tasks/{$task->id}", ['title' => 'Hacked'])
             ->assertForbidden();
    }

    public function test_user_can_delete_task(): void
    {
        $task = Task::factory()->for($this->user)->create();

        $this->actingAs($this->user, 'sanctum')
             ->deleteJson("/api/tasks/{$task->id}")
             ->assertOk();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        Task::factory(3)->for($this->user)->pending()->create();
        Task::factory(2)->for($this->user)->completed()->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/tasks?status=pending');

        $response->assertOk();
        $this->assertEquals(3, $response->json('meta.total'));
    }

    public function test_tasks_can_be_searched(): void
    {
        Task::factory()->for($this->user)->create(['title' => 'Implement caching layer']);
        Task::factory()->for($this->user)->create(['title' => 'Write unit tests']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/tasks?search=caching');

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.total'));
    }
}
