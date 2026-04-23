<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create a predictable demo user for easy testing
        $demo = User::factory()->create([
            'name'  => 'Demo User',
            'email' => 'demo@smarttask.app',
        ]);

        // Varied tasks for a realistic insights dashboard
        Task::factory(20)->for($demo)->pending()->create();
        Task::factory(15)->for($demo)->completed()->create();
        Task::factory(8)->for($demo)->highPriority()->create();
        Task::factory(5)->for($demo)->overdue()->create();

        // Additional random users with tasks
        User::factory(4)->create()->each(function ($user) {
            Task::factory(rand(5, 20))->for($user)->create();
        });

        $this->command->info('Seeded: demo@smarttask.app / password');
    }
}
