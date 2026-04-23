<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        $status   = fake()->randomElement(Task::STATUSES);
        $priority = fake()->randomElement(Task::PRIORITIES);
        $dueDate  = fake()->optional()->dateTimeBetween('-1 month', '+2 months');

        return [
            'user_id'      => User::factory(),
            'title'        => fake()->sentence(rand(3, 8)),
            'description'  => fake()->optional(0.7)->paragraph(),
            'status'       => $status,
            'priority'     => $priority,
            'category'     => fake()->optional(0.8)->randomElement([
                'backend', 'frontend', 'devops', 'design', 'docs', 'testing', 'research',
            ]),
            'tags'         => fake()->optional(0.5)->randomElements(
                ['api', 'ui', 'bug', 'feature', 'refactor', 'docs', 'urgent', 'review'],
                rand(1, 3)
            ),
            'due_date'     => $dueDate,
            'completed_at' => $status === 'completed'
                ? fake()->dateTimeBetween('-2 months', 'now')
                : null,
        ];
    }

    // State helpers for readable test setup

    public function pending(): static
    {
        return $this->state(['status' => 'pending', 'completed_at' => null]);
    }

    public function completed(): static
    {
        return $this->state([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(['priority' => 'high']);
    }

    public function overdue(): static
    {
        return $this->state([
            'due_date' => now()->subDays(rand(1, 30)),
            'status'   => 'pending',
        ]);
    }
}
