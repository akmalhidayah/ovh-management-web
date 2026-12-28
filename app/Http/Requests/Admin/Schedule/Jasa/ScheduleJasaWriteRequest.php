<?php

namespace App\Http\Requests\Admin\Schedule\Jasa;

use App\Support\Schedule\Jasa\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request mutasi Rencana Kerja Jasa (hanya Super Admin & Admin).
 */
abstract class ScheduleJasaWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Access::canManage($this->user());
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda hanya memiliki akses lihat untuk Rencana Kerja Jasa.');
    }
}
