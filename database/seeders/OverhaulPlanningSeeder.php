<?php

namespace Database\Seeders;

use App\Models\OverhaulNote;
use App\Models\OverhaulScheduleItem;
use App\Models\OverhaulScheduleRevision;
use App\Models\OverhaulWorkProgram;
use App\Support\RencanaOverhaulPageData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data awal Rencana Overhaul & Pengadaan (sama dengan data contoh tampilan sebelumnya).
 *
 * Idempotent: jadwal hanya dibuat bila revisi tahun tersebut belum ada, sehingga
 * perubahan yang sudah dibuat pengguna tidak pernah ditimpa saat seeder dijalankan ulang.
 */
class OverhaulPlanningSeeder extends Seeder
{
    private const OVERHAUL_YEARS = [2026, 2035];

    public function run(): void
    {
        $data = RencanaOverhaulPageData::make();

        DB::transaction(function () use ($data): void {
            for ($year = self::OVERHAUL_YEARS[0]; $year <= self::OVERHAUL_YEARS[1]; $year++) {
                $this->seedRevision('overhaul', $year, $this->overhaulRows($data['overhaul'], $year));
            }

            foreach (['barang', 'jasa'] as $kind) {
                $this->seedRevision($kind, 2027, array_map(fn (array $row) => [
                    'name' => $row[0],
                    'pic' => $row[1],
                    'plan_start' => $row[2] ?? null,
                    'plan_end' => $row[3] ?? null,
                    'actual_start' => $row[4] ?? null,
                    'actual_end' => $row[5] ?? null,
                ], $data[$kind]));
            }

            foreach ($data['notes'] as [$date, $text]) {
                OverhaulNote::query()->firstOrCreate(
                    ['context' => 'overhaul', 'note_date' => $date, 'body' => $text]
                );
            }

            foreach ($data['programs'] as $area => $items) {
                foreach ($items as $text) {
                    $program = OverhaulWorkProgram::query()->firstOrCreate(
                        ['plant' => 'Tonasa 5', 'area' => $area, 'description' => $text],
                        ['year' => 2027, 'status' => OverhaulWorkProgram::STATUS_PENDING]
                    );

                    // Data contoh lama (sebelum kolom tahun ada) dilengkapi tanpa menyentuh isian pengguna.
                    if ($program->year === null) {
                        $program->forceFill(['year' => 2027])->save();
                    }
                }
            }
        });
    }

    /**
     * Baris overhaul per tahun: 2027 memakai tanggal, tahun lain memakai estimasi hari (tab Kalender).
     */
    private function overhaulRows(array $rows, int $year): array
    {
        return array_map(function (array $row) use ($year): array {
            [$plant, $area, $start, $planDays, $actualStart, $actualEnd, $firstPlan, $firstActual, $futurePlans] = $row;

            if ($year === 2027) {
                return [
                    'plant' => $plant,
                    'area' => $area,
                    'plan_start' => $start,
                    'plan_end' => CarbonImmutable::parse($start)->addDays($planDays - 1)->toDateString(),
                    'actual_start' => $actualStart,
                    'actual_end' => $actualEnd,
                ];
            }

            return [
                'plant' => $plant,
                'area' => $area,
                'plan_days' => $year === 2026 ? $firstPlan : ($futurePlans[$year - 2028] ?? null),
                'actual_days' => $year === 2026 ? $firstActual : null,
            ];
        }, $rows);
    }

    private function seedRevision(string $kind, int $year, array $rows): void
    {
        $revision = OverhaulScheduleRevision::query()->firstOrCreate(
            ['kind' => $kind, 'year' => $year, 'revision_no' => 0],
            ['lock_version' => 0]
        );

        if (! $revision->wasRecentlyCreated) {
            return;
        }

        $position = 0;
        foreach ($rows as $row) {
            $hasData = ($row['plan_start'] ?? null) !== null || ($row['plan_days'] ?? null) !== null
                || ($row['actual_start'] ?? null) !== null || ($row['actual_days'] ?? null) !== null;

            if (! $hasData) {
                continue;
            }

            OverhaulScheduleItem::query()->create(array_merge([
                'plant' => null,
                'area' => null,
                'name' => null,
                'pic' => null,
                'plan_start' => null,
                'plan_end' => null,
                'plan_days' => null,
                'actual_start' => null,
                'actual_end' => null,
                'actual_days' => null,
            ], $row, ['revision_id' => $revision->id, 'position' => $position++]));
        }
    }
}
