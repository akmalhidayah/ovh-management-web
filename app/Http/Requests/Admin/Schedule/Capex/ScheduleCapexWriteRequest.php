<?php

namespace App\Http\Requests\Admin\Schedule\Capex;

use App\Support\Schedule\Capex\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class ScheduleCapexWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Access::canManage($this->user());
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak memiliki hak akses untuk mengubah data Rencana Kerja Capex.');
    }
}
