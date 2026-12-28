<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Building\StoreBuildingRequest;
use App\Http\Requests\Api\V1\Building\UpdateBuildingRequest;
use App\Http\Resources\Api\V1\BuildingResource;
use App\Http\Resources\Api\V1\ProjectResource;
use App\Models\Building;
use App\Services\Building\BuildingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BuildingController extends BaseController
{
    public function __construct(private BuildingService $buildingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $buildings = $this->buildingService->list($request->all());

        return $this->paginatedResponse(
            $buildings->through(fn ($b) => new BuildingResource($b)),
            'Buildings retrieved'
        );
    }

    public function store(StoreBuildingRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $building = $this->buildingService->create($data);

        return $this->success(
            new BuildingResource($building),
            'Building created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $building = Building::with('customer')->withCount('projects')->findOrFail($id);

        return $this->success(
            new BuildingResource($building),
            'Building retrieved'
        );
    }

    public function update(UpdateBuildingRequest $request, string $id): JsonResponse
    {
        $building = Building::findOrFail($id);
        $building = $this->buildingService->update($building, $request->validated());

        return $this->success(
            new BuildingResource($building),
            'Building updated successfully'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $building = Building::findOrFail($id);
        $this->buildingService->delete($building);

        return $this->success(null, 'Building deleted successfully');
    }

    public function projects(string $id): JsonResponse
    {
        $building = Building::findOrFail($id);
        $projects = $this->buildingService->getProjects($building);

        return $this->success(
            ProjectResource::collection($projects),
            'Building projects retrieved'
        );
    }
}
