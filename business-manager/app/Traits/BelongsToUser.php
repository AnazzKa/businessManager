<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::creating(function ($model) {
            if (empty($model->user_id)) {
                $userId = Auth::guard('sanctum')->id() ?? Auth::id();
                if ($userId) {
                    $model->user_id = $userId;
                }
            }
        });

        static::addGlobalScope('owner', function (Builder $builder) {
            $userId = Auth::guard('sanctum')->id() ?? Auth::id();
            if ($userId) {
                $builder->where($builder->getModel()->getTable() . '.user_id', $userId);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
