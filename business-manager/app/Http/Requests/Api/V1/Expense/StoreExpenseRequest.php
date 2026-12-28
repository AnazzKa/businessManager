<?php

namespace App\Http\Requests\Api\V1\Expense;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['sometimes', 'nullable', 'uuid', 'exists:projects,id'],
            'employee_id' => ['sometimes', 'nullable', 'uuid', 'exists:employees,id'],
            'supplier_id' => ['sometimes', 'nullable', 'uuid', 'exists:suppliers,id'],
            'category' => ['required', 'string', 'max:100'],
            'expense_title' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'amount' => ['required', 'integer', 'min:1'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'account_id' => ['sometimes', 'nullable', 'uuid', 'exists:accounts,id'],
            'paid_by' => ['sometimes', 'nullable', 'string', 'max:255'],
            'receipt_path' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
