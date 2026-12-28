<?php

namespace App\Http\Requests\Api\V1\EmployeeExpense;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'uuid', 'exists:employees,id'],
            'project_id' => ['sometimes', 'nullable', 'uuid', 'exists:projects,id'],
            'advance_id' => ['sometimes', 'nullable', 'uuid', 'exists:employee_advances,id'],
            'expense_category' => ['required', 'string', 'max:100'],
            'expense_date' => ['required', 'date'],
            'description' => ['sometimes', 'nullable', 'string'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_source' => ['required', 'string', 'in:employee_advance,personal_money,owner_direct_payment'],
            'bill_path' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
