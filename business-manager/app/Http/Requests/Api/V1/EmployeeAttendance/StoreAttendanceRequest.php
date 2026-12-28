<?php

namespace App\Http\Requests\Api\V1\EmployeeAttendance;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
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
            'attendance_date' => ['required', 'date'],
            'attendance_status' => ['required', 'string', 'in:present,absent,half_day,leave'],
            'hours_worked' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:24'],
            'overtime_hours' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:24'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
