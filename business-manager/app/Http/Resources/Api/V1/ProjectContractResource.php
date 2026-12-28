<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectContractResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'contract_number' => $this->contract_number,
            'title' => $this->title,
            'contract_date' => $this->contract_date?->toDateString(),
            'start_date' => $this->start_date?->toDateString(),
            'completion_date' => $this->completion_date?->toDateString(),
            'agreed_amount' => $this->agreed_amount,
            'advance_expected' => $this->advance_expected,
            'included_work' => $this->included_work,
            'excluded_work' => $this->excluded_work,
            'payment_terms' => $this->payment_terms,
            'terms_conditions' => $this->terms_conditions,
            'document_path' => $this->document_path,
            'status' => $this->status,
            'version_number' => $this->version_number,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
