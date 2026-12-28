<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::creating(function ($model) {
            if (empty($model->user_id)) {
                $user = request()->user();
                if ($user) {
                    $model->user_id = $user->id;
                }
            }
        });

        static::addGlobalScope('owner', function (Builder $builder) {
            $user = request()->user();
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
