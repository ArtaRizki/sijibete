<?php

namespace App\Traits;

use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $builder): void {
            if (! Auth::hasUser()) {
                return;
            }

            $user = Auth::user();

            if ($user && ($user->role ?? null) !== 'super_admin' && $user->school_id !== null) {
                $builder->where($builder->getModel()->getTable() . '.school_id', $user->school_id);
            }
        });

        static::creating(function (Model $model): void {
            if (! empty($model->school_id) || ! Auth::hasUser()) {
                return;
            }

            $user = Auth::user();

            if ($user && ($user->role ?? null) !== 'super_admin' && $user->school_id !== null) {
                $model->school_id = $user->school_id;
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
