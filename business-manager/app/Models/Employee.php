<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasUuid, BelongsToUser, HasFactory, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'employee_code',
        'name',
        'mobile',
        'address',
        'role',
        'salary_type',
        'daily_rate',
        'weekly_rate',
        'monthly_salary',
        'joining_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'daily_rate' => 'integer',
        'weekly_rate' => 'integer',
        'monthly_salary' => 'integer',
        'joining_date' => 'date',
    ];

    public function projectEmployees(): HasMany
    {
        return $this->hasMany(ProjectEmployee::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(EmployeeAdvance::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(EmployeeExpense::class);
    }

    public function salaryRecords(): HasMany
    {
        return $this->hasMany(EmployeeSalaryRecord::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(EmployeeSettlement::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }
}
