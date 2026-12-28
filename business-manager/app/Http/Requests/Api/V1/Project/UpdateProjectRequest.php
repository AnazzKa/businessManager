<?php

namespace App\Http\Requests\Api\V1\Project;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['sometimes', 'uuid'],
            'building_id' => ['sometimes', 'nullable', 'uuid'],
            'project_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'project_name' => ['sometimes', 'string', 'max:255'],
            'work_type' => ['sometimes', 'string', 'in:electrical,plumbing,both,maintenance,other'],
            'project_type' => ['sometimes', 'string', 'in:contract,point_wise,mixed'],
            'description' => ['sometimes', 'nullable', 'string'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'expected_completion_date' => ['sometimes', 'nullable', 'date'],
            'contract_amount' => ['sometimes', 'integer', 'min:0'],
            'estimated_budget' => ['sometimes', 'integer', 'min:0'],
            'progress_percentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
