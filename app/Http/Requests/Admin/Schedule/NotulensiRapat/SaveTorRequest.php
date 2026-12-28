<?php

namespace App\Http\Requests\Admin\Schedule\NotulensiRapat;

class SaveTorRequest extends ScheduleNotulensiWriteRequest
{
    protected function prepareForValidation(): void
    {
        $torDate = trim((string) ($this->input('tor_date') ?: $this->input('date', '')));
        $year = $this->input('year');
        if (($year === null || $year === '') && preg_match('/^(\d{4})-\d{2}-\d{2}$/', $torDate, $matches) === 1) {
            $year = (int) $matches[1];
        }

        $rundown = $this->parseRundown($this->input('rundown', $this->input('rundown_json')));

        $this->merge([
            'year' => $year,
            'plant' => trim((string) $this->input('plant', '')),
            'doc_number' => trim((string) $this->input('doc_number', '')) ?: null,
            'title' => trim((string) $this->input('title', '')),
            'tor_date' => $torDate !== '' ? $torDate : null,
            'background' => $this->trimOrNull($this->input('background')),
            'objectives' => $this->trimOrNull($this->input('objectives')),
            'schedule_venue' => $this->trimOrNull($this->input('schedule_venue')),
            'participants' => $this->trimOrNull($this->input('participants')),
            'discussion_agenda' => $this->trimOrNull($this->input('discussion_agenda')),
            'rundown' => $rundown,
            'expected_output' => $this->trimOrNull($this->input('expected_output')),
            'supporting_docs' => $this->trimOrNull($this->input('supporting_docs')),
            'closing' => $this->trimOrNull($this->input('closing')),
            'sign_city' => trim((string) $this->input('sign_city', '')) ?: 'Pangkep',
            'sign_date' => trim((string) $this->input('sign_date', '')) ?: null,
            'prepared_by_name' => $this->trimOrNull($this->input('prepared_by_name')),
            'prepared_by_title' => $this->trimOrNull($this->input('prepared_by_title')),
            'approved_by_name' => $this->trimOrNull($this->input('approved_by_name')),
            'approved_by_title' => $this->trimOrNull($this->input('approved_by_title')),
            'is_draft' => $this->toBool($this->input('is_draft', false)),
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
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['required', 'string', 'max:100'],
            'doc_number' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'tor_date' => ['required', 'date_format:Y-m-d'],
            'background' => [$requiredIfFinal, 'string', 'max:20000'],
            'objectives' => [$requiredIfFinal, 'string', 'max:20000'],
            'schedule_venue' => [$requiredIfFinal, 'string', 'max:5000'],
            'participants' => ['nullable', 'string', 'max:10000'],
            'discussion_agenda' => ['nullable', 'string', 'max:20000'],
            'rundown' => ['nullable', 'array', 'max:100'],
            'rundown.*.waktu' => ['nullable', 'string', 'max:100'],
            'rundown.*.kegiatan' => ['nullable', 'string', 'max:500'],
            'rundown.*.pic' => ['nullable', 'string', 'max:200'],
            'expected_output' => ['nullable', 'string', 'max:20000'],
            'supporting_docs' => ['nullable', 'string', 'max:10000'],
            'closing' => ['nullable', 'string', 'max:10000'],
            'sign_city' => ['nullable', 'string', 'max:100'],
            'sign_date' => ['nullable', 'date_format:Y-m-d'],
            'prepared_by_name' => ['nullable', 'string', 'max:160'],
            'prepared_by_title' => ['nullable', 'string', 'max:160'],
            'approved_by_name' => ['nullable', 'string', 'max:160'],
            'approved_by_title' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plant.required' => 'Plant wajib dipilih.',
            'title.required' => 'Judul Term of Reference (TOR) wajib diisi.',
            'tor_date.required' => 'Tanggal TOR wajib diisi.',
            'background.required' => 'Latar Belakang wajib diisi saat menyimpan final.',
            'objectives.required' => 'Maksud & Tujuan wajib diisi saat menyimpan final.',
            'schedule_venue.required' => 'Waktu & Tempat wajib diisi saat menyimpan final.',
        ];
    }

    /**
     * @return array<int, array{waktu: string, kegiatan: string, pic: string}>
     */
    private function parseRundown(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $entry = [
                'waktu' => trim((string) ($row['waktu'] ?? '')),
                'kegiatan' => trim((string) ($row['kegiatan'] ?? '')),
                'pic' => trim((string) ($row['pic'] ?? '')),
            ];
            if ($entry['waktu'] === '' && $entry['kegiatan'] === '' && $entry['pic'] === '') {
                continue;
            }
            $normalized[] = $entry;
        }

        return $normalized;
    }

    private function trimOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}
