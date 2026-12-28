<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSettlement extends Model
{
    use HasFactory, HasUuid, BelongsToUser;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'employee_id',
        'settlement_number',
        'period_start',
        'period_end',
        'advance_given',
        'approved_expenses',
        'cash_returned',
        'advance_balance',
        'wages_earned',
        'salary_paid',
        'salary_balance',
        'adjustments',
        'total_paid',
        'settlement_date',
        'notes',
        'status',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'settlement_date' => 'date',
        'advance_given' => 'integer',
        'approved_expenses' => 'integer',
        'cash_returned' => 'integer',
        'advance_balance' => 'integer',
        'wages_earned' => 'integer',
        'salary_paid' => 'integer',
        'salary_balance' => 'integer',
        'adjustments' => 'integer',
        'total_paid' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
