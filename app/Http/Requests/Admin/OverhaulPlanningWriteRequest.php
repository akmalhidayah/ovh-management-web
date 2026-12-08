<?php

namespace App\Http\Requests\Admin;

use App\Support\OverhaulPlanningAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request yang mengubah data Rencana Overhaul: hanya Super Admin & Admin.
 */
abstract class OverhaulPlanningWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return OverhaulPlanningAccess::canManage($this->user());
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda hanya memiliki akses lihat untuk Rencana Overhaul & Pengadaan.');
    }

    /**
     * Metadata audit (tanpa data sensitif).
     */
    public function auditMeta(): array
    {
        return [
            'ip' => $this->ip(),
            'user_agent' => (string) $this->userAgent(),
        ];
    }
}
