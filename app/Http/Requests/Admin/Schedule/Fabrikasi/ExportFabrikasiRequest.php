<?php

namespace App\Http\Requests\Admin\Schedule\Fabrikasi;

use App\Models\ScheduleFabrikasiNote;
use App\Support\Schedule\Fabrikasi\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportFabrikasiRequest extends FormRequest
{
    public const ALLOWED_TABS = [
        'disetujui',
        'dibatalkan',
        'rekap',
        'anggaran',
        'budget-manager',
        'notes',
    ];

    public function authorize(): bool
    {
        return Access::canView($this->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tab' => ['required', 'string', Rule::in(self::ALLOWED_TABS)],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:160'],
            'mode' => ['nullable', 'string', Rule::in(['summary', 'detail'])],
            'scope' => ['nullable', 'string', Rule::in(ScheduleFabrikasiNote::SCOPES)],
            'reference_id' => ['nullable', 'integer', 'min:1'],
            'inline' => ['nullable', 'boolean'],
        ];
    }
}
