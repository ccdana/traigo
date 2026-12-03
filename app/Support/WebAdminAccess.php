<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

/** Permiso exclusivo de la web; los roles y permisos móviles no cambian. */
final class WebAdminAccess
{
    public static function matchesLogin(mixed $login): bool
    {
        return is_string($login) && hash_equals(
            Str::upper(trim((string) config('traigo.web.admin_code'))),
            Str::upper(trim($login)),
        );
    }

    public static function allows(?User $user): bool
    {
        return $user?->is_active && $user->role === UserRole::Management;
    }
}
