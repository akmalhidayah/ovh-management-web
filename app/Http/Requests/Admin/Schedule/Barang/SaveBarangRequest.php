<?php

namespace App\Http\Requests\Admin\Schedule\Barang;

use App\Models\ScheduleBarangRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveBarangRequest extends ScheduleBarangWriteRequest
{
    public const ALLOWED_DRAWING_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'dwg'];

    public const MAX_DRAWING_KB = 10240;

    protected function prepareForValidation(): void
    {
        $isDraft = filter_var($this->input('is_draft', $this->input('draft', false)), FILTER_VALIDATE_BOOLEAN);

        $orderNo = $this->input('order_no');
        if ($orderNo === null && $this->has('order')) {
            $orderNo = $this->input('order');
        }

        $documents = $this->input('documents');
        if (is_array($documents)) {
            $documents = implode(', ', array_values(array_filter(
                array_map(static fn ($item) => trim((string) $item), $documents),
                static fn (string $item) => $item !== ''
            )));
        } elseif (is_string($documents)) {
            $documents = implode(', ', array_values(array_filter(
                array_map('trim', explode(',', $documents)),
                static fn (string $item) => $item !== ''
            )));
        }

        $nullableNumeric = ['qty_bom', 'lifetime', 'qty', 'delivery', 'warranty', 'price', 'qty_approved', 'price_approved'];
        $cleaned = [
            'is_draft' => $isDraft,
            'order_no' => is_string($orderNo) ? trim($orderNo) : $orderNo,
            'documents' => $documents !== '' ? $documents : null,
            'unit' => is_string($this->input('unit')) ? trim($this->input('unit')) : $this->input('unit'),
            'plant' => is_string($this->input('plant')) ? trim($this->input('plant')) : $this->input('plant'),
            'short_text' => is_string($this->input('short_text')) ? trim($this->input('short_text')) : $this->input('short_text'),
            'po_date' => $this->input('po_date') === '' ? null : $this->input('po_date'),
            'link' => $this->input('link') === '' ? null : trim((string) $this->input('link')),
            'stage' => $this->input('stage') === '' ? null : $this->input('stage'),
            'status' => $isDraft
                ? ScheduleBarangRequest::STATUS_PENDING
                : ($this->input('status') ?: ScheduleBarangRequest::STATUS_PENDING),
        ];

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
        $status = (string) $this->input('status', ScheduleBarangRequest::STATUS_PENDING);
        $isApprovedFinal = ! $isDraft && $status === ScheduleBarangRequest::STATUS_APPROVED;

        return [
            'is_draft' => ['required', 'boolean'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'plant_section' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:160'],
            'program' => ['nullable', 'string', 'max:255'],

            // Grup 1: BOM
            'equipment_id' => ['nullable', 'string', 'max:100'],
            'functional_location' => ['nullable', 'string', 'max:160'],
            'equipment_description' => ['nullable', 'string', 'max:255'],
            'qty_bom' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'uom_bom' => ['nullable', 'string', 'max:40'],
            'lifetime' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'usage_plan' => ['nullable', 'string', 'max:120'],
            'mat_group' => ['nullable', 'string', 'max:80'],
            'mat_group_description' => ['nullable', 'string', 'max:255'],
            'mrp_type' => ['nullable', 'string', 'max:40'],
            'equipment_type' => ['nullable', 'string', 'max:40'],

            // Grup 2: Spesifikasi
            'notification' => ['nullable', 'string', 'max:80'],
            'order_no' => ['nullable', 'string', 'max:80'],
            'reservation' => ['nullable', 'string', 'max:80'],
            'material_no' => ['nullable', 'string', 'max:100'],
            'short_text' => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'long_text' => ['nullable', 'string', 'max:10000'],
            'qty' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999']
                : ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'uom' => ['nullable', 'string', 'max:40'],
            'brand_policy' => ['nullable', 'string', 'max:80'],
            'brand_reference' => ['nullable', 'string', 'max:120'],
            'delivery' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'warranty' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'warranty_type' => ['nullable', 'string', 'max:80'],
            'coo' => ['nullable', 'string', 'max:160'],
            'documents' => ['nullable', 'string', 'max:2000'],
            'drawing' => ['nullable', 'file', 'max:'.self::MAX_DRAWING_KB],
            'remove_drawing' => ['nullable', 'boolean'],

            // Grup 3: Sumber Harga / HPP
            'po_ref' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date_format:Y-m-d'],
            'price' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999999']
                : ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'link' => ['nullable', 'url', 'max:2000'],

            // Grup 5: Evaluasi
            'bom_status' => ['nullable', 'string', Rule::in([ScheduleBarangRequest::BOM_OK, ScheduleBarangRequest::BOM_NO])],
            'material_category' => ['nullable', 'string', 'max:120'],
            'qty_approved' => $isApprovedFinal
                ? ['required', 'numeric', 'gt:0', 'lte:qty', 'max:999999999999']
                : ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'price_approved' => $isApprovedFinal
                ? ['required', 'numeric', 'min:0', 'max:999999999999999']
                : ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'status' => ['required', 'string', Rule::in(ScheduleBarangRequest::STATUSES)],
            'stage' => ['nullable', 'string', Rule::in(ScheduleBarangRequest::STAGES)],
            'category' => ['nullable', 'string', 'max:80'],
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
            'unit.required' => 'Unit kerja wajib dipilih.',
            'short_text.required' => 'Deskripsi singkat material wajib diisi untuk simpan final.',
            'qty.required' => 'Jumlah kebutuhan wajib diisi.',
            'qty.gt' => 'Jumlah kebutuhan harus lebih dari 0.',
            'price.required' => 'Harga satuan wajib diisi.',
            'price.min' => 'Harga satuan tidak boleh negatif.',
            'qty_approved.required' => 'Jumlah disetujui wajib diisi saat status Disetujui (Lanjut).',
            'qty_approved.gt' => 'Jumlah disetujui harus lebih dari 0.',
            'qty_approved.lte' => 'Jumlah disetujui tidak boleh melebihi jumlah kebutuhan.',
            'price_approved.required' => 'Harga satuan disetujui wajib diisi saat status Disetujui (Lanjut).',
            'price_approved.min' => 'Harga satuan disetujui tidak boleh negatif.',
            'drawing.max' => 'Ukuran file gambar/drawing maksimal 10 MB.',
            'link.url' => 'Tautan pembelian harus berupa URL yang valid (http/https).',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $link = $this->input('link');
                if (is_string($link) && $link !== '') {
                    $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
                    if (! in_array($scheme, ['http', 'https'], true)) {
                        $validator->errors()->add('link', 'Tautan pembelian hanya boleh menggunakan protokol http atau https.');
                    }
                }

                $drawing = $this->file('drawing');
                if ($drawing instanceof UploadedFile) {
                    $this->validateDrawingFile($validator, $drawing);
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
            $validator->errors()->add('drawing', 'File gambar/drawing tidak dapat dibaca.');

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
            // Tolak skrip teks/HTML/PHP yang menyamar sebagai .dwg.
            if (preg_match('/^\s*(<\?php|<!doctype|<html|<script|<svg)/i', $header) === 1) {
                $validator->errors()->add('drawing', 'Isi file DWG tidak valid.');
            }
        }
    }
}
