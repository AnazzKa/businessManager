<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectContract extends Model
{
    use HasUuid, BelongsToUser;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'project_id',
        'contract_number',
        'title',
        'contract_date',
        'start_date',
        'completion_date',
        'agreed_amount',
        'advance_expected',
        'included_work',
        'excluded_work',
        'payment_terms',
        'terms_conditions',
        'document_path',
        'status',
        'version_number',
    ];

    protected $casts = [
        'contract_date' => 'date',
        'start_date' => 'date',
        'completion_date' => 'date',
        'agreed_amount' => 'integer',
        'advance_expected' => 'integer',
        'version_number' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
