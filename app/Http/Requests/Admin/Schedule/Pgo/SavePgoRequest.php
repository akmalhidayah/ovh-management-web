<?php

namespace App\Http\Requests\Admin\Schedule\Pgo;

use App\Models\SchedulePgoRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SavePgoRequest extends SchedulePgoWriteRequest
{
    public const ALLOWED_PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const ALLOWED_DRAWING_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'dwg'];

    public const MAX_FILE_KB = 10240;

    protected function prepareForValidation(): void
    {
        $isDraft = filter_var($this->input('is_draft', $this->input('draft', false)), FILTER_VALIDATE_BOOLEAN);
        $evaluationMode = filter_var($this->input('evaluation_mode', false), FILTER_VALIDATE_BOOLEAN);

        $orderNo = $this->input('order_no');
        if ($orderNo === null && $this->has('order')) {
            $orderNo = $this->input('order');
        }

        $nullableNumeric = ['days', 'qty', 'price', 'qty_approved', 'price_approved'];
        $trimmedStrings = [
            'plant', 'plant_section', 'unit', 'functional_location', 'equipment_id', 'program',
            'executor', 'stage', 'notification', 'reservation', 'material_no', 'short_text',
            'long_text', 'scope_of_work', 'mrp_type', 'po_ref', 'usage_plan', 'uom',
            'pic', 'evaluation_note', 'submitted_by_name',
        ];

        $cleaned = [
            'is_draft' => $isDraft,
            'evaluation_mode' => $evaluationMode,
            'order_no' => is_string($orderNo) ? (trim($orderNo) === '' ? null : trim($orderNo)) : $orderNo,
            'po_date' => $this->input('po_date') === '' ? null : $this->input('po_date'),
            'executor' => trim((string) ($this->input('executor') ?: SchedulePgoRequest::EXECUTOR_PGO)),
            'status' => $isDraft
                ? SchedulePgoRequest::STATUS_PENDING
                : ($this->input('status') ?: SchedulePgoRequest::STATUS_PENDING),
        ];

        foreach ($trimmedStrings as $field) {
            if ($field === 'executor') {
                continue;
            }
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

        return [
            'is_draft' => ['required', 'boolean'],
            'evaluation_mode' => ['sometimes', 'boolean'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'plant_section' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:160'],
            'functional_location' => ['nullable', 'string', 'max:160'],
            'equipment_id' => ['nullable', 'string', 'max:100'],
            'program' => ['nullable', 'string', 'max:255'],

            // Pekerjaan & Material PGO/TS
            'executor' => ['required', 'string', Rule::in(SchedulePgoRequest::EXECUTORS)],
            'stage' => ['nullable', 'string', Rule::in(SchedulePgoRequest::STAGES)],
            'notification' => ['nullable', 'string', 'max:80'],
            'order_no' => ['nullable', 'string', 'max:80'],
            'reservation' => ['nullable', 'string', 'max:80'],
            'material_no' => [$isDraft ? 'nullable' : 'required', 'string', 'max:100'],
            'short_text' => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'long_text' => ['nullable', 'string', 'max:10000'],
            'scope_of_work' => ['nullable', 'string', 'max:10000'],
            'mrp_type' => ['nullable', 'string', 'max:40'],
            'po_ref' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date_format:Y-m-d'],
            'usage_plan' => ['nullable', 'string', 'max:120'],

            // Kuantitas, Hari & Biaya
            'days' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'qty' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999']
                : ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'uom' => [$isDraft ? 'nullable' : 'required', 'string', 'max:40'],
            'price' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999999']
                : ['required', 'numeric', 'min:0', 'max:999999999999999'],

            // Lampiran (Foto Lokasi & Drawing)
            'location_photo' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
            'remove_location_photo' => ['nullable', 'boolean'],
            'drawing' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
            'remove_drawing' => ['nullable', 'boolean'],

            // Evaluasi Tim PGO/OVH
            'bom_status' => ['nullable', 'string', Rule::in([SchedulePgoRequest::BOM_OK, SchedulePgoRequest::BOM_NO])],
            'qty_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'price_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'status' => ['required', 'string', Rule::in(SchedulePgoRequest::STATUSES)],
            'pic' => ['nullable', 'string', 'max:120'],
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
            'executor.in' => 'Eksekutor pekerjaan harus PGO atau TS.',
            'material_no.required' => 'Nomor material wajib diisi untuk simpan final.',
            'short_text.required' => 'Deskripsi material / pekerjaan wajib diisi untuk simpan final.',
            'qty.required' => 'Quantity wajib diisi.',
            'qty.gt' => 'Quantity harus lebih dari 0.',
            'uom.required' => 'UoM wajib diisi.',
            'price.required' => 'Harga satuan wajib diisi.',
            'location_photo.max' => 'Ukuran foto lokasi pekerjaan maksimal 10 MB.',
            'drawing.max' => 'Ukuran file drawing maksimal 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $photo = $this->file('location_photo');
                if ($photo instanceof UploadedFile) {
                    $this->validateLocationPhoto($validator, $photo);
                }

                $drawing = $this->file('drawing');
                if ($drawing instanceof UploadedFile) {
                    $this->validateDrawingFile($validator, $drawing);
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $isDraft = (bool) $this->input('is_draft', false);
                $status = (string) $this->input('status', SchedulePgoRequest::STATUS_PENDING);

                if ($isDraft || $status !== SchedulePgoRequest::STATUS_APPROVED) {
                    return;
                }

                $qty = (float) $this->input('qty', 0);
                $qtyApproved = $this->input('qty_approved') !== null
                    ? (float) $this->input('qty_approved')
                    : $qty;

                if ($qtyApproved <= 0) {
                    $validator->errors()->add('qty_approved', 'Qty disetujui harus lebih dari 0 saat status Disetujui.');
                } elseif ($qtyApproved > $qty) {
                    $validator->errors()->add('qty_approved', 'Qty disetujui tidak boleh melebihi qty permintaan.');
                }
            },
        ];
    }

    private function validateLocationPhoto(Validator $validator, UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_PHOTO_EXTENSIONS, true)) {
            $validator->errors()->add('location_photo', 'Foto lokasi pekerjaan harus berformat JPG, JPEG, PNG, atau WEBP.');

            return;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            $validator->errors()->add('location_photo', 'Foto lokasi pekerjaan tidak dapat dibaca.');

            return;
        }

        $imageInfo = @getimagesize($realPath);
        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if ($imageInfo === false || ! in_array($imageInfo[2], $allowedTypes, true)) {
            $validator->errors()->add('location_photo', 'Isi file foto lokasi tidak valid atau rusak.');
        }
    }

    private function validateDrawingFile(Validator $validator, UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_DRAWING_EXTENSIONS, true)) {
            $validator->errors()->add('drawing', 'Format file drawing harus JPG, JPEG, PNG, WEBP, PDF, atau DWG.');

            return;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            $validator->errors()->add('drawing', 'File drawing tidak dapat dibaca.');

            return;
        }

        $header = (string) file_get_contents($realPath, false, null, 0, 32);

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $imageInfo = @getimagesize($realPath);
            $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
            if ($imageInfo === false || ! in_array($imageInfo[2], $allowedTypes, true)) {
                $validator->errors()->add('drawing', 'Isi file gambar drawing tidak valid atau rusak.');
            }

            return;
        }

        if ($extension === 'pdf') {
            if (! str_starts_with(ltrim($header), '%PDF-')) {
                $validator->errors()->add('drawing', 'Isi file PDF drawing tidak valid.');
            }

            return;
        }

        if ($extension === 'dwg') {
            if (preg_match('/^\s*(<\?php|<!doctype|<html|<script|<svg)/i', $header) === 1) {
                $validator->errors()->add('drawing', 'Isi file DWG tidak valid.');
            }
        }
    }
}
