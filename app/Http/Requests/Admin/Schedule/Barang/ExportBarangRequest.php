<?php

namespace App\Http\Requests\Admin\Schedule\Barang;

use App\Models\ScheduleBarangNote;
use App\Support\Schedule\Barang\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportBarangRequest extends FormRequest
{
    public const TABS = [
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
            'tab' => ['required', 'string', Rule::in(self::TABS)],
            'mode' => ['nullable', 'string', Rule::in(['summary', 'detail'])],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:160'],
            'scope' => ['nullable', 'string', Rule::in(ScheduleBarangNote::SCOPES)],
            'reference_id' => ['nullable', 'integer', 'min:1'],
            'inline' => ['nullable', 'boolean'],
        ];
    }
}
