<?php

namespace App\Support;

use App\Models\OverhaulNote;
use Illuminate\Http\Request;

/**
 * Data tampilan dashboard admin.
 *
 * Card Informasi memakai Catatan Penting dari modul Rencana Overhaul & Pengadaan.
 * Bagian lain (anggaran, progres, jadwal terdekat) masih data contoh sampai backend-nya siap.
 */
class AdminDashboardPageData
{
    /**
     * Sumber card Informasi per tab asal catatan.
     */
    private const NOTE_SOURCES = [
        'overhaul' => ['title' => 'Rencana Overhaul', 'icon' => 'bi-calendar2-week', 'variant' => 'jadwal'],
        'barang' => ['title' => 'Pengadaan Barang', 'icon' => 'bi-box-seam', 'variant' => 'anggaran'],
        'jasa' => ['title' => 'Pengadaan Jasa', 'icon' => 'bi-people', 'variant' => 'persetujuan'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function make(Request $request): array
    {
        $years = self::yearOptions();
        $requestedYear = (int) $request->query('year', $years[0]);
        $selectedYear = in_array($requestedYear, $years, true) ? $requestedYear : $years[0];
        $information = self::information();
        $canManageNotes = OverhaulPlanningAccess::canManage($request->user());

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
            'notes' => $information['notes'],
            'news' => $information['news'],
            'noteSources' => self::NOTE_SOURCES,
            'canManageNotes' => $canManageNotes,
            'notesApi' => $canManageNotes ? route('admin.kalender-overhaul') : null,
        ];
    }

    /**
     * Sumber card Informasi: Catatan Penting modul Rencana Overhaul & Pengadaan (semua tab).
     */
    private static function information(): array
    {
        $notes = OverhaulNote::query()
            ->whereIn('context', array_keys(self::NOTE_SOURCES))
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        return [
            'notes' => $notes->map(fn (OverhaulNote $note) => [
                'id' => (string) $note->id,
                'context' => $note->context,
                'date' => $note->note_date?->format('Y-m-d') ?? '',
                'text' => $note->body,
            ])->values()->all(),
            'news' => $notes->take(3)->map(fn (OverhaulNote $note) => [
                'type' => self::NOTE_SOURCES[$note->context]['variant'],
                'title' => self::NOTE_SOURCES[$note->context]['title'],
                'icon' => self::NOTE_SOURCES[$note->context]['icon'],
                'date' => $note->note_date?->format('d/m/Y') ?? '',
                'iso' => $note->note_date?->format('Y-m-d') ?? '',
                'text' => $note->body,
            ])->values()->all(),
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
