<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\EmployeeAttendance\StoreAttendanceRequest;
use App\Http\Requests\Api\V1\EmployeeAttendance\UpdateAttendanceRequest;
use App\Http\Resources\Api\V1\EmployeeAttendanceResource;
use App\Models\EmployeeAttendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeAttendanceController extends BaseController
{
    public function index(Request $request): JsonResponse
    {
        $query = EmployeeAttendance::with(['employee', 'project']);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->filled('attendance_status')) {
            $query->where('attendance_status', $request->attendance_status);
        }

        if ($request->filled('date_from')) {
            $query->where('attendance_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('attendance_date', '<=', $request->date_to);
        }

        $query->orderByDesc('attendance_date');

        $attendance = $query->paginate($request->input('per_page', 20));

        return $this->paginatedResponse(
            $attendance->through(fn ($a) => new EmployeeAttendanceResource($a)),
            'Attendance records retrieved'
        );
    }

    public function store(StoreAttendanceRequest $request): JsonResponse
    {
        $exists = EmployeeAttendance::where('employee_id', $request->employee_id)
            ->where('attendance_date', $request->attendance_date)
            ->exists();

        if ($exists) {
            return $this->error('Attendance already recorded for this employee on this date.', 422);
        }

        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $attendance = EmployeeAttendance::create($data);

        return $this->success(
            new EmployeeAttendanceResource($attendance->load(['employee', 'project'])),
            'Attendance recorded successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $attendance = EmployeeAttendance::with(['employee', 'project'])->findOrFail($id);

        return $this->success(
            new EmployeeAttendanceResource($attendance),
            'Attendance record retrieved'
        );
    }

    public function update(UpdateAttendanceRequest $request, string $id): JsonResponse
    {
        $attendance = EmployeeAttendance::findOrFail($id);
        $attendance->update($request->validated());

        return $this->success(
            new EmployeeAttendanceResource($attendance->fresh()->load(['employee', 'project'])),
            'Attendance updated successfully'
        );
    }
}
