<?php

namespace App\Services;

use App\Exceptions\OverhaulPlanningException;
use App\Models\MasterDataRecord;
use App\Models\OverhaulNote;
use App\Models\OverhaulPlanningActivity;
use App\Models\OverhaulScheduleItem;
use App\Models\OverhaulScheduleRevision;
use App\Models\OverhaulWorkProgram;
use App\Models\User;
use App\Support\OverhaulPlanningAccess;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logika bisnis Rencana Overhaul & Pengadaan (tab Overhaul, Barang, Jasa, Kalender).
 *
 * Aturan utama (dokumen pengembangan hal. 21–65 + keputusan diskusi):
 * - "Buat Jadwal" (mode plan) mengubah rencana revisi terbaru atau membuat revisi berikutnya.
 * - "Update Gantt Chart" (mode actual) hanya mengisi realisasi pada revisi terbaru;
 *   rencana dan identitas baris terkunci di sisi server.
 * - Revisi lama terkunci (hanya lihat).
 * - Perubahan bersamaan dicegah dengan lock_version + SELECT ... FOR UPDATE.
 */
class OverhaulPlanningService
{
    public const MODE_PLAN = 'plan';

    public const MODE_ACTUAL = 'actual';

    public const MAX_ROWS = 200;

    private const DEFAULT_PROGRAM_AREAS = ['Kiln', 'Coal Mill', 'Raw Mill', 'Crusher'];

    // ---------------------------------------------------------------------
    // Membaca data
    // ---------------------------------------------------------------------

    /**
     * Data lengkap halaman dalam bentuk yang dipakai public/assets/js/rencana-overhaul.js.
     */
    public function state(?User $user): array
    {
        $revisions = OverhaulScheduleRevision::query()
            ->with(['items', 'creator:id,name', 'updater:id,name'])
            ->orderBy('kind')
            ->orderBy('year')
            ->orderBy('revision_no')
            ->get();

        $schedules = [];
        $locks = [];
        $latest = [];
        $areas = [];
        $revisionInfo = [];

        foreach ($revisions as $revision) {
            $key = "{$revision->kind}:{$revision->year}:{$revision->revision_no}";
            $schedules[$key] = $revision->items->map(fn (OverhaulScheduleItem $item) => $this->presentItem($item))->values()->all();
            $locks[$key] = $revision->lock_version;
            $latestKey = "{$revision->kind}:{$revision->year}";
            $latest[$latestKey] = max($latest[$latestKey] ?? 0, $revision->revision_no);
            // Riwayat revisi (PPT: jumlah revisi, tanggal & informasi perubahan).
            $revisionInfo[$key] = [
                'createdAt' => $revision->created_at?->toIso8601String(),
                'createdBy' => $revision->creator?->name,
                'updatedAt' => $revision->updated_at?->toIso8601String(),
                'updatedBy' => $revision->updater?->name,
                'changes' => $revision->lock_version,
            ];

            if ($revision->kind === OverhaulScheduleRevision::KIND_OVERHAUL) {
                foreach ($revision->items as $item) {
                    $areaKey = Str::lower(($item->plant ?? '').'|'.($item->area ?? ''));
                    $areas[$areaKey] ??= [$item->plant ?? '', $item->area ?? ''];
                }
            }
        }

        $notes = array_fill_keys(OverhaulNote::CONTEXTS, []);
        OverhaulNote::query()
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->get()
            ->each(function (OverhaulNote $note) use (&$notes): void {
                $notes[$note->context][] = $this->presentNote($note);
            });

        $programs = OverhaulWorkProgram::query()
            ->with('confirmer:id,name')
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get()
            ->map(fn (OverhaulWorkProgram $program) => $this->presentProgram($program))
            ->values();

        $programAreas = collect(self::DEFAULT_PROGRAM_AREAS)
            ->merge($programs->pluck('area'))
            ->filter(fn ($area) => is_string($area) && $area !== '')
            ->unique(fn (string $area) => Str::lower($area))
            ->values()
            ->all();

        $updated = OverhaulPlanningActivity::query()->max('created_at')
            ?? $revisions->max('updated_at');

        return [
            'schedules' => (object) $schedules,
            'locks' => (object) $locks,
            'latest' => (object) $latest,
            'revisionInfo' => (object) $revisionInfo,
            'areas' => array_values($areas),
            'notes' => $notes,
            'programs' => $programs->all(),
            'programAreas' => $programAreas,
            'plantOptions' => $this->plantOptions($areas, $programs),
            'areaOptions' => $this->areaOptions($areas, $programAreas),
            'updated' => $updated ? Carbon::parse($updated)->toIso8601String() : null,
            'canManage' => OverhaulPlanningAccess::canManage($user),
        ];
    }

    /**
     * Saran pabrik: dari jadwal, program kerja, dan Master Data (tetap boleh ketik bebas).
     */
    private function plantOptions(array $areas, Collection $programs): array
    {
        return collect(array_column($areas, 0))
            ->merge($programs->pluck('plant'))
            ->merge(MasterDataRecord::query()->whereNotNull('plant')->where('plant', '<>', '')->distinct()->orderBy('plant')->limit(100)->pluck('plant'))
            ->filter(fn ($plant) => is_string($plant) && trim($plant) !== '')
            ->unique(fn (string $plant) => Str::lower(trim($plant)))
            ->values()
            ->all();
    }

    /**
     * Saran area: area program kerja, area jadwal overhaul, dan Master Data.
     */
    private function areaOptions(array $areas, array $programAreas): array
    {
        return collect($programAreas)
            ->merge(array_column($areas, 1))
            ->merge(MasterDataRecord::query()->whereNotNull('area')->where('area', '<>', '')->distinct()->orderBy('area')->limit(200)->pluck('area'))
            ->filter(fn ($area) => is_string($area) && trim($area) !== '')
            ->unique(fn (string $area) => Str::lower(trim($area)))
            ->values()
            ->all();
    }

    // ---------------------------------------------------------------------
    // Jadwal (Overhaul, Barang, Jasa, Kalender)
    // ---------------------------------------------------------------------

    /**
     * Menyimpan perubahan jadwal untuk satu atau beberapa tahun (tab Kalender) secara atomik.
     *
     * @param  list<array{year: int, revision: int, lock_version: ?int, rows: array}>  $changes
     * @return list<OverhaulScheduleRevision>
     *
     * @throws ValidationException 422 bila data tidak sesuai aturan bisnis
     * @throws OverhaulPlanningException 409 bila data basi atau revisi terkunci
     */
    public function saveSchedules(User $user, string $kind, string $mode, array $changes, array $audit = []): array
    {
        // Urutan tetap mencegah deadlock saat dua permintaan mengunci tahun yang sama.
        uasort($changes, fn (array $a, array $b) => (int) $a['year'] <=> (int) $b['year']);

        try {
            return DB::transaction(function () use ($user, $kind, $mode, $changes, $audit): array {
                $saved = [];
                $summary = [];

                foreach ($changes as $index => $change) {
                    $revision = $this->saveYear($user, $kind, $mode, $change, "changes.{$index}");
                    $saved[] = $revision;
                    $summary[] = [
                        'year' => $revision->year,
                        'revision' => $revision->revision_no,
                        'rows' => $revision->items()->count(),
                    ];
                }

                $this->log($user, "schedule.{$mode}", 'schedule', null, ['kind' => $kind, 'changes' => $summary], $audit);

                return $saved;
            });
        } catch (UniqueConstraintViolationException) {
            // Pengguna lain membuat revisi yang sama pada saat bersamaan.
            throw OverhaulPlanningException::staleData();
        }
    }

    private function saveYear(User $user, string $kind, string $mode, array $change, string $field): OverhaulScheduleRevision
    {
        $year = (int) $change['year'];
        $revisionNo = (int) $change['revision'];
        $lockVersion = isset($change['lock_version']) ? (int) $change['lock_version'] : null;
        $rawRows = array_values(array_filter($change['rows'] ?? [], 'is_array'));

        $existing = OverhaulScheduleRevision::query()
            ->where('kind', $kind)
            ->where('year', $year)
            ->orderByDesc('revision_no')
            ->lockForUpdate()
            ->get();
        $latest = $existing->first();
        $target = $existing->firstWhere('revision_no', $revisionNo);

        if ($target === null) {
            $next = $latest ? $latest->revision_no + 1 : 0;

            if ($mode !== self::MODE_PLAN) {
                throw ValidationException::withMessages([
                    "{$field}.revision" => "Jadwal tahun {$year} revisi {$revisionNo} belum dibuat. Buat terlebih dahulu melalui Buat Jadwal.",
                ]);
            }

            if ($revisionNo !== $next) {
                throw ValidationException::withMessages([
                    "{$field}.revision" => "Nomor revisi berikutnya untuk tahun {$year} adalah {$next}.",
                ]);
            }

            if ($lockVersion !== null) {
                throw OverhaulPlanningException::staleData();
            }

            $rows = $this->validatedRows($kind, $year, array_map(
                fn (array $raw) => $this->rowFromInput($kind, $raw, true),
                $rawRows
            ), $field);

            $revision = OverhaulScheduleRevision::create([
                'kind' => $kind,
                'year' => $year,
                'revision_no' => $revisionNo,
                'lock_version' => 0,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
            $this->replaceItems($revision, $rows);

            return $revision;
        }

        if ($latest !== null && $target->revision_no < $latest->revision_no) {
            throw OverhaulPlanningException::revisionLocked($revisionNo, $latest->revision_no);
        }

        if ($lockVersion === null || $lockVersion !== $target->lock_version) {
            throw OverhaulPlanningException::staleData();
        }

        $current = OverhaulScheduleItem::query()
            ->where('revision_id', $target->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->keyBy(fn (OverhaulScheduleItem $item) => (string) $item->id);

        $rows = $mode === self::MODE_PLAN
            ? $this->mergePlanRows($kind, $rawRows, $current, $field)
            : $this->mergeActualRows($kind, $rawRows, $current);

        $rows = $this->validatedRows($kind, $year, $rows, $field);
        $this->replaceItems($target, $rows);

        $target->forceFill([
            'lock_version' => $target->lock_version + 1,
            'updated_by' => $user->id,
        ])->save();

        return $target;
    }

    /**
     * Mode rencana: rencana & identitas dari input; realisasi baris lama tetap dari database.
     */
    private function mergePlanRows(string $kind, array $rawRows, Collection $current, string $field): array
    {
        $rows = [];
        $kept = [];

        foreach ($rawRows as $raw) {
            $id = (string) ($raw['id'] ?? '');
            $row = $this->rowFromInput($kind, $raw, false);
            $existing = $current->get($id);

            if ($existing instanceof OverhaulScheduleItem) {
                $row = array_merge($row, $this->actualColumns($existing));
                $kept[$id] = true;
            }

            $rows[] = $row;
        }

        foreach ($current as $id => $item) {
            if (! isset($kept[$id]) && $item->hasActual()) {
                throw ValidationException::withMessages([
                    "{$field}.rows" => sprintf(
                        '"%s" sudah memiliki realisasi. Hapus tanggal realisasinya melalui Update Gantt Chart sebelum menghapus rencananya.',
                        $this->rowLabel($kind, $this->itemColumns($item))
                    ),
                ]);
            }
        }

        return $rows;
    }

    /**
     * Mode realisasi: hanya kolom aktual yang berubah. Rencana dan identitas dikunci.
     * Tab Overhaul/Kalender boleh menambah baris pabrik/area baru (tanpa rencana).
     */
    private function mergeActualRows(string $kind, array $rawRows, Collection $current): array
    {
        $overhaul = $kind === OverhaulScheduleRevision::KIND_OVERHAUL;
        $actualById = [];
        $newRows = [];

        foreach ($rawRows as $raw) {
            $id = (string) ($raw['id'] ?? '');
            $input = $this->rowFromInput($kind, $raw, true);

            if ($current->has($id)) {
                $actualById[$id] = array_intersect_key($input, array_flip(['actual_start', 'actual_end', 'actual_days']));
            } elseif ($overhaul) {
                $newRows[] = array_merge($input, ['plan_start' => null, 'plan_end' => null, 'plan_days' => null]);
            }
            // Baris tak dikenal pada tab Barang/Jasa diabaikan: kegiatan hanya ditambah lewat Buat Jadwal.
        }

        $rows = [];
        foreach ($current as $id => $item) {
            $row = $this->itemColumns($item);

            if (array_key_exists($id, $actualById)) {
                $row = array_merge($row, $actualById[$id]);
            } elseif ($overhaul && ! $item->hasPlan()) {
                // Baris overhaul tanpa rencana yang dihapus dari daftar realisasi.
                continue;
            }

            $rows[] = $row;
        }

        return array_merge($rows, $newRows);
    }

    /**
     * Validasi aturan bisnis per baris dan antar baris. Baris kosong dibuang.
     */
    private function validatedRows(string $kind, int $year, array $rows, string $field): array
    {
        $overhaul = $kind === OverhaulScheduleRevision::KIND_OVERHAUL;
        $errors = [];
        $seen = [];
        $result = [];

        foreach (array_values($rows) as $index => $row) {
            $number = $index + 1;
            $label = $this->rowLabel($kind, $row);

            if ($overhaul && $row['plan_start'] === null && $row['plan_days'] === null
                && $row['actual_start'] === null && $row['actual_days'] === null) {
                continue;
            }

            if ($overhaul) {
                if ($row['plant'] === null || $row['area'] === null) {
                    $errors[] = "Baris {$number}: isi nama pabrik dan area.";

                    continue;
                }

                $key = Str::lower($row['plant']).'|'.Str::lower($row['area']);
                if (isset($seen[$key])) {
                    $errors[] = "Baris {$number}: pabrik dan area \"{$label}\" sudah ada pada jadwal tahun {$year}.";
                }
                $seen[$key] = true;

                if ($row['plan_start'] !== null && $row['plan_end'] === null) {
                    $errors[] = "Baris {$number} ({$label}): isi jumlah hari rencana minimal 1 hari.";
                } elseif ($row['plan_start'] === null && $row['plan_days'] !== null && $row['plan_days'] < 1) {
                    $errors[] = "Baris {$number} ({$label}): jumlah hari rencana minimal 1 hari.";
                }
            } else {
                if ($row['name'] === null) {
                    $errors[] = "Baris {$number}: isi deskripsi kegiatan.";

                    continue;
                }

                if ($row['plan_start'] === null || $row['plan_end'] === null) {
                    $errors[] = "Baris {$number} ({$label}): isi tanggal mulai dan selesai rencana.";
                }
            }

            foreach (['plan' => 'rencana', 'actual' => 'aktual'] as $prefix => $name) {
                $start = $row["{$prefix}_start"];
                $end = $row["{$prefix}_end"];

                if ($start === null && $end !== null) {
                    $errors[] = "Baris {$number} ({$label}): tanggal mulai {$name} wajib diisi bila tanggal selesai diisi.";
                } elseif ($start !== null && $end !== null && $end < $start) {
                    $errors[] = "Baris {$number} ({$label}): tanggal selesai {$name} tidak boleh sebelum tanggal mulai.";
                }

                if ($overhaul && $start !== null && (int) substr($start, 0, 4) !== $year) {
                    $errors[] = "Baris {$number} ({$label}): tanggal mulai {$name} harus berada pada tahun {$year}.";
                }
            }

            $result[] = $row;
        }

        if (count($result) > self::MAX_ROWS) {
            $errors[] = 'Jumlah baris melebihi batas '.self::MAX_ROWS.' per jadwal.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(["{$field}.rows" => array_slice(array_values(array_unique($errors)), 0, 10)]);
        }

        return $result;
    }

    private function replaceItems(OverhaulScheduleRevision $revision, array $rows): void
    {
        OverhaulScheduleItem::query()->where('revision_id', $revision->id)->delete();

        if ($rows === []) {
            return;
        }

        $now = now();
        $records = [];
        foreach (array_values($rows) as $position => $row) {
            $records[] = array_merge($row, [
                'revision_id' => $revision->id,
                'position' => $position,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (array_chunk($records, 100) as $chunk) {
            OverhaulScheduleItem::query()->insert($chunk);
        }
    }

    /**
     * Mengubah satu baris input menjadi kolom database (sudah dibersihkan).
     */
    private function rowFromInput(string $kind, array $raw, bool $withActual): array
    {
        $overhaul = $kind === OverhaulScheduleRevision::KIND_OVERHAUL;
        $plan = $this->period($raw['plan'] ?? null, true);
        $actual = $withActual ? $this->period($raw['actual'] ?? null) : [null, null, null];

        return [
            'plant' => $overhaul ? $this->text($raw['plant'] ?? null, 160) : null,
            'area' => $overhaul ? $this->text($raw['area'] ?? null, 160) : null,
            'name' => $overhaul ? null : $this->text($raw['name'] ?? null, 160),
            'pic' => $overhaul ? null : $this->text($raw['pic'] ?? null, 60),
            'plan_start' => $plan[0],
            'plan_end' => $plan[1],
            'plan_days' => $plan[2],
            'actual_start' => $actual[0],
            'actual_end' => $actual[1],
            'actual_days' => $actual[2],
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?float} [mulai, selesai, estimasi hari]
     */
    private function period(mixed $value, bool $deriveEndFromDays = false): array
    {
        $value = is_array($value) ? $value : [];
        $start = $this->date($value['start'] ?? null);
        $end = $this->date($value['end'] ?? null);
        $rawDays = $value['days'] ?? null;
        $numericDays = is_numeric($rawDays) ? round((float) $rawDays, 2) : null;

        // Pada Buat Jadwal (plan), bila tanggal mulai & jumlah hari (>= 1) dikirim, tanggal selesai dihitung otomatis.
        if ($deriveEndFromDays && $start !== null && $numericDays !== null) {
            if ($numericDays >= 1) {
                $derivedEnd = Carbon::createFromFormat('!Y-m-d', $start)->addDays((int) ceil($numericDays) - 1);
                $end = (int) $derivedEnd->year <= 2199 ? $derivedEnd->format('Y-m-d') : null;
            } else {
                $end = null;
            }
        }

        // Estimasi hari hanya dipakai bila tanggal tidak diisi; selain itu dihitung dari tanggal.
        $days = $start === null && $end === null && $numericDays !== null ? $numericDays : null;

        return [$start, $end, $days];
    }

    private function itemColumns(OverhaulScheduleItem $item): array
    {
        return [
            'plant' => $item->plant,
            'area' => $item->area,
            'name' => $item->name,
            'pic' => $item->pic,
            'plan_start' => $item->plan_start?->format('Y-m-d'),
            'plan_end' => $item->plan_end?->format('Y-m-d'),
            'plan_days' => $item->plan_days,
            ...$this->actualColumns($item),
        ];
    }

    private function actualColumns(OverhaulScheduleItem $item): array
    {
        return [
            'actual_start' => $item->actual_start?->format('Y-m-d'),
            'actual_end' => $item->actual_end?->format('Y-m-d'),
            'actual_days' => $item->actual_days,
        ];
    }

    private function rowLabel(string $kind, array $row): string
    {
        $label = $kind === OverhaulScheduleRevision::KIND_OVERHAUL
            ? trim(($row['plant'] ?? '').' – '.($row['area'] ?? ''), ' –')
            : (string) ($row['name'] ?? '');

        return Str::limit($label !== '' ? $label : 'tanpa nama', 60);
    }

    // ---------------------------------------------------------------------
    // Catatan penting
    // ---------------------------------------------------------------------

    public function createNote(User $user, array $data, array $audit = []): OverhaulNote
    {
        return DB::transaction(function () use ($user, $data, $audit): OverhaulNote {
            $note = OverhaulNote::create([
                'context' => $data['context'],
                'note_date' => $data['note_date'],
                'body' => $this->text($data['body'], OverhaulNote::MAX_LENGTH, true),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
            $this->log($user, 'note.created', 'note', $note->id, ['context' => $note->context], $audit);

            return $note;
        });
    }

    public function updateNote(User $user, OverhaulNote $note, array $data, array $audit = []): OverhaulNote
    {
        return DB::transaction(function () use ($user, $note, $data, $audit): OverhaulNote {
            $note->update([
                'note_date' => $data['note_date'],
                'body' => $this->text($data['body'], OverhaulNote::MAX_LENGTH, true),
                'updated_by' => $user->id,
            ]);
            $this->log($user, 'note.updated', 'note', $note->id, ['context' => $note->context], $audit);

            return $note;
        });
    }

    public function deleteNote(User $user, OverhaulNote $note, array $audit = []): void
    {
        DB::transaction(function () use ($user, $note, $audit): void {
            $note->forceFill(['updated_by' => $user->id])->save();
            $note->delete();
            $this->log($user, 'note.deleted', 'note', $note->id, ['context' => $note->context], $audit);
        });
    }

    // ---------------------------------------------------------------------
    // Program kerja
    // ---------------------------------------------------------------------

    /**
     * Menambah satu atau beberapa pekerjaan mayor untuk tahun/pabrik/area yang sama. Status awal: Menunggu.
     *
     * @return list<OverhaulWorkProgram>
     */
    public function createPrograms(User $user, array $data, array $audit = []): array
    {
        $descriptions = array_values(array_filter(array_map(
            fn ($description) => $this->text($description, OverhaulWorkProgram::MAX_LENGTH, true),
            (array) ($data['descriptions'] ?? [])
        )));

        if ($descriptions === []) {
            throw ValidationException::withMessages(['descriptions' => 'Isi minimal satu pekerjaan.']);
        }

        return DB::transaction(function () use ($user, $data, $audit, $descriptions): array {
            $programs = [];
            foreach ($descriptions as $description) {
                $program = OverhaulWorkProgram::create([
                    'year' => (int) $data['year'],
                    'plant' => $this->text($data['plant'], 160),
                    'area' => $this->text($data['area'], 160),
                    'description' => $description,
                    'status' => OverhaulWorkProgram::STATUS_PENDING,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
                $this->log($user, 'program.created', 'program', $program->id, $this->programLog($program), $audit);
                $programs[] = $program;
            }

            return $programs;
        });
    }

    /**
     * Mengubah program kerja. Program yang sudah dikonfirmasi kembali ke status Menunggu
     * karena isinya berubah dan perlu dikonfirmasi ulang.
     */
    public function updateProgram(User $user, OverhaulWorkProgram $program, array $data, array $audit = []): OverhaulWorkProgram
    {
        return DB::transaction(function () use ($user, $program, $data, $audit): OverhaulWorkProgram {
            $program->fill([
                'year' => (int) $data['year'],
                'plant' => $this->text($data['plant'], 160),
                'area' => $this->text($data['area'], 160),
                'description' => $this->text($data['description'], OverhaulWorkProgram::MAX_LENGTH, true),
                'updated_by' => $user->id,
            ]);

            if ($program->isConfirmed() && $program->isDirty(['year', 'plant', 'area', 'description'])) {
                $program->fill(['status' => OverhaulWorkProgram::STATUS_PENDING, 'confirmed_by' => null, 'confirmed_at' => null]);
            }

            $program->save();
            $this->log($user, 'program.updated', 'program', $program->id, $this->programLog($program), $audit);

            return $program;
        });
    }

    /**
     * Konfirmasi program kerja (aksi centang pada PPT). Idempotent.
     */
    public function confirmProgram(User $user, OverhaulWorkProgram $program, array $audit = []): OverhaulWorkProgram
    {
        return DB::transaction(function () use ($user, $program, $audit): OverhaulWorkProgram {
            $program = OverhaulWorkProgram::query()->lockForUpdate()->findOrFail($program->id);

            if (! $program->isConfirmed()) {
                $program->forceFill([
                    'status' => OverhaulWorkProgram::STATUS_CONFIRMED,
                    'confirmed_by' => $user->id,
                    'confirmed_at' => now(),
                    'updated_by' => $user->id,
                ])->save();
                $this->log($user, 'program.confirmed', 'program', $program->id, $this->programLog($program), $audit);
            }

            return $program->load('confirmer:id,name');
        });
    }

    public function deleteProgram(User $user, OverhaulWorkProgram $program, array $audit = []): void
    {
        DB::transaction(function () use ($user, $program, $audit): void {
            $program->forceFill(['updated_by' => $user->id])->save();
            $program->delete();
            $this->log($user, 'program.deleted', 'program', $program->id, $this->programLog($program), $audit);
        });
    }

    private function programLog(OverhaulWorkProgram $program): array
    {
        return ['year' => $program->year, 'plant' => $program->plant, 'area' => $program->area, 'status' => $program->status];
    }

    // ---------------------------------------------------------------------
    // Bentuk data untuk halaman
    // ---------------------------------------------------------------------

    public function presentNote(OverhaulNote $note): array
    {
        return [
            'id' => (string) $note->id,
            'date' => $note->note_date?->format('Y-m-d') ?? '',
            'text' => $note->body,
        ];
    }

    public function presentProgram(OverhaulWorkProgram $program): array
    {
        return [
            'id' => (string) $program->id,
            'year' => $program->year,
            'plant' => $program->plant,
            'area' => $program->area,
            'text' => $program->description,
            'status' => $program->status ?: OverhaulWorkProgram::STATUS_PENDING,
            'confirmedAt' => $program->confirmed_at?->toIso8601String(),
            'confirmedBy' => $program->relationLoaded('confirmer') ? $program->confirmer?->name : null,
        ];
    }

    private function presentItem(OverhaulScheduleItem $item): array
    {
        return [
            'id' => (string) $item->id,
            'plant' => $item->plant ?? '',
            'area' => $item->area ?? '',
            'name' => $item->name ?? '',
            'pic' => $item->pic ?? '',
            'plan' => $this->presentPeriod($item->plan_start, $item->plan_end, $item->plan_days),
            'actual' => $this->presentPeriod($item->actual_start, $item->actual_end, $item->actual_days),
        ];
    }

    private function presentPeriod(?CarbonInterface $start, ?CarbonInterface $end, ?float $days): array
    {
        return [
            'start' => $start?->format('Y-m-d') ?? '',
            'end' => $end?->format('Y-m-d') ?? '',
            'days' => $days === null ? null : (floor($days) === $days ? (int) $days : $days),
        ];
    }

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    /**
     * Membersihkan teks: buang karakter kontrol (kecuali baris baru bila diizinkan), trim, batasi panjang.
     */
    private function text(mixed $value, int $max, bool $multiline = false): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $pattern = $multiline ? '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';
        $clean = trim((string) preg_replace($pattern, '', (string) $value));

        return $clean === '' ? null : mb_substr($clean, 0, $max);
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function log(User $user, string $action, string $subjectType, ?int $subjectId, array $properties, array $audit): void
    {
        OverhaulPlanningActivity::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'properties' => $properties,
            'ip_address' => isset($audit['ip']) ? mb_substr((string) $audit['ip'], 0, 45) : null,
            'user_agent' => isset($audit['user_agent']) ? mb_substr((string) $audit['user_agent'], 0, 255) : null,
        ]);
    }
}
