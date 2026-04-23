<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Authorization policy for Task resources.
 * Users may only view/modify their own tasks.
 */
class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    public function update(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }
}
