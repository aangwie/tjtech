<?php

namespace App\Traits;

use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToTenant
{
    /**
     * The "booted" method of the model.
     */
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (Auth::check()) {
                $user = Auth::user();
                if ($user->isAdmin()) {
                    $model->admin_id = $user->id;
                } elseif ($user->isOperator()) {
                    $model->admin_id = $user->parent_id;
                } elseif ($user->isSuperAdmin() && empty($model->admin_id)) {
                    // Superadmin boleh menetapkan pemilik data lewat admin_id,
                    // tetapi default-nya tetap dirinya sendiri.
                    $model->admin_id = $user->id;
                }
            }
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
