<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Data tampilan dashboard admin.
 *
 * Saat ini masih dummy (frontend saja). Ganti isi setiap bagian dengan data
 * dari service/model ketika backend anggaran & progres overhaul sudah siap.
 */
class AdminDashboardPageData
{
    /**
     * @return array<string, mixed>
     */
    public static function make(Request $request): array
    {
        $years = self::yearOptions();
        $requestedYear = (int) $request->query('year', $years[0]);
        $selectedYear = in_array($requestedYear, $years, true) ? $requestedYear : $years[0];

        $plants = ['Tonasa 2', 'Tonasa 3', 'Tonasa 4', 'Tonasa 5', 'Power Plant'];

        return [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'updatedAt' => now()->format('d/m/Y, H.i'),
            'budgets' => [
                [
                    'key' => 'barang',
                    'title' => 'Barang',
                    'percent' => 2,
                    'rows' => [['Anggaran Disetujui', '27 M'], ['Realisasi PO', '10 M'], ['Realisasi GI', '2 M']],
                ],
                [
                    'key' => 'jasa',
                    'title' => 'Jasa',
                    'percent' => 90,
                    'rows' => [['Anggaran Disetujui', '25 M'], ['Realisasi PO', '24 M'], ['Selesai', '23 M']],
                ],
                [
                    'key' => 'capex',
                    'title' => 'Capex',
                    'percent' => 45,
                    'rows' => [['Anggaran Disetujui', '106 M'], ['Realisasi PO', '104 M'], ['Realisasi GI', '43 M']],
                ],
            ],
            'nearest' => [
                'name' => 'Overhaul Tonasa 2',
                'days' => 180,
                'totalDays' => 365,
                'status' => 'Menunggu',
            ],
            'charts' => [
                'procurement' => [
                    'labels' => $plants,
                    'barang' => [70, 54, 50, 80, 45],
                    'jasa' => [67, 48, 40, 75, 32],
                    'capex' => [45, 35, 30, 58, null],
                ],
                'readiness' => [
                    'labels' => $plants,
                    'barang' => [80, 58, 48, 92, 62],
                    'jasa' => [72, 52, 42, 86, 58],
                    'capex' => [55, 40, 35, 66, 66],
                ],
            ],
            'upcoming' => [
                ['plant' => 'Tonasa 5', 'schedule' => '03 - 04 / 2026', 'days' => 280, 'status' => 'Menunggu'],
                ['plant' => 'Tonasa 2', 'schedule' => '05 - 06 / 2026', 'days' => 280, 'status' => 'Menunggu'],
                ['plant' => 'Tonasa 3', 'schedule' => '07 / 2026', 'days' => 280, 'status' => 'Menunggu'],
                ['plant' => 'Tonasa 4', 'schedule' => '05 - 06 / 2026', 'days' => 280, 'status' => 'Menunggu'],
            ],
            'notes' => [
                ['id' => 1, 'date' => '2026-10-27', 'text' => 'Jadwal overhaul Finish Mill 3 dimajukan ke Februari 2027 dari rencana awal bulan Juni 2027'],
                ['id' => 2, 'date' => '2026-10-27', 'text' => 'Penggantian shell kiln Tonasa 4 tetap dilaksanakan, hari overhaul di revisi dari rencana 18 hari menjadi 28 hari'],
                ['id' => 3, 'date' => '2026-11-03', 'text' => 'Durasi/hari overhaul telah disetujui.'],
            ],
            'news' => [
                [
                    'type' => 'jadwal',
                    'title' => 'Jadwal',
                    'icon' => 'bi-calendar2-week',
                    'date' => '29/10/2026',
                    'text' => 'Jadwal overhaul diubah sesuai dengan hasil rapat direktorat',
                ],
                [
                    'type' => 'persetujuan',
                    'title' => 'Persetujuan',
                    'icon' => 'bi-check2-circle',
                    'date' => '29/10/2026',
                    'text' => 'Jadwal dan hari overhaul telah disetujui oleh manajemen',
                ],
                [
                    'type' => 'anggaran',
                    'title' => 'Anggaran',
                    'icon' => 'bi-cash-coin',
                    'date' => '29/10/2026',
                    'text' => 'Rencana anggaran Overhaul 2027 perlu dilakukan revisi dan persetujuan kembali sesuai rencana biaya pemeliharaan yang telah disetujui',
                ],
            ],
        ];
    }

    /**
     * @return list<int>
     */
    private static function yearOptions(): array
    {
        $current = (int) now()->year;

        return [$current, $current - 1, $current - 2];
    }
}
