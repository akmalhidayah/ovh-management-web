<?php

namespace App\Http\Requests\Admin\Schedule\Jasa;

use App\Models\ScheduleJasaNote;
use App\Support\Schedule\Jasa\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportJasaRequest extends FormRequest
{
    public const TABS = [
        'disetujui',
        'intern',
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
            'tab' => ['required', 'string', Rule::in(self::TABS)],
            'mode' => ['nullable', 'string', Rule::in(['summary', 'detail'])],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:160'],
            'scope' => ['nullable', 'string', Rule::in(ScheduleJasaNote::SCOPES)],
            'reference_id' => ['nullable', 'integer', 'min:1'],
            'inline' => ['nullable', 'boolean'],
        ];
    }
}
