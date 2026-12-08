<?php

namespace App\Support;

use App\Models\User;

/**
 * Hak akses modul Rencana Overhaul & Pengadaan.
 *
 * - Melihat: siapa pun yang lolos middleware menu `planning.kalender-overhaul`.
 * - Mengubah (buat jadwal, update aktual, catatan, program kerja): Super Admin & Admin.
 *   Role Approval hanya melihat walaupun diberi akses menu.
 */
class OverhaulPlanningAccess
{
    public const MENU_KEY = 'planning.kalender-overhaul';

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
