<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BuildingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'building_name' => $this->building_name,
            'building_type' => $this->building_type,
            'address' => $this->address,
            'location' => $this->location,
            'description' => $this->description,
            'status' => $this->status,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'projects_count' => $this->whenCounted('projects'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
