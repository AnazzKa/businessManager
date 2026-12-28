<?php

namespace App\Http\Requests\Api\V1\Salary;

use Illuminate\Foundation\Http\FormRequest;

class PaySalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'salary_record_id' => ['required', 'uuid', 'exists:employee_salary_records,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'account_id' => ['sometimes', 'nullable', 'uuid', 'exists:accounts,id'],
        ];
    }
}
