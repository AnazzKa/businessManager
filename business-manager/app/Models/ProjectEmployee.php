<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectEmployee extends Model
{
    use HasFactory, HasUuid, BelongsToUser;

    protected $table = 'project_employees';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'project_id',
        'employee_id',
        'assigned_date',
        'end_date',
        'agreed_labour_amount',
        'description',
        'status',
    ];

    protected $casts = [
        'assigned_date' => 'date',
        'end_date' => 'date',
        'agreed_labour_amount' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
