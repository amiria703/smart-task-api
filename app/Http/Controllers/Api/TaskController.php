<?php

namespace App\Http\Controllers\Api;

use App\Events\TaskStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\TaskFilterRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskCollection;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    // -------------------------------------------------------------------------
    // GET /api/tasks
    // -------------------------------------------------------------------------

    /**
     * Return a filtered, paginated list of the authenticated user's tasks.
     *
     * All filters are optional and combine with AND logic.
     * The query uses model scopes to stay readable.
     */
    public function index(TaskFilterRequest $request): TaskCollection
    {
        $query = Task::query()
            ->forUser($request->user()->id)
            ->when($request->status,     fn ($q) => $q->byStatus($request->status))
            ->when($request->priority,   fn ($q) => $q->byPriority($request->priority))
            ->when($request->category,   fn ($q) => $q->where('category', $request->category))
            ->when($request->search,     fn ($q) => $q->search($request->search))
            ->when($request->due_before, fn ($q) => $q->where('due_date', '<=', $request->due_before))
            ->when($request->due_after,  fn ($q) => $q->where('due_date', '>=', $request->due_after));

        $sortBy  = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = (int) $request->input('per_page', 15);

        // withQueryString() preserves filter params in pagination links
        return new TaskCollection($query->paginate($perPage)->withQueryString());
    }

    // -------------------------------------------------------------------------
    // POST /api/tasks
    // -------------------------------------------------------------------------

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $request->user()->tasks()->create($request->validated());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    // -------------------------------------------------------------------------
    // GET /api/tasks/{task}
    // -------------------------------------------------------------------------

    public function show(Task $task): TaskResource
    {
        // Route model binding handles 404. Policy enforces ownership.
        $this->authorize('view', $task);

        return new TaskResource($task);
    }

    // -------------------------------------------------------------------------
    // PUT|PATCH /api/tasks/{task}
    // -------------------------------------------------------------------------

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $previousStatus = $task->status;
        $data = $request->validated();

        // Auto-manage completed_at timestamp on status transitions
        if (isset($data['status'])) {
            if ($data['status'] === 'completed' && $previousStatus !== 'completed') {
                $data['completed_at'] = now();
            } elseif ($data['status'] !== 'completed') {
                $data['completed_at'] = null;
            }
        }

        $task->update($data);

        // Fire event only when status actually changes.
        // The queued listener will invalidate the insights cache asynchronously.
        if (isset($data['status']) && $data['status'] !== $previousStatus) {
            event(new TaskStatusChanged($task, $previousStatus));
        }

        return new TaskResource($task->fresh());
    }

    // -------------------------------------------------------------------------
    // DELETE /api/tasks/{task}
    // -------------------------------------------------------------------------

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete(); // Soft delete — recoverable via admin

        return response()->json(['message' => 'Task deleted successfully.']);
    }
}
