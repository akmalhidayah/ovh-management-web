<?php

namespace App\Support;

/**
 * Struktur awal kosong modul Rencana Overhaul & Pengadaan.
 *
 * Seluruh data jadwal, program kerja, dan catatan penting dibaca langsung dari
 * database melalui OverhaulPlanningService::state() tanpa data contoh/dummy.
 */
class RencanaOverhaulPageData
{
    /**
     * @return array{overhaul: array<never>, barang: array<never>, jasa: array<never>, notes: array<never>, programs: array<never>}
     */
    public static function make(): array
    {
        return [
            'overhaul' => [],
            'barang' => [],
            'jasa' => [],
            'notes' => [],
            'programs' => [],
        ];
    }
}
