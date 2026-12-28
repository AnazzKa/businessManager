<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SyncRecord extends Model
{
    use HasFactory, HasUuid, BelongsToUser;

    protected $table = 'sync_records';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'device_uuid',
        'table_name',
        'record_id',
        'operation',
        'version',
        'payload_hash',
        'synced_at',
    ];

    protected $casts = [
        'version' => 'integer',
        'synced_at' => 'datetime',
    ];
}
