<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToUser
{
    protected static function resolveAuthUser()
    {
        return request()->user()
            ?? Auth::guard('sanctum')->user()
            ?? Auth::user();
    }

    public static function bootBelongsToUser(): void
    {
        static::creating(function ($model) {
            if (empty($model->user_id)) {
                $user = static::resolveAuthUser();
                if ($user) {
                    $model->user_id = $user->id;
                }
            }
        });

        static::addGlobalScope('owner', function (Builder $builder) {
            $user = static::resolveAuthUser();
            if ($user) {
                $builder->where($builder->getModel()->getTable() . '.user_id', $user->id);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
