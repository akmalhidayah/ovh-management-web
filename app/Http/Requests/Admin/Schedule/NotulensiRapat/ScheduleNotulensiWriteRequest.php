<?php

namespace App\Http\Requests\Admin\Schedule\NotulensiRapat;

use App\Support\Schedule\NotulensiRapat\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class ScheduleNotulensiWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Access::canManage($this->user());
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak memiliki hak akses untuk mengubah data Notulensi Rapat.');
    }
}
