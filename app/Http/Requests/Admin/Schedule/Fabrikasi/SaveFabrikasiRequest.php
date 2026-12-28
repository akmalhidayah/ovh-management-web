<?php

namespace App\Http\Requests\Admin\Schedule\Fabrikasi;

use App\Models\ScheduleFabrikasiRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveFabrikasiRequest extends ScheduleFabrikasiWriteRequest
{
    public const ALLOWED_DRAWING_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'dwg'];

    public const MAX_DRAWING_KB = 10240;

    protected function prepareForValidation(): void
    {
        $isDraft = filter_var($this->input('is_draft', $this->input('draft', false)), FILTER_VALIDATE_BOOLEAN);
        $evaluationMode = filter_var($this->input('evaluation_mode', false), FILTER_VALIDATE_BOOLEAN);

        $orderNo = $this->input('order_no');
        if ($orderNo === null && $this->has('order')) {
            $orderNo = $this->input('order');
        }

        $rawMaterials = $this->input('materials');
        if (is_string($rawMaterials)) {
            $decoded = json_decode($rawMaterials, true);
            $rawMaterials = is_array($decoded) ? $decoded : [];
        }

        $materials = [];
        if (is_array($rawMaterials)) {
            foreach (array_values($rawMaterials) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $materialNo = isset($row['material_no']) && is_string($row['material_no']) ? trim($row['material_no']) : '';
                $description = isset($row['description']) && is_string($row['description']) ? trim($row['description']) : '';
                $qtyRaw = $row['qty'] ?? null;
                $uom = isset($row['uom']) && is_string($row['uom']) ? trim($row['uom']) : '';
                $unitPriceRaw = $row['unit_price'] ?? null;

                // Abaikan baris kosong sepenuhnya.
                if ($materialNo === '' && $description === '' && ($qtyRaw === '' || $qtyRaw === null) && ($unitPriceRaw === '' || $unitPriceRaw === null)) {
                    continue;
                }

                $materials[] = [
                    'material_no' => $materialNo !== '' ? $materialNo : null,
                    'description' => $description,
                    'qty' => ($qtyRaw === '' || $qtyRaw === null) ? null : $qtyRaw,
                    'uom' => $uom !== '' ? $uom : null,
                    'unit_price' => ($unitPriceRaw === '' || $unitPriceRaw === null) ? 0 : $unitPriceRaw,
                ];
            }
        }

        $nullableNumeric = ['qty_bom', 'lifetime', 'qty', 'price', 'qty_approved', 'price_approved'];
        $trimmedStrings = [
            'plant', 'plant_section', 'unit', 'work_type', 'executor', 'pic_user', 'pic_phone',
            'notification', 'reservation', 'material_no', 'short_text', 'long_text', 'scope_of_work',
            'program', 'equipment_id', 'uom_bom', 'mrp_type', 'rif', 'mat_group', 'usage_plan',
            'po_ref', 'uom', 'stage', 'pic', 'evaluation_note', 'submitted_by_name',
        ];

        $cleaned = [
            'is_draft' => $isDraft,
            'evaluation_mode' => $evaluationMode,
            'order_no' => is_string($orderNo) ? (trim($orderNo) === '' ? null : trim($orderNo)) : $orderNo,
            'po_date' => $this->input('po_date') === '' ? null : $this->input('po_date'),
            'work_type' => trim((string) ($this->input('work_type') ?: 'Fabrikasi')),
            'status' => $isDraft
                ? ScheduleFabrikasiRequest::STATUS_PENDING
                : ($this->input('status') ?: ScheduleFabrikasiRequest::STATUS_PENDING),
            'materials' => $materials,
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

        return [
            'is_draft' => ['required', 'boolean'],
            'evaluation_mode' => ['sometimes', 'boolean'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'plant_section' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:160'],
            'work_type' => ['required', 'string', Rule::in(ScheduleFabrikasiRequest::WORK_TYPES)],
            'executor' => ['nullable', 'string', Rule::in(ScheduleFabrikasiRequest::EXECUTORS)],

            // Kontak User
            'pic_user' => ['nullable', 'string', 'max:160'],
            'pic_phone' => ['nullable', 'string', 'max:40'],

            // Material & Spesifikasi
            'notification' => ['nullable', 'string', 'max:80'],
            'order_no' => ['nullable', 'string', 'max:80'],
            'reservation' => ['nullable', 'string', 'max:80'],
            'material_no' => [$isDraft ? 'nullable' : 'required', 'string', 'max:100'],
            'short_text' => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'long_text' => ['nullable', 'string', 'max:10000'],
            'scope_of_work' => ['nullable', 'string', 'max:10000'],
            'program' => ['nullable', 'string', 'max:255'],
            'equipment_id' => ['nullable', 'string', 'max:100'],
            'qty_bom' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'uom_bom' => ['nullable', 'string', 'max:40'],
            'mrp_type' => ['nullable', 'string', 'max:40'],
            'rif' => ['nullable', 'string', 'max:40'],
            'mat_group' => ['nullable', 'string', 'max:80'],
            'lifetime' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'usage_plan' => ['nullable', 'string', 'max:120'],
            'po_ref' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date_format:Y-m-d'],

            // Kuantitas & Harga
            'qty' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999']
                : ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'uom' => [$isDraft ? 'nullable' : 'required', 'string', 'max:40'],
            'price' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999999']
                : ['required', 'numeric', 'min:0', 'max:999999999999999'],

            // Rincian Kebutuhan Material Bersarang (PDF hal. 108)
            'materials' => ['sometimes', 'array', 'max:100'],
            'materials.*.material_no' => ['nullable', 'string', 'max:100'],
            'materials.*.description' => ['required', 'string', 'max:255'],
            'materials.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'materials.*.uom' => ['nullable', 'string', 'max:40'],
            'materials.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999999'],

            // Drawing
            'drawing' => ['nullable', 'file', 'max:'.self::MAX_DRAWING_KB],
            'remove_drawing' => ['nullable', 'boolean'],

            // Evaluasi Tim OVH
            'stage' => ['nullable', 'string', Rule::in(ScheduleFabrikasiRequest::STAGES)],
            'bom_status' => ['nullable', 'string', Rule::in([ScheduleFabrikasiRequest::BOM_OK, ScheduleFabrikasiRequest::BOM_NO])],
            'qty_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'price_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'status' => ['required', 'string', Rule::in(ScheduleFabrikasiRequest::STATUSES)],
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
            'work_type.in' => 'Jenis ajuan harus Fabrikasi atau Jasa Fabrikasi.',
            'executor.in' => 'Eksekutor pekerjaan harus BMS atau PKM.',
            'material_no.required' => 'No. Material Master / MDDS wajib diisi untuk simpan final.',
            'short_text.required' => 'Short Text Material wajib diisi untuk simpan final.',
            'qty.required' => 'Quantity wajib diisi.',
            'qty.gt' => 'Quantity harus lebih dari 0.',
            'uom.required' => 'UoM wajib diisi.',
            'price.required' => 'Harga satuan wajib diisi.',
            'materials.*.description.required' => 'Deskripsi rincian kebutuhan material wajib diisi.',
            'materials.*.qty.required' => 'Qty rincian material wajib diisi.',
            'materials.*.qty.gt' => 'Qty rincian material harus lebih dari 0.',
            'drawing.max' => 'Ukuran file drawing/gambar kerja maksimal 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $drawing = $this->file('drawing');
                if ($drawing instanceof UploadedFile) {
                    $this->validateDrawingFile($validator, $drawing);
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $isDraft = (bool) $this->input('is_draft', false);
                $status = (string) $this->input('status', ScheduleFabrikasiRequest::STATUS_PENDING);

                if ($isDraft || $status !== ScheduleFabrikasiRequest::STATUS_APPROVED) {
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

    private function validateDrawingFile(Validator $validator, UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_DRAWING_EXTENSIONS, true)) {
            $validator->errors()->add('drawing', 'Format file harus JPG, JPEG, PNG, WEBP, PDF, atau DWG.');

            return;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            $validator->errors()->add('drawing', 'File drawing/gambar kerja tidak dapat dibaca.');

            return;
        }

        $header = (string) file_get_contents($realPath, false, null, 0, 32);

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $imageInfo = @getimagesize($realPath);
            $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
            if ($imageInfo === false || ! in_array($imageInfo[2], $allowedImageTypes, true)) {
                $validator->errors()->add('drawing', 'Isi file gambar tidak valid atau rusak.');
            }

            return;
        }

        if ($extension === 'pdf') {
            if (! str_starts_with(ltrim($header), '%PDF-')) {
                $validator->errors()->add('drawing', 'Isi file PDF tidak valid.');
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
