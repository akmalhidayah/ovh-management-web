<?php

namespace App\Http\Requests\Admin\Schedule\Jasa;

use App\Models\ScheduleJasaBudget;
use App\Models\ScheduleJasaNote;
use App\Models\ScheduleJasaRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveJasaNoteRequest extends ScheduleJasaWriteRequest
{
    protected function prepareForValidation(): void
    {
        $content = $this->input('content');
        if ($content === null && $this->has('text')) {
            $content = $this->input('text');
        }

        $noteDate = $this->input('note_date');
        if ($noteDate === null && $this->has('date')) {
            $noteDate = $this->input('date');
        }

        $scope = $this->input('scope');
        $referenceId = $this->input('reference_id');

        if ($scope === ScheduleJasaNote::SCOPE_IMPORTANT || $referenceId === '' || $referenceId === null) {
            $referenceId = null;
        }

        $this->merge([
            'scope' => is_string($scope) ? trim($scope) : $scope,
            'reference_id' => $referenceId,
            'note_date' => $noteDate,
            'content' => is_string($content) ? trim($content) : $content,
            'is_draft' => filter_var($this->input('is_draft', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('note') instanceof ScheduleJasaNote;

        return [
            'scope' => [$isUpdate ? 'sometimes' : 'required', 'string', Rule::in(ScheduleJasaNote::SCOPES)],
            'reference_id' => ['nullable', 'integer', 'min:1'],
            'note_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'string', Rule::in(ScheduleJasaNote::STATUSES)],
            'content' => ['required', 'string', 'max:500'],
            'is_draft' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scope.required' => 'Cakupan catatan wajib ditentukan.',
            'note_date.required' => 'Tanggal catatan wajib diisi.',
            'note_date.date_format' => 'Format tanggal catatan harus YYYY-MM-DD.',
            'status.required' => 'Status catatan wajib dipilih.',
            'content.required' => 'Isi informasi atau catatan tidak boleh kosong.',
            'content.max' => 'Isi informasi atau catatan maksimal 500 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $existing = $this->route('note');
                $scope = $this->input('scope') ?? ($existing instanceof ScheduleJasaNote ? $existing->scope : null);
                $referenceId = $this->input('reference_id') ?? ($existing instanceof ScheduleJasaNote ? $existing->reference_id : null);

                if ($scope === ScheduleJasaNote::SCOPE_IMPORTANT) {
                    return;
                }

                if (! $referenceId) {
                    $validator->errors()->add('reference_id', 'Referensi data wajib diisi untuk catatan ajuan atau anggaran.');

                    return;
                }

                if ($scope === ScheduleJasaNote::SCOPE_REQUEST && ! ScheduleJasaRequest::query()->whereKey($referenceId)->exists()) {
                    $validator->errors()->add('reference_id', 'Data ajuan jasa yang dirujuk tidak ditemukan.');
                }

                if ($scope === ScheduleJasaNote::SCOPE_BUDGET && ! ScheduleJasaBudget::query()->whereKey($referenceId)->exists()) {
                    $validator->errors()->add('reference_id', 'Data rencana anggaran jasa yang dirujuk tidak ditemukan.');
                }
            },
        ];
    }
}
