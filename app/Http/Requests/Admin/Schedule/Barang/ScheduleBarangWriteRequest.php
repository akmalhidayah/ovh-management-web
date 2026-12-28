<?php

namespace App\Http\Requests\Admin\Schedule\Barang;

use App\Support\Schedule\Barang\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request mutasi Rencana Kerja Barang (hanya Super Admin & Admin).
 */
abstract class ScheduleBarangWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Access::canManage($this->user());
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda hanya memiliki akses lihat untuk Rencana Kerja Barang.');
    }
}
