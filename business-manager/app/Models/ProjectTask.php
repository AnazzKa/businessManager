<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectTask extends Model
{
    use HasUuid, BelongsToUser, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;
    protected $table = 'project_tasks';

    protected $fillable = [
        'user_id',
        'project_id',
        'task_name',
        'description',
        'category',
        'quantity',
        'unit',
        'rate',
        'total_amount',
        'is_additional_work',
        'customer_approved',
        'assigned_employee_id',
        'start_date',
        'due_date',
        'completed_date',
        'priority',
        'status',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'rate' => 'integer',
        'total_amount' => 'integer',
        'is_additional_work' => 'boolean',
        'customer_approved' => 'boolean',
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }
}
