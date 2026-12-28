<?php

namespace App\Http\Requests\Api\V1\EmployeeAttendance;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['sometimes', 'nullable', 'uuid', 'exists:projects,id'],
            'attendance_status' => ['sometimes', 'string', 'in:present,absent,half_day,leave'],
            'hours_worked' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:24'],
            'overtime_hours' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:24'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
