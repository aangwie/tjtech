<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Helper terpusat untuk identitas tenant (admin pemilik data).
 * - Admin  : id sendiri
 * - Operator: id admin induk (parent_id)
 * - Superadmin: 0 (tanpa batas / global)
 */
class Tenant
{
    public static function id(?object $user = null): int
    {
        $user = $user ?: Auth::user();

        if (! $user) {
            return 0;
        }

        if ($user->isSuperAdmin()) {
            return 0;
        }

        if ($user->isOperator()) {
            return (int) ($user->parent_id ?: $user->id);
        }

        return (int) $user->id;
    }

    /**
     * Terapkan filter kepemilikan pada query (kecuali superadmin).
     */
    public static function scope($query, string $column = 'admin_id', ?object $user = null)
    {
        $tenantId = self::id($user);

        if ($tenantId > 0) {
            $query->where($column, $tenantId);
        }

        return $query;
    }

    /**
     * Cek apakah model milik tenant yang sedang login.
     */
    public static function owns(?object $model, string $column = 'admin_id', ?object $user = null): bool
    {
        $tenantId = self::id($user);

        if ($tenantId === 0) {
            return true; // superadmin
        }

        if (! $model) {
            return false;
        }

        return (int) ($model->{$column} ?? 0) === $tenantId;
    }
}
