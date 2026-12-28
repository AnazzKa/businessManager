<?php

namespace App\Http\Requests\Api\V1\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'uuid'],
            'building_id' => ['sometimes', 'nullable', 'uuid'],
            'project_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'project_name' => ['required', 'string', 'max:255'],
            'work_type' => ['required', 'string', 'in:electrical,plumbing,both,maintenance,other'],
            'project_type' => ['required', 'string', 'in:contract,point_wise,mixed'],
            'description' => ['sometimes', 'nullable', 'string'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'expected_completion_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'contract_amount' => ['sometimes', 'integer', 'min:0'],
            'estimated_budget' => ['sometimes', 'integer', 'min:0'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
