<?php

namespace App\Services;

use App\Models\ScheduleSubmissionPeriod;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScheduleSubmissionPeriodService
{
    /**
     * Matriks status buka/tutup periode pengajuan user untuk ke-5 modul pada tahun tertentu.
     *
     * @return array<string, array{
     *     module: string,
     *     label: string,
     *     year: int,
     *     is_open: bool,
     *     effective_open: bool,
     *     opens_at: string|null,
     *     closes_at: string|null,
     *     opens_at_label: string|null,
     *     closes_at_label: string|null,
     *     announcement: string,
     *     message: string,
     *     updated_at: string|null
     * }>
     */
    public function statusMatrix(int $year): array
    {
        $tableReady = Schema::hasTable('schedule_submission_periods');
        $stored = $tableReady
            ? ScheduleSubmissionPeriod::query()
                ->where('year', $year)
                ->get()
                ->keyBy('module')
            : collect();

        $now = now();
        $matrix = [];

        foreach (ScheduleSubmissionPeriod::MODULES as $module) {
            /** @var ScheduleSubmissionPeriod|null $record */
            $record = $stored->get($module);
            $label = ScheduleSubmissionPeriod::MODULE_LABELS[$module] ?? ucfirst($module);

            $isOpen = (bool) ($record?->is_open ?? false);
            $opensAt = $record?->opens_at;
            $closesAt = $record?->closes_at;
            $announcement = trim((string) ($record?->announcement ?? ''));

            [$effectiveOpen, $message] = $this->evaluateWindow($label, $isOpen, $opensAt, $closesAt, $now);

            $matrix[$module] = [
                'module' => $module,
                'label' => $label,
                'year' => $year,
                'is_open' => $isOpen,
                'effective_open' => $effectiveOpen,
                'opens_at' => $opensAt?->format('Y-m-d\TH:i'),
                'closes_at' => $closesAt?->format('Y-m-d\TH:i'),
                'opens_at_label' => $opensAt?->format('d/m/Y H:i'),
                'closes_at_label' => $closesAt?->format('d/m/Y H:i'),
                'announcement' => $announcement,
                'message' => $message,
                'updated_at' => $record?->updated_at?->format('d/m/Y, H:i'),
            ];
        }

        return $matrix;
    }

    /**
     * Cek apakah suatu modul pada tahun tertentu sedang terbuka untuk input/edit/hapus oleh user.
     *
     * @return array<string, mixed>
     */
    public function isOpenFor(int $year, string $module): array
    {
        $normalized = strtolower(trim($module));
        $matrix = $this->statusMatrix($year);

        return $matrix[$normalized] ?? [
            'module' => $normalized,
            'label' => ucfirst($normalized),
            'year' => $year,
            'is_open' => false,
            'effective_open' => false,
            'opens_at' => null,
            'closes_at' => null,
            'opens_at_label' => null,
            'closes_at_label' => null,
            'announcement' => '',
            'message' => 'Periode pengajuan untuk kategori ini sedang ditutup oleh Admin.',
            'updated_at' => null,
        ];
    }

    /**
     * Simpan konfigurasi buka/tutup periode pengajuan secara atomik.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    public function savePeriods(User $actor, int $year, array $items): array
    {
        DB::transaction(function () use ($actor, $year, $items): void {
            foreach ($items as $key => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $module = strtolower(trim((string) ($item['module'] ?? (is_string($key) ? $key : ''))));
                if (! in_array($module, ScheduleSubmissionPeriod::MODULES, true)) {
                    continue;
                }

                $opensAt = ! empty($item['opens_at']) ? Carbon::parse((string) $item['opens_at']) : null;
                $closesAt = ! empty($item['closes_at']) ? Carbon::parse((string) $item['closes_at']) : null;
                $announcement = isset($item['announcement']) ? trim((string) $item['announcement']) : null;

                ScheduleSubmissionPeriod::query()->updateOrCreate(
                    [
                        'year' => $year,
                        'module' => $module,
                    ],
                    [
                        'is_open' => (bool) ($item['is_open'] ?? false),
                        'opens_at' => $opensAt,
                        'closes_at' => $closesAt,
                        'announcement' => $announcement !== '' ? $announcement : null,
                        'updated_by' => $actor->id,
                    ]
                );
            }
        });

        return $this->statusMatrix($year);
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function evaluateWindow(string $label, bool $isOpen, ?Carbon $opensAt, ?Carbon $closesAt, Carbon $now): array
    {
        if (! $isOpen) {
            return [
                false,
                "Periode pengajuan {$label} sedang ditutup oleh Admin.",
            ];
        }

        if ($opensAt !== null && $now->lt($opensAt)) {
            return [
                false,
                "Periode pengajuan {$label} belum dimulai (dibuka pada {$opensAt->format('d/m/Y H:i')}).",
            ];
        }

        if ($closesAt !== null && $now->gt($closesAt)) {
            return [
                false,
                "Periode pengajuan {$label} telah berakhir pada {$closesAt->format('d/m/Y H:i')}.",
            ];
        }

        if ($closesAt !== null) {
            return [
                true,
                "Periode pengajuan {$label} dibuka hingga {$closesAt->format('d/m/Y H:i')}.",
            ];
        }

        return [
            true,
            "Periode pengajuan {$label} sedang dibuka.",
        ];
    }
}
