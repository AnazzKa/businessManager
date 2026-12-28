<?php

namespace App\Http\Requests\Api\V1\Building;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'sometimes',
                'uuid',
                Rule::exists('customers', 'id')->where('user_id', $this->user()->id),
            ],
            'building_name' => ['sometimes', 'string', 'max:255'],
            'building_type' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
        ];
    }
}
