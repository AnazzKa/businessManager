<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory, HasUuid, BelongsToUser;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'supplier_name',
        'mobile',
        'address',
        'email',
        'notes',
        'status',
    ];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
