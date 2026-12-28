<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Project\StoreProjectRequest;
use App\Http\Requests\Api\V1\Project\UpdateProjectRequest;
use App\Http\Requests\Api\V1\Project\UpdateProjectStatusRequest;
use App\Http\Resources\Api\V1\CustomerPaymentResource;
use App\Http\Resources\Api\V1\ExpenseResource;
use App\Http\Resources\Api\V1\ProjectEmployeeResource;
use App\Http\Resources\Api\V1\ProjectResource;
use App\Http\Resources\Api\V1\ProjectTaskResource;
use App\Models\Project;
use App\Services\Project\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends BaseController
{
    public function __construct(private ProjectService $projectService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $projects = $this->projectService->list($request->all());

        return $this->paginatedResponse(
            $projects->through(fn ($p) => new ProjectResource($p)),
            'Projects retrieved'
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        try {
            $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
            $project = $this->projectService->create($data);
            return $this->success(
                new ProjectResource($project->load(['customer', 'building'])),
                'Project created successfully',
                201
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function show(string $id): JsonResponse
    {
        $project = Project::with(['customer', 'building'])->findOrFail($id);

        return $this->success(
            new ProjectResource($project),
            'Project retrieved'
        );
    }

    public function update(UpdateProjectRequest $request, string $id): JsonResponse
    {
        $project = Project::findOrFail($id);

        try {
            $project = $this->projectService->update($project, $request->validated());
            return $this->success(
                new ProjectResource($project->load(['customer', 'building'])),
                'Project updated successfully'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $this->projectService->delete($project);

        return $this->success(null, 'Project deleted successfully');
    }

    public function updateStatus(UpdateProjectStatusRequest $request, string $id): JsonResponse
    {
        $project = Project::findOrFail($id);

        try {
            $project = $this->projectService->updateStatus($project, $request->status);
            return $this->success(
                new ProjectResource($project),
                'Project status updated'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function summary(string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $summary = $this->projectService->getSummary($project);

        return $this->success($summary, 'Project summary retrieved');
    }

    public function payments(Request $request, string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $payments = $this->projectService->getPayments($project, $request->integer('per_page', 20));

        return $this->paginatedResponse(
            $payments->through(fn ($p) => new CustomerPaymentResource($p)),
            'Project payments retrieved'
        );
    }

    public function expenses(Request $request, string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $expenses = $this->projectService->getExpenses($project, $request->integer('per_page', 20));

        return $this->paginatedResponse(
            $expenses->through(fn ($e) => new ExpenseResource($e)),
            'Project expenses retrieved'
        );
    }

    public function tasks(Request $request, string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $tasks = $this->projectService->getTasks($project, $request->integer('per_page', 20));

        return $this->paginatedResponse(
            $tasks->through(fn ($t) => new ProjectTaskResource($t)),
            'Project tasks retrieved'
        );
    }

    public function employees(string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $employees = $this->projectService->getEmployees($project);

        return $this->success(
            ProjectEmployeeResource::collection($employees),
            'Project employees retrieved'
        );
    }

    public function profitReport(string $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $report = $this->projectService->getProfitReport($project);

        return $this->success($report, 'Project profit report retrieved');
    }
}
