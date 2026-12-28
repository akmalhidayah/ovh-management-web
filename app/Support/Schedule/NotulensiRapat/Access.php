<?php

namespace App\Support\Schedule\NotulensiRapat;

use App\Models\User;
use App\Support\AdminMenuPermissions;

/**
 * Guard hak akses modul Rencana Kerja Notulensi Rapat (menu: planning.schedule).
 * Role super_admin dan admin boleh mengelola data; role approval hanya baca/unduh PDF jika diberi izin menu.
 */
class Access
{
    public const MENU_KEY = 'planning.schedule';

    public const MANAGER_ROLES = [
        AdminMenuPermissions::ROLE_SUPER_ADMIN,
        AdminMenuPermissions::ROLE_ADMIN,
    ];

    public static function canView(?User $user): bool
    {
        return AdminMenuPermissions::canSee($user, self::MENU_KEY);
    }

    public static function canManage(?User $user): bool
    {
        return self::canView($user)
            && in_array($user?->effectiveAdminRole(), self::MANAGER_ROLES, true);
    }
}
