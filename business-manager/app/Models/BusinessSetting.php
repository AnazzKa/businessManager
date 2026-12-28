<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    use HasUuid, BelongsToUser;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'business_name',
        'owner_name',
        'mobile',
        'email',
        'address',
        'logo_path',
        'gst_number',
        'currency',
        'timezone',
    ];
}
