<?php

namespace App\Http\Requests\Admin\Schedule\Capex;

use App\Models\ScheduleCapexRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCapexRequest extends ScheduleCapexWriteRequest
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

        $rawItems = $this->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($rawItems) || $rawItems === []) {
            $rawItems = [[
                'material_no' => $this->input('material_no'),
                'short_text' => $this->input('short_text'),
                'qty' => $this->input('qty'),
                'uom' => $this->input('uom'),
                'price' => $this->input('price'),
                'qty_approved' => $this->input('qty_approved'),
                'price_approved' => $this->input('price_approved'),
            ]];
        }

        $items = [];
        foreach (array_values($rawItems) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $items[] = [
                'material_no' => isset($item['material_no']) && is_string($item['material_no']) ? trim($item['material_no']) : $item['material_no'] ?? null,
                'short_text' => isset($item['short_text']) && is_string($item['short_text']) ? trim($item['short_text']) : $item['short_text'] ?? null,
                'qty' => ($item['qty'] ?? '') === '' ? null : $item['qty'],
                'uom' => isset($item['uom']) && is_string($item['uom']) ? trim($item['uom']) : $item['uom'] ?? null,
                'price' => ($item['price'] ?? '') === '' ? null : $item['price'],
                'qty_approved' => ($item['qty_approved'] ?? '') === '' ? null : $item['qty_approved'],
                'price_approved' => ($item['price_approved'] ?? '') === '' ? null : $item['price_approved'],
            ];
        }

        $nullableNumeric = ['qty_bom', 'lifetime', 'qty', 'delivery', 'warranty', 'price', 'qty_approved', 'price_approved'];
        $trimmedStrings = [
            'plant', 'plant_section', 'unit', 'project', 'functional_location', 'equipment_id',
            'uom_bom', 'mrp_type', 'usage_plan', 'notification', 'reservation', 'material_no',
            'short_text', 'long_text', 'uom', 'mat_group', 'warranty_type', 'coo', 'po_ref',
            'pic', 'rif', 'process', 'evaluation_note', 'submitted_by_name',
        ];

        $cleaned = [
            'is_draft' => $isDraft,
            'order_no' => is_string($orderNo) ? (trim($orderNo) === '' ? null : trim($orderNo)) : $orderNo,
            'po_date' => $this->input('po_date') === '' ? null : $this->input('po_date'),
            'link' => $this->input('link') === '' ? null : (is_string($this->input('link')) ? trim($this->input('link')) : $this->input('link')),
            'status' => $isDraft
                ? ScheduleCapexRequest::STATUS_PENDING
                : ($this->input('status') ?: ScheduleCapexRequest::STATUS_PENDING),
            'items' => $items,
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
        $status = (string) $this->input('status', ScheduleCapexRequest::STATUS_PENDING);
        $isApprovedFinal = ! $isDraft && $status === ScheduleCapexRequest::STATUS_APPROVED;

        return [
            'is_draft' => ['required', 'boolean'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'plant_section' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:160'],
            'project' => ['nullable', 'string', 'max:255'],

            // BOM & Master
            'functional_location' => ['nullable', 'string', 'max:160'],
            'equipment_id' => ['nullable', 'string', 'max:100'],
            'qty_bom' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'uom_bom' => ['nullable', 'string', 'max:40'],
            'mrp_type' => ['nullable', 'string', 'max:40'],
            'lifetime' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'usage_plan' => ['nullable', 'string', 'max:120'],

            // Spesifikasi Teknis & Order (mendukung single & multi-item)
            'notification' => ['nullable', 'string', 'max:80'],
            'order_no' => ['nullable', 'string', 'max:80'],
            'reservation' => ['nullable', 'string', 'max:80'],
            'long_text' => ['nullable', 'string', 'max:10000'],
            'mat_group' => ['nullable', 'string', 'max:80'],
            'delivery' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'warranty' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'warranty_type' => ['nullable', 'string', 'max:80'],
            'coo' => ['nullable', 'string', 'max:160'],
            'drawing' => ['nullable', 'file', 'max:'.self::MAX_DRAWING_KB],
            'remove_drawing' => ['nullable', 'boolean'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.material_no' => [$isDraft ? 'nullable' : 'required', 'string', 'max:100'],
            'items.*.short_text' => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'items.*.qty' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999']
                : ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'items.*.uom' => [$isDraft ? 'nullable' : 'required', 'string', 'max:40'],
            'items.*.price' => $isDraft
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999999']
                : ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'items.*.qty_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'items.*.price_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],

            // Harga / PO
            'po_ref' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date_format:Y-m-d'],
            'link' => ['nullable', 'url', 'max:2000'],

            // Evaluasi Tim OVH
            'pic' => ['nullable', 'string', 'max:120'],
            'bom_status' => ['nullable', 'string', Rule::in([ScheduleCapexRequest::BOM_OK, ScheduleCapexRequest::BOM_NO])],
            'rif' => ['nullable', 'string', 'max:40'],
            'qty_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'price_approved' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'status' => ['required', 'string', Rule::in(ScheduleCapexRequest::STATUSES)],
            'process' => $isApprovedFinal
                ? ['required', 'string', Rule::in(ScheduleCapexRequest::PROCUREMENT_PROCESSES)]
                : ['nullable', 'string', 'max:80'],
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
            'items.required' => 'Minimal satu baris item order permintaan wajib diisi.',
            'items.min' => 'Minimal satu baris item order permintaan wajib diisi.',
            'items.*.material_no.required' => 'No. Item Master wajib diisi pada seluruh baris order.',
            'items.*.short_text.required' => 'Spesifikasi / Short Text wajib diisi pada seluruh baris order.',
            'items.*.qty.required' => 'Quantity wajib diisi pada seluruh baris order.',
            'items.*.qty.gt' => 'Quantity harus lebih dari 0.',
            'items.*.uom.required' => 'UoM wajib diisi pada seluruh baris order.',
            'items.*.price.required' => 'Harga satuan wajib diisi pada seluruh baris order.',
            'items.*.price.min' => 'Harga satuan tidak boleh negatif.',
            'process.required' => 'Proses pengadaan wajib dipilih saat status Disetujui (Lanjut).',
            'process.in' => 'Proses pengadaan yang dipilih tidak valid.',
            'drawing.max' => 'Ukuran file drawing/foto maksimal 10 MB.',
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

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $isDraft = (bool) $this->input('is_draft', false);
                $status = (string) $this->input('status', ScheduleCapexRequest::STATUS_PENDING);
                if ($isDraft || $status !== ScheduleCapexRequest::STATUS_APPROVED) {
                    return;
                }

                $items = (array) $this->input('items', []);
                $isSingle = count($items) === 1;

                foreach ($items as $index => $item) {
                    $qty = (float) ($item['qty'] ?? 0);
                    $qtyApproved = $isSingle && $this->input('qty_approved') !== null
                        ? (float) $this->input('qty_approved')
                        : (isset($item['qty_approved']) && $item['qty_approved'] !== null ? (float) $item['qty_approved'] : $qty);

                    $errorKey = $isSingle ? 'qty_approved' : "items.{$index}.qty_approved";

                    if ($qtyApproved <= 0) {
                        $validator->errors()->add($errorKey, 'Qty disetujui harus lebih dari 0 saat status Disetujui.');
                    } elseif ($qtyApproved > $qty) {
                        $validator->errors()->add($errorKey, 'Qty disetujui tidak boleh melebihi quantity permintaan.');
                    }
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
            $validator->errors()->add('drawing', 'File drawing/foto tidak dapat dibaca.');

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
