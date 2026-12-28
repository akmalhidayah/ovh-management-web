<?php

namespace App\Http\Requests\Admin\Schedule\Pgo;

use App\Support\Schedule\Pgo\Access;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class SchedulePgoWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Access::canManage($this->user());
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak memiliki hak akses untuk mengubah data Rencana Kerja PGO & TS.');
    }
}
