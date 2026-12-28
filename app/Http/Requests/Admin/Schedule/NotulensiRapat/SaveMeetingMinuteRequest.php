<?php

namespace App\Http\Requests\Admin\Schedule\NotulensiRapat;

use App\Models\ScheduleMeetingMinute;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveMeetingMinuteRequest extends ScheduleNotulensiWriteRequest
{
    private const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_WEBP,
    ];

    protected function prepareForValidation(): void
    {
        $category = strtolower(trim((string) $this->input('category', ScheduleMeetingMinute::CATEGORY_PERSIAPAN)));
        $meetingDate = trim((string) ($this->input('meeting_date') ?: $this->input('date', '')));

        $year = $this->input('year');
        if (($year === null || $year === '') && preg_match('/^(\d{4})-\d{2}-\d{2}$/', $meetingDate, $matches) === 1) {
            $year = (int) $matches[1];
        }

        $agenda = $this->parseStringList($this->input('agenda', $this->input('agenda_json')));
        $hse = $this->parseStringList($this->input('hse', $this->input('hse_json')));
        $items = $this->parseItems($this->input('items'));

        $this->merge([
            'category' => $category !== '' ? $category : ScheduleMeetingMinute::CATEGORY_PERSIAPAN,
            'year' => $year,
            'plant' => trim((string) $this->input('plant', '')),
            'meeting_date' => $meetingDate !== '' ? $meetingDate : null,
            'time_start' => trim((string) $this->input('time_start', '')) ?: null,
            'time_label' => trim((string) $this->input('time_label', '')),
            'title' => trim((string) $this->input('title', '')),
            'description' => trim((string) $this->input('description', '')),
            'location' => trim((string) $this->input('location', '')),
            'agenda' => $agenda,
            'leader' => trim((string) $this->input('leader', '')),
            'secretary' => trim((string) $this->input('secretary', '')),
            'hse' => $hse,
            'footer_note' => $this->input('footer_note') !== null ? trim((string) $this->input('footer_note')) : null,
            'sign_city' => trim((string) $this->input('sign_city', '')) ?: 'Pangkep',
            'sign_date' => trim((string) $this->input('sign_date', '')) ?: null,
            'items' => $items,
            'is_draft' => $this->toBool($this->input('is_draft', false)),
            'remove_foto1' => $this->toBool($this->input('remove_foto1', false)),
            'remove_foto2' => $this->toBool($this->input('remove_foto2', false)),
            'remove_daftar_hadir' => $this->toBool($this->input('remove_daftar_hadir', false)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isDraft = (bool) $this->input('is_draft', false);
        $requiredIfFinal = $isDraft ? 'nullable' : 'required';

        return [
            'is_draft' => ['boolean'],
            'category' => ['required', 'string', Rule::in(ScheduleMeetingMinute::CATEGORIES)],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'meeting_date' => [$requiredIfFinal, 'date_format:Y-m-d'],
            'time_start' => ['nullable', 'string', 'max:10'],
            'time_label' => [$requiredIfFinal, 'string', 'max:80'],
            'title' => [$requiredIfFinal, 'string', 'max:255'],
            'description' => [$requiredIfFinal, 'string', 'max:255'],
            'location' => [$requiredIfFinal, 'string', 'max:255'],
            'agenda' => $isDraft ? ['nullable', 'array', 'max:30'] : ['required', 'array', 'min:1', 'max:30'],
            'agenda.*' => ['required', 'string', 'max:255'],
            'leader' => [$requiredIfFinal, 'string', 'max:160'],
            'secretary' => [$requiredIfFinal, 'string', 'max:160'],
            'hse' => ['nullable', 'array', 'max:20'],
            'hse.*' => ['string', 'max:500'],
            'footer_note' => ['nullable', 'string', 'max:5000'],
            'sign_city' => ['nullable', 'string', 'max:100'],
            'sign_date' => ['nullable', 'date_format:Y-m-d'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.deskripsi' => ['nullable', 'string', 'max:3000'],
            'items.*.masalah' => ['nullable', 'string', 'max:5000'],
            'items.*.tindak_lanjut' => ['nullable', 'string', 'max:5000'],
            'items.*.note' => ['nullable', 'string', 'max:5000'],
            'items.*.pic' => ['nullable', 'string', 'max:1000'],
            'foto1' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'foto2' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'daftar_hadir' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'remove_foto1' => ['nullable', 'boolean'],
            'remove_foto2' => ['nullable', 'boolean'],
            'remove_daftar_hadir' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.in' => 'Kategori notulen harus Persiapan atau Overhaul.',
            'plant.required' => 'Plant wajib dipilih.',
            'meeting_date.required' => 'Tanggal rapat wajib diisi saat menyimpan final.',
            'time_label.required' => 'Waktu pelaksanaan rapat wajib diisi saat menyimpan final.',
            'title.required' => 'Judul rapat wajib diisi saat menyimpan final.',
            'description.required' => 'Deskripsi rapat wajib diisi saat menyimpan final.',
            'location.required' => 'Tempat rapat wajib diisi saat menyimpan final.',
            'agenda.required' => 'Minimal 1 poin agenda rapat wajib diisi saat menyimpan final.',
            'agenda.min' => 'Minimal 1 poin agenda rapat wajib diisi saat menyimpan final.',
            'leader.required' => 'Pimpinan rapat wajib diisi saat menyimpan final.',
            'secretary.required' => 'Notulis wajib diisi saat menyimpan final.',
            'foto1.max' => 'Ukuran Foto 1 maksimal 5 MB.',
            'foto1.mimes' => 'Foto 1 harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto2.max' => 'Ukuran Foto 2 maksimal 5 MB.',
            'foto2.mimes' => 'Foto 2 harus berformat JPG, JPEG, PNG, atau WEBP.',
            'daftar_hadir.max' => 'Ukuran Foto Daftar Hadir maksimal 5 MB.',
            'daftar_hadir.mimes' => 'Foto Daftar Hadir harus berformat JPG, JPEG, PNG, atau WEBP.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (ScheduleMeetingMinute::ATTACHMENT_SLOTS as $slot) {
                $file = $this->file($slot);
                if (! $file instanceof UploadedFile || $validator->errors()->has($slot)) {
                    continue;
                }

                $realPath = $file->getRealPath();
                $imageInfo = $realPath ? @getimagesize($realPath) : false;

                if ($imageInfo === false || ! in_array($imageInfo[2] ?? null, self::ALLOWED_IMAGE_TYPES, true)) {
                    $label = match ($slot) {
                        'foto1' => 'Foto 1',
                        'foto2' => 'Foto 2',
                        default => 'Foto Daftar Hadir',
                    };
                    $validator->errors()->add($slot, "{$label} tidak valid atau bukan berkas gambar JPG/PNG/WEBP yang sah.");
                }
            }
        });
    }

    /**
     * @return array<int, string>
     */
    private function parseStringList(mixed $raw): array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }

            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $raw = preg_split('/\r?\n/', $trimmed) ?: [];
                }
            } else {
                $raw = preg_split('/\r?\n/', $trimmed) ?: [];
            }
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $line): string => trim((string) $line), $raw),
            static fn (string $line): bool => $line !== ''
        ));
    }

    /**
     * @return array<int, array{deskripsi: string, masalah: string, tindak_lanjut: string, note: string, pic: string}>
     */
    private function parseItems(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $row = [
                'deskripsi' => trim((string) ($entry['deskripsi'] ?? '')),
                'masalah' => trim((string) ($entry['masalah'] ?? '')),
                'tindak_lanjut' => trim((string) ($entry['tindak_lanjut'] ?? $entry['tindakLanjut'] ?? '')),
                'note' => trim((string) ($entry['note'] ?? '')),
                'pic' => trim((string) ($entry['pic'] ?? '')),
            ];
            if ($row['deskripsi'] === '' && $row['masalah'] === '' && $row['tindak_lanjut'] === '' && $row['note'] === '' && $row['pic'] === '') {
                continue;
            }
            $normalized[] = $row;
        }

        return $normalized;
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}
