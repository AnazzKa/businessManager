<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSalaryRecord extends Model
{
    use HasFactory, HasUuid, BelongsToUser;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'employee_id',
        'project_id',
        'period_start',
        'period_end',
        'salary_type',
        'days_worked',
        'rate',
        'gross_amount',
        'bonus_amount',
        'deduction_amount',
        'net_amount',
        'status',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'days_worked' => 'decimal:1',
        'rate' => 'integer',
        'gross_amount' => 'integer',
        'bonus_amount' => 'integer',
        'deduction_amount' => 'integer',
        'net_amount' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
