<?php

namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever a task's status transitions.
 *
 * Using an event here decouples the cache invalidation logic from the
 * TaskController. Any code path that mutates task status (API, console
 * commands, admin panels) can fire this event without knowing about Redis.
 */
class TaskStatusChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Task $task,
        public readonly string $previousStatus,
    ) {}
}
