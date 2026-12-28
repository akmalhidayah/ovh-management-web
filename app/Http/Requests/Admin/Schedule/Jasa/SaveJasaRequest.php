<?php

namespace App\Http\Requests\Admin\Schedule\Jasa;

use App\Models\ScheduleJasaRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveJasaRequest extends ScheduleJasaWriteRequest
{
    protected function prepareForValidation(): void
    {
        $isDraft = filter_var($this->input('is_draft', $this->input('draft', false)), FILTER_VALIDATE_BOOLEAN);

        $nullableNumeric = ['duration', 'qty', 'price', 'duration_approved', 'qty_approved', 'price_approved'];
        $trimmedStrings = [
            'plant', 'area', 'functional_location', 'equipment_name', 'equipment_id', 'unit',
            'notification', 'description', 'uom_duration', 'uom_qty',
            'uom_duration_approved', 'uom_qty_approved', 'process', 'detail', 'evaluation_note',
        ];

        $cleaned = [
            'is_draft' => $isDraft,
            'status' => $isDraft
                ? ScheduleJasaRequest::STATUS_PENDING
                : ($this->input('status') ?: ScheduleJasaRequest::STATUS_PENDING),
        ];

        foreach ($trimmedStrings as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $val = trim($this->input($field));
                $cleaned[$field] = $val === '' ? null : $val;
            }
        }

        foreach ($nullableNumeric as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $cleaned[$field] = null;
            }
        }

        $this->merge($cleaned);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isDraft = (bool) $this->input('is_draft', false);
        $status = (string) $this->input('status', ScheduleJasaRequest::STATUS_PENDING);
        $isApprovedFinal = ! $isDraft && $status === ScheduleJasaRequest::STATUS_APPROVED;

        $reqStr = static fn (int $max): array => [$isDraft ? 'nullable' : 'required', 'string', 'max:'.$max];

        return [
            'is_draft' => ['required', 'boolean'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:160'],

            // Grup 1: Lokasi & Unit Kerja
            'area' => $reqStr(100),
            'functional_location' => $reqStr(160),
            'equipment_name' => $reqStr(255),
            'equipment_id' => $reqStr(100),

            // Grup 2: Order Permintaan
            'notification' => $reqStr(80),
            'description' => $reqStr(255),
            'duration' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999']
                : ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'uom_duration' => $reqStr(40),
            'qty' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999']
                : ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'uom_qty' => $reqStr(40),
            'price' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999999']
                : ['required', 'numeric', 'min:0', 'max:999999999999999'],

            // Grup 3: Evaluasi
            'duration_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'uom_duration_approved' => ['nullable', 'string', 'max:40'],
            'qty_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'uom_qty_approved' => ['nullable', 'string', 'max:40'],
            'price_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'status' => ['required', 'string', Rule::in(ScheduleJasaRequest::STATUSES)],
            'process' => $isApprovedFinal
                ? ['required', 'string', Rule::in(ScheduleJasaRequest::PROCUREMENT_PROCESSES)]
                : ['nullable', 'string', 'max:80'],
            'detail' => ['nullable', 'string', 'max:10000'],
            'evaluation_note' => ['nullable', 'string', 'max:5000'],
            'submitted_by_name' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.required' => 'Tahun wajib diisi.',
            'plant.required' => 'Pabrik wajib dipilih.',
            'unit.required' => 'Unit kerja wajib diisi.',
            'area.required' => 'Area wajib diisi untuk simpan final.',
            'functional_location.required' => 'Functional Location wajib diisi untuk simpan final.',
            'equipment_name.required' => 'Nama peralatan wajib diisi untuk simpan final.',
            'equipment_id.required' => 'ID peralatan wajib diisi untuk simpan final.',
            'notification.required' => 'Notifikasi wajib diisi untuk simpan final.',
            'description.required' => 'Program kerja wajib diisi untuk simpan final.',
            'duration.required' => 'Durasi wajib diisi.',
            'duration.gt' => 'Durasi harus lebih dari 0.',
            'uom_duration.required' => 'UoM Durasi wajib diisi.',
            'qty.required' => 'Quantity wajib diisi.',
            'qty.gt' => 'Quantity harus lebih dari 0.',
            'uom_qty.required' => 'UoM Qty wajib diisi.',
            'price.required' => 'Harga satuan wajib diisi.',
            'price.min' => 'Harga satuan tidak boleh negatif.',
            'process.required' => 'Proses pengadaan wajib dipilih saat status Disetujui (Lanjut).',
            'process.in' => 'Proses pengadaan yang dipilih tidak valid.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $isDraft = (bool) $this->input('is_draft', false);
                $status = (string) $this->input('status', ScheduleJasaRequest::STATUS_PENDING);

                if ($isDraft || ! ScheduleJasaRequest::hasEvaluationStatus($status)) {
                    return;
                }

                $duration = (float) $this->input('duration');
                $uomDuration = mb_strtolower(trim((string) $this->input('uom_duration', '')), 'UTF-8');
                $durationApproved = $this->input('duration_approved') !== null
                    ? (float) $this->input('duration_approved')
                    : $duration;
                $uomDurationApproved = mb_strtolower(
                    trim((string) ($this->input('uom_duration_approved') ?: $this->input('uom_duration', ''))),
                    'UTF-8'
                );

                if ($durationApproved <= 0) {
                    $validator->errors()->add('duration_approved', 'Durasi disetujui harus lebih dari 0.');
                } elseif ($uomDuration !== '' && $uomDurationApproved === $uomDuration && $durationApproved > $duration) {
                    $validator->errors()->add(
                        'duration_approved',
                        'Durasi disetujui tidak boleh melebihi durasi permintaan untuk satuan yang sama.'
                    );
                }

                $qty = (float) $this->input('qty');
                $uomQty = mb_strtolower(trim((string) $this->input('uom_qty', '')), 'UTF-8');
                $qtyApproved = $this->input('qty_approved') !== null
                    ? (float) $this->input('qty_approved')
                    : $qty;
                $uomQtyApproved = mb_strtolower(
                    trim((string) ($this->input('uom_qty_approved') ?: $this->input('uom_qty', ''))),
                    'UTF-8'
                );

                if ($qtyApproved <= 0) {
                    $validator->errors()->add('qty_approved', 'Qty disetujui harus lebih dari 0.');
                } elseif ($uomQty !== '' && $uomQtyApproved === $uomQty && $qtyApproved > $qty) {
                    $validator->errors()->add(
                        'qty_approved',
                        'Qty disetujui tidak boleh melebihi qty permintaan untuk satuan yang sama.'
                    );
                }
            },
        ];
    }
}
