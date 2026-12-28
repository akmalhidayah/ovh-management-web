<?php

namespace App\Support\Schedule\Barang;

use App\Models\User;
use App\Support\AdminMenuPermissions;

/**
 * Hak akses modul Rencana Kerja Barang.
 *
 * - Melihat: siapa pun yang lolos middleware menu `planning.schedule`.
 * - Mengubah (ajuan, pagu anggaran, catatan): Super Admin & Admin.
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
