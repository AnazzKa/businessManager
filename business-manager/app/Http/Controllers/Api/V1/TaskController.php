<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Task\StoreTaskRequest;
use App\Http\Requests\Api\V1\Task\UpdateTaskRequest;
use App\Http\Requests\Api\V1\Task\UpdateTaskStatusRequest;
use App\Http\Resources\Api\V1\ProjectTaskResource;
use App\Models\ProjectTask;
use App\Services\Task\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends BaseController
{
    public function __construct(private TaskService $taskService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $tasks = $this->taskService->list($request->all());

        return $this->paginatedResponse(
            $tasks->through(fn ($t) => new ProjectTaskResource($t)),
            'Tasks retrieved'
        );
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        try {
            $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
            $task = $this->taskService->create($data);
            return $this->success(
                new ProjectTaskResource($task->load(['project', 'assignedEmployee'])),
                'Task created successfully',
                201
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function show(string $id): JsonResponse
    {
        $task = ProjectTask::with(['project', 'assignedEmployee'])->findOrFail($id);

        return $this->success(
            new ProjectTaskResource($task),
            'Task retrieved'
        );
    }

    public function update(UpdateTaskRequest $request, string $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);
        $task = $this->taskService->update($task, $request->validated());

        return $this->success(
            new ProjectTaskResource($task->load(['project', 'assignedEmployee'])),
            'Task updated successfully'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);
        $this->taskService->delete($task);

        return $this->success(null, 'Task deleted successfully');
    }

    public function updateStatus(UpdateTaskStatusRequest $request, string $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);
        $task = $this->taskService->updateStatus($task, $request->status);

        return $this->success(
            new ProjectTaskResource($task),
            'Task status updated'
        );
    }

    public function approveAdditionalWork(string $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);

        try {
            $task = $this->taskService->approveAdditionalWork($task);
            return $this->success(
                new ProjectTaskResource($task),
                'Additional work approved'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
