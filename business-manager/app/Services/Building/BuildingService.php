<?php

namespace App\Services\Building;

use App\Models\Building;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BuildingService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Building::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('building_name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['building_type'])) {
            $query->where('building_type', $filters['building_type']);
        }

        $query->with('customer')->withCount('projects');

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Building
    {
        return Building::create($data);
    }

    public function update(Building $building, array $data): Building
    {
        $building->update($data);
        return $building->fresh();
    }

    public function delete(Building $building): void
    {
        $building->delete();
    }

    public function getProjects(Building $building): Collection
    {
        return $building->projects()->get();
    }
}
