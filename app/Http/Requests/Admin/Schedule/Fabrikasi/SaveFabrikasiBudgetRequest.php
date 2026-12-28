<?php

namespace App\Http\Requests\Admin\Schedule\Fabrikasi;

use App\Models\ScheduleFabrikasiBudget;
use Illuminate\Validation\Validator;

class SaveFabrikasiBudgetRequest extends ScheduleFabrikasiWriteRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'plant' => is_string($this->input('plant')) ? trim($this->input('plant')) : $this->input('plant'),
            'unit' => is_string($this->input('unit')) ? trim($this->input('unit')) : $this->input('unit'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.required' => 'Tahun rencana anggaran wajib diisi.',
            'plant.required' => 'Pabrik wajib dipilih.',
            'unit.required' => 'Unit kerja wajib diisi.',
            'amount.required' => 'Nominal rencana anggaran wajib diisi.',
            'amount.gt' => 'Nominal rencana anggaran harus lebih dari 0.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $budget = $this->route('budget');
                $ignoreId = $budget instanceof ScheduleFabrikasiBudget ? $budget->id : null;
                $normalized = ScheduleFabrikasiBudget::normalizeUnit((string) $this->input('unit'));

                $exists = ScheduleFabrikasiBudget::query()
                    ->where('year', (int) $this->input('year'))
                    ->where('plant', (string) $this->input('plant'))
                    ->where('unit_normalized', $normalized)
                    ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'unit',
                        'Rencana anggaran untuk unit kerja, pabrik, dan tahun tersebut sudah ada.'
                    );
                }
            },
        ];
    }
}
