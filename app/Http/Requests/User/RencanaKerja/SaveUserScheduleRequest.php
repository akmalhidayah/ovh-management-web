<?php

namespace App\Http\Requests\User\RencanaKerja;

use App\Models\ScheduleFabrikasiRequest;
use App\Models\SchedulePgoRequest;
use App\Models\ScheduleSubmissionPeriod;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveUserScheduleRequest extends FormRequest
{
    public const ALLOWED_PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const ALLOWED_DRAWING_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'dwg'];

    public const MAX_FILE_KB = 10240;

    public function authorize(): bool
    {
        return (bool) $this->user()?->hasUserRole(User::ROLE_RENCANA_KERJA);
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Akun Anda tidak memiliki hak akses pengajuan Rencana Kerja.');
    }

    public function moduleKey(): string
    {
        return strtolower(trim((string) $this->route('module', '')));
    }

    protected function prepareForValidation(): void
    {
        $module = $this->moduleKey();
        $isDraft = $this->toBool($this->input('is_draft', false));

        $merged = [
            'is_draft' => $isDraft,
            'year' => $this->input('year') !== null && $this->input('year') !== '' ? (int) $this->input('year') : null,
            'plant' => trim((string) $this->input('plant', '')),
            'unit' => trim((string) $this->input('unit', '')),
            'remove_drawing' => $this->toBool($this->input('remove_drawing', false)),
            'remove_location_photo' => $this->toBool($this->input('remove_location_photo', false)),
        ];

        $documents = $this->input('documents');
        if (is_array($documents)) {
            $merged['documents'] = implode(', ', array_filter(array_map(static fn ($v) => trim((string) $v), $documents)));
        }

        if ($module === ScheduleSubmissionPeriod::MODULE_CAPEX) {
            $rawItems = $this->input('items');
            if (is_string($rawItems) && trim($rawItems) !== '') {
                $decoded = json_decode($rawItems, true);
                $rawItems = is_array($decoded) ? $decoded : null;
            }

            if (! is_array($rawItems) || $rawItems === []) {
                $rawItems = [[
                    'material_no' => $this->input('material_no'),
                    'short_text' => $this->input('short_text'),
                    'qty' => $this->input('qty'),
                    'uom' => $this->input('uom'),
                    'price' => $this->input('price'),
                ]];
            }

            $normalizedItems = [];
            foreach ($rawItems as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $normalizedItems[] = [
                    'material_no' => isset($entry['material_no']) ? trim((string) $entry['material_no']) : null,
                    'short_text' => isset($entry['short_text']) ? trim((string) $entry['short_text']) : null,
                    'qty' => $entry['qty'] !== '' && $entry['qty'] !== null ? $entry['qty'] : null,
                    'uom' => isset($entry['uom']) ? trim((string) $entry['uom']) : null,
                    'price' => $entry['price'] !== '' && $entry['price'] !== null ? $entry['price'] : ($isDraft ? 0 : null),
                ];
            }
            $merged['items'] = $normalizedItems;
        }

        if ($module === ScheduleSubmissionPeriod::MODULE_FABRIKASI) {
            $rawMaterials = $this->input('materials');
            if (is_string($rawMaterials) && trim($rawMaterials) !== '') {
                $decoded = json_decode($rawMaterials, true);
                $rawMaterials = is_array($decoded) ? $decoded : [];
            }

            $materials = [];
            if (is_array($rawMaterials)) {
                foreach ($rawMaterials as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $desc = trim((string) ($row['description'] ?? ''));
                    $matNo = trim((string) ($row['material_no'] ?? ''));
                    $qtyVal = $row['qty'] ?? null;
                    $priceVal = $row['unit_price'] ?? null;
                    if ($desc === '' && $matNo === '' && ($qtyVal === null || $qtyVal === '') && ($priceVal === null || $priceVal === '')) {
                        continue;
                    }
                    $materials[] = [
                        'material_no' => $matNo !== '' ? $matNo : null,
                        'description' => $desc,
                        'qty' => $qtyVal !== '' && $qtyVal !== null ? $qtyVal : 0,
                        'uom' => isset($row['uom']) && trim((string) $row['uom']) !== '' ? trim((string) $row['uom']) : null,
                        'unit_price' => $priceVal !== '' && $priceVal !== null ? $priceVal : 0,
                    ];
                }
            }
            $merged['materials'] = $materials;
            $merged['work_type'] = trim((string) $this->input('work_type', 'Fabrikasi')) ?: 'Fabrikasi';
        }

        if ($module === ScheduleSubmissionPeriod::MODULE_PGO) {
            $merged['executor'] = trim((string) $this->input('executor', SchedulePgoRequest::EXECUTOR_PGO)) ?: SchedulePgoRequest::EXECUTOR_PGO;
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $module = $this->moduleKey();
        $isDraft = (bool) $this->input('is_draft', false);

        $base = [
            'is_draft' => ['boolean'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:160'],
            'plant_section' => ['nullable', 'string', 'max:60'],
            'functional_location' => ['nullable', 'string', 'max:160'],
            'equipment_id' => ['nullable', 'string', 'max:100'],
            'notification' => ['nullable', 'string', 'max:80'],
            'remove_drawing' => ['nullable', 'boolean'],
            'remove_location_photo' => ['nullable', 'boolean'],
        ];

        return match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => array_merge($base, [
                'program' => ['nullable', 'string', 'max:255'],
                'equipment_description' => ['nullable', 'string', 'max:255'],
                'qty_bom' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'uom_bom' => ['nullable', 'string', 'max:40'],
                'lifetime' => ['nullable', 'integer', 'min:0', 'max:12000'],
                'usage_plan' => ['nullable', 'string', 'max:120'],
                'mat_group' => ['nullable', 'string', 'max:80'],
                'mat_group_description' => ['nullable', 'string', 'max:255'],
                'mrp_type' => ['nullable', 'string', 'max:40'],
                'equipment_type' => ['nullable', 'string', 'max:80'],
                'material_no' => ['nullable', 'string', 'max:100'],
                'short_text' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'long_text' => ['nullable', 'string', 'max:5000'],
                'qty' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999'] : ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'uom' => $isDraft ? ['nullable', 'string', 'max:40'] : ['required', 'string', 'max:40'],
                'brand_policy' => ['nullable', 'string', 'max:120'],
                'brand_reference' => ['nullable', 'string', 'max:255'],
                'delivery' => ['nullable', 'integer', 'min:0', 'max:1200'],
                'warranty' => ['nullable', 'integer', 'min:0', 'max:1200'],
                'warranty_type' => ['nullable', 'string', 'max:80'],
                'coo' => ['nullable', 'string', 'max:160'],
                'documents' => ['nullable', 'string', 'max:2000'],
                'po_ref' => ['nullable', 'string', 'max:100'],
                'po_date' => ['nullable', 'date_format:Y-m-d'],
                'price' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999999'] : ['required', 'numeric', 'min:0', 'max:999999999999999'],
                'link' => ['nullable', 'url', 'max:2000'],
                'drawing' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
            ]),

            ScheduleSubmissionPeriod::MODULE_JASA => array_merge($base, [
                'area' => ['nullable', 'string', 'max:100'],
                'equipment_name' => ['nullable', 'string', 'max:255'],
                'description' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'duration' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999'] : ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'uom_duration' => $isDraft ? ['nullable', 'string', 'max:40'] : ['required', 'string', 'max:40'],
                'qty' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999'] : ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'uom_qty' => $isDraft ? ['nullable', 'string', 'max:40'] : ['required', 'string', 'max:40'],
                'price' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999999'] : ['required', 'numeric', 'min:0', 'max:999999999999999'],
                'detail' => ['nullable', 'string', 'max:5000'],
            ]),

            ScheduleSubmissionPeriod::MODULE_CAPEX => array_merge($base, [
                'project' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'qty_bom' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'uom_bom' => ['nullable', 'string', 'max:40'],
                'mrp_type' => ['nullable', 'string', 'max:40'],
                'lifetime' => ['nullable', 'integer', 'min:0', 'max:12000'],
                'usage_plan' => ['nullable', 'string', 'max:120'],
                'long_text' => ['nullable', 'string', 'max:5000'],
                'mat_group' => ['nullable', 'string', 'max:80'],
                'delivery' => ['nullable', 'integer', 'min:0', 'max:1200'],
                'warranty' => ['nullable', 'integer', 'min:0', 'max:1200'],
                'warranty_type' => ['nullable', 'string', 'max:80'],
                'coo' => ['nullable', 'string', 'max:160'],
                'po_ref' => ['nullable', 'string', 'max:100'],
                'po_date' => ['nullable', 'date_format:Y-m-d'],
                'link' => ['nullable', 'url', 'max:2000'],
                'drawing' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
                'items' => ['required', 'array', 'min:1', 'max:30'],
                'items.*.material_no' => ['nullable', 'string', 'max:100'],
                'items.*.short_text' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'items.*.qty' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999'] : ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'items.*.uom' => $isDraft ? ['nullable', 'string', 'max:40'] : ['required', 'string', 'max:40'],
                'items.*.price' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999999'] : ['required', 'numeric', 'min:0', 'max:999999999999999'],
            ]),

            ScheduleSubmissionPeriod::MODULE_FABRIKASI => array_merge($base, [
                'work_type' => ['required', 'string', Rule::in(ScheduleFabrikasiRequest::WORK_TYPES)],
                'executor' => ['nullable', 'string', Rule::in(ScheduleFabrikasiRequest::EXECUTORS)],
                'pic_user' => ['nullable', 'string', 'max:160'],
                'pic_phone' => ['nullable', 'string', 'max:40'],
                'program' => ['nullable', 'string', 'max:255'],
                'material_no' => ['nullable', 'string', 'max:100'],
                'short_text' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'long_text' => ['nullable', 'string', 'max:5000'],
                'scope_of_work' => $isDraft ? ['nullable', 'string', 'max:10000'] : ['required', 'string', 'max:10000'],
                'qty_bom' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'uom_bom' => ['nullable', 'string', 'max:40'],
                'mrp_type' => ['nullable', 'string', 'max:40'],
                'mat_group' => ['nullable', 'string', 'max:80'],
                'lifetime' => ['nullable', 'integer', 'min:0', 'max:12000'],
                'usage_plan' => ['nullable', 'string', 'max:120'],
                'po_ref' => ['nullable', 'string', 'max:100'],
                'po_date' => ['nullable', 'date_format:Y-m-d'],
                'qty' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999'] : ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'uom' => $isDraft ? ['nullable', 'string', 'max:40'] : ['required', 'string', 'max:40'],
                'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
                'drawing' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
                'materials' => ['nullable', 'array', 'max:50'],
                'materials.*.material_no' => ['nullable', 'string', 'max:100'],
                'materials.*.description' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required_with:materials.*', 'string', 'max:255'],
                'materials.*.qty' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'materials.*.uom' => ['nullable', 'string', 'max:40'],
                'materials.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            ]),

            ScheduleSubmissionPeriod::MODULE_PGO => array_merge($base, [
                'executor' => ['required', 'string', Rule::in(SchedulePgoRequest::EXECUTORS)],
                'program' => ['nullable', 'string', 'max:255'],
                'material_no' => ['nullable', 'string', 'max:100'],
                'short_text' => $isDraft ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'long_text' => ['nullable', 'string', 'max:5000'],
                'scope_of_work' => $isDraft ? ['nullable', 'string', 'max:10000'] : ['required', 'string', 'max:10000'],
                'mrp_type' => ['nullable', 'string', 'max:40'],
                'po_ref' => ['nullable', 'string', 'max:100'],
                'po_date' => ['nullable', 'date_format:Y-m-d'],
                'usage_plan' => ['nullable', 'string', 'max:120'],
                'days' => ['nullable', 'numeric', 'min:0', 'max:9999'],
                'qty' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999'] : ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'uom' => $isDraft ? ['nullable', 'string', 'max:40'] : ['required', 'string', 'max:40'],
                'price' => $isDraft ? ['nullable', 'numeric', 'min:0', 'max:999999999999999'] : ['required', 'numeric', 'min:0', 'max:999999999999999'],
                'location_photo' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
                'drawing' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB],
            ]),

            default => $base,
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plant.required' => 'Plant wajib dipilih.',
            'unit.required' => 'Unit Kerja wajib dipilih atau diisi.',
            'short_text.required' => 'Deskripsi singkat material/pekerjaan wajib diisi saat mengirim ajuan.',
            'description.required' => 'Program Kerja jasa wajib diisi saat mengirim ajuan.',
            'project.required' => 'Judul Project Capex wajib diisi saat mengirim ajuan.',
            'scope_of_work.required' => 'Scope Pekerjaan wajib diisi saat mengirim ajuan.',
            'qty.required' => 'Quantity wajib diisi.',
            'qty.gt' => 'Quantity harus lebih dari 0.',
            'uom.required' => 'Satuan (UoM) wajib diisi.',
            'duration.required' => 'Durasi pekerjaan wajib diisi.',
            'duration.gt' => 'Durasi pekerjaan harus lebih dari 0.',
            'uom_duration.required' => 'Satuan durasi wajib diisi.',
            'uom_qty.required' => 'Satuan quantity wajib diisi.',
            'price.required' => 'Harga satuan perkiraan wajib diisi.',
            'drawing.max' => 'Ukuran file drawing maksimal 10 MB.',
            'location_photo.max' => 'Ukuran foto lokasi pekerjaan maksimal 10 MB.',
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
                        $validator->errors()->add('link', 'Tautan hanya boleh menggunakan protokol http atau https.');
                    }
                }

                $photo = $this->file('location_photo');
                if ($photo instanceof UploadedFile && ! $validator->errors()->has('location_photo')) {
                    $this->validateImageFile($validator, $photo, 'location_photo', 'Foto lokasi pekerjaan');
                }

                $drawing = $this->file('drawing');
                if ($drawing instanceof UploadedFile && ! $validator->errors()->has('drawing')) {
                    $this->validateDrawingFile($validator, $drawing);
                }
            },
        ];
    }

    private function validateImageFile(Validator $validator, UploadedFile $file, string $field, string $label): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_PHOTO_EXTENSIONS, true)) {
            $validator->errors()->add($field, "{$label} harus berformat JPG, JPEG, PNG, atau WEBP.");

            return;
        }

        $realPath = $file->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;
        if ($imageInfo === false || ! in_array($imageInfo[2] ?? null, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $validator->errors()->add($field, "Isi berkas {$label} tidak valid atau rusak.");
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
            $validator->errors()->add('drawing', 'Berkas drawing tidak dapat dibaca.');

            return;
        }

        $header = (string) file_get_contents($realPath, false, null, 0, 32);

        if (in_array($extension, self::ALLOWED_PHOTO_EXTENSIONS, true)) {
            $imageInfo = @getimagesize($realPath);
            if ($imageInfo === false || ! in_array($imageInfo[2] ?? null, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $validator->errors()->add('drawing', 'Isi file gambar drawing tidak valid atau rusak.');
            }

            return;
        }

        if ($extension === 'pdf' && ! str_starts_with(ltrim($header), '%PDF-')) {
            $validator->errors()->add('drawing', 'Isi file PDF drawing tidak valid.');

            return;
        }

        if ($extension === 'dwg' && preg_match('/^\s*(<\?php|<!doctype|<html|<script|<svg)/i', $header) === 1) {
            $validator->errors()->add('drawing', 'Isi file DWG tidak valid.');
        }
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}
