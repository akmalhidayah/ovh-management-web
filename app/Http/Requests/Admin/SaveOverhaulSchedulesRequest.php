<?php

namespace App\Http\Requests\Admin;

use App\Models\OverhaulScheduleRevision;
use App\Services\OverhaulPlanningService;
use Illuminate\Validation\Rule;

class SaveOverhaulSchedulesRequest extends OverhaulPlanningWriteRequest
{
    public function rules(): array
    {
        $date = ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:2199-12-31'];
        $days = ['nullable', 'numeric', 'min:0', 'max:3660'];

        return [
            'kind' => ['required', 'string', Rule::in(OverhaulScheduleRevision::KINDS)],
            'mode' => ['required', 'string', Rule::in([OverhaulPlanningService::MODE_PLAN, OverhaulPlanningService::MODE_ACTUAL])],
            'changes' => ['required', 'array', 'min:1', 'max:20'],
            'changes.*' => ['array:year,revision,lock_version,rows'],
            'changes.*.year' => ['required', 'integer', 'between:1900,2199', 'distinct'],
            'changes.*.revision' => ['required', 'integer', 'between:0,99'],
            'changes.*.lock_version' => ['nullable', 'integer', 'min:0'],
            'changes.*.rows' => ['present', 'array', 'max:'.OverhaulPlanningService::MAX_ROWS],
            'changes.*.rows.*' => ['array'],
            'changes.*.rows.*.id' => ['nullable', 'string', 'max:64'],
            'changes.*.rows.*.plant' => ['nullable', 'string', 'max:160'],
            'changes.*.rows.*.area' => ['nullable', 'string', 'max:160'],
            'changes.*.rows.*.name' => ['nullable', 'string', 'max:160'],
            'changes.*.rows.*.pic' => ['nullable', 'string', 'max:60'],
            'changes.*.rows.*.plan' => ['nullable', 'array'],
            'changes.*.rows.*.plan.start' => $date,
            'changes.*.rows.*.plan.end' => $date,
            'changes.*.rows.*.plan.days' => $days,
            'changes.*.rows.*.actual' => ['nullable', 'array'],
            'changes.*.rows.*.actual.start' => $date,
            'changes.*.rows.*.actual.end' => $date,
            'changes.*.rows.*.actual.days' => $days,
        ];
    }

    public function messages(): array
    {
        return [
            'kind.in' => 'Jenis jadwal tidak dikenal.',
            'mode.in' => 'Mode penyimpanan tidak dikenal.',
            'changes.max' => 'Maksimal 20 tahun dapat disimpan sekaligus.',
            'changes.*.year.distinct' => 'Tahun yang sama dikirim lebih dari sekali.',
            'changes.*.revision.between' => 'Nomor revisi harus antara 0 dan 99.',
            'changes.*.rows.max' => 'Jumlah baris melebihi batas '.OverhaulPlanningService::MAX_ROWS.' per jadwal.',
            'changes.*.rows.*.*.max' => 'Teks terlalu panjang.',
            'changes.*.rows.*.*.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Tanggal kosong dari form dikirim sebagai string kosong; samakan menjadi null.
        $changes = $this->input('changes');

        if (! is_array($changes)) {
            return;
        }

        foreach ($changes as $c => $change) {
            foreach ((is_array($change) ? ($change['rows'] ?? []) : []) as $r => $row) {
                foreach (['plan', 'actual'] as $period) {
                    foreach (['start', 'end'] as $edge) {
                        if (is_array($row) && ($row[$period][$edge] ?? null) === '') {
                            $changes[$c]['rows'][$r][$period][$edge] = null;
                        }
                    }
                }
            }
        }

        $this->merge(['changes' => $changes]);
    }
}
