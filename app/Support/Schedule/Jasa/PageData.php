<?php

namespace App\Support\Schedule\Jasa;

class PageData
{
    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_CANCELLED = 'Batal';

    public const STATUS_PENDING = 'Pending';

    public const STATUS_INTERNAL = ['PGO', 'TS', 'BMS'];

    public const PROCUREMENT_PROCESSES = [
        'Tender', 'Kontrak Area', 'Bengkel Mesin', 'Kontrak Rebricking', 'Kontrak Hydraulic',
        'Kontrak Penyambungan', 'Kontrak BMS', 'Kontrak Lining',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function make(): array
    {
        return [
            'updatedAt' => '12/11/2026, 13:40',
            'years' => [2026, 2027, 2025],
            'plants' => ['Tonasa 2', 'Tonasa 3', 'Tonasa 4', 'Tonasa 5', 'Power Plant'],
            'internalStatuses' => self::STATUS_INTERNAL,
            'processes' => self::PROCUREMENT_PROCESSES,
            'budgets' => self::budgets(),
            'importantNotes' => [
                ['id' => 'sj-info-1', 'date' => '2026-11-21', 'status' => 'Penting', 'text' => 'Periksa durasi pekerjaan dan kelengkapan lingkup jasa sebelum evaluasi pengadaan.'],
            ],
            'rows' => self::rows(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function budgets(): array
    {
        // [tahun, unit kerja, pabrik, pagu]
        $plans = [
            [2026, 'Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', 3500000000],
            [2026, 'Seksi Operasi FM 5', 'Tonasa 5', 420000000],
            [2026, 'Seksi Operasi RKC 5', 'Tonasa 5', 1200000000],
            [2026, 'Seksi Pemel. Listrik RKC 4/5', 'Tonasa 4', 900000000],
            [2026, 'Seksi Operasi RKC 4', 'Tonasa 4', 650000000],
            [2026, 'Seksi Pemel. Mesin FM 2/3', 'Tonasa 2', 720000000],
            [2026, 'Seksi Bengkel Mesin', 'Tonasa 3', 490000000],
            [2026, 'Seksi Pemel. Turbin', 'Power Plant', 1400000000],
            [2027, 'Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', 3100000000],
            [2027, 'Seksi Operasi FM 5', 'Tonasa 5', 643000000],
            [2027, 'Seksi Operasi RKC 5', 'Tonasa 5', 1500000000],
            [2027, 'Seksi Pemel. Listrik RKC 4/5', 'Tonasa 4', 850000000],
            [2027, 'Seksi Pemel. Mesin FM 2/3', 'Tonasa 2', 730000000],
            [2027, 'Seksi Bengkel Mesin', 'Tonasa 3', 500000000],
            [2027, 'Seksi Pemel. Turbin', 'Power Plant', 1470000000],
        ];

        return array_map(static function (array $plan, int $index): array {
            [$year, $unit, $plant, $amount] = $plan;

            return [
                'id' => 'sj-pagu-'.($index + 1),
                'year' => $year,
                'unit' => $unit,
                'plant' => $plant,
                'amount' => $amount,
            ];
        }, $plans, array_keys($plans));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function rows(): array
    {
        // [unit kerja, plant, notifikasi, deskripsi pekerjaan, durasi (hari), qty, uom qty, harga satuan]
        $base = [
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942331', 'OH27 - JASA GANTI CHAIN RECLAMER', 7, 1, 'LOT', 65000000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942333', 'OH27 - JASA GANTI LAMELA APRON FEEDER', 5, 1, 'LOT', 70000000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942348', 'OH-27 - GANTI TYER M ROLLER 553, SLEDING MATERIAL', 12, 1, 'LOT', 281288182],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942372', 'OH27 - JASA GANTI SAMBUNGAN BELT BUCKET', 3, 1, 'LOT', 65000000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942569', 'OH27 - JASA GANTI FEEDER SET', 10, 1, 'LOT', 145000000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942570', 'OH27 - JASA BOBOL DINDING FEEDER DAN PASANG DINDING', 5, 1, 'LOT', 45000000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942484', 'OH27 - JASA REPAIR INNERPART MILL', 10, 1, 'LOT', 66000000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942589', 'OH27 - JASA GANTI SAMBUNGAN HOT SPLICING', 3, 1, 'LOT', 21520000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942626', 'OH27 - JASA GANTI CHUTE SLIDE GATE', 4, 1, 'LOT', 67070122],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942628', 'OH27 - JASA SERVICE COOLER', 5, 1, 'LOT', 195040750],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942685', 'OH27 - JASA GANTI HOLIK M ROLLER 03', 4, 1, 'LOT', 109200000],
            ['Seksi Pemel. Mesin FM 4/5', 'Tonasa 5', '300001942699', 'OH27 - JASA GANTI HOLIK M ROLLER 01', 4, 1, 'LOT', 109200000],
            ['Seksi Operasi FM 5', 'Tonasa 5', '300001943939', 'OH27 - JASA LINING HIGH ALUMINA CERAMIC TILES', 5, 10, 'M2', 13000000],
            ['Seksi Operasi FM 5', 'Tonasa 5', '300001943947', 'OH27 - JASA LINING HIGH ALUMINA CERAMIC TILES', 5, 7, 'M2', 13000000],
            ['Seksi Operasi RKC 5', 'Tonasa 5', '300001945651', 'OH27 - JASA REBRICKING KILN TONASA 5 (86 METER)', 18, 1, 'LOT', 895580720],
            ['Seksi Pemel. Listrik RKC 4/5', 'Tonasa 4', '300001946012', 'OH27 - JASA REWINDING MOTOR KILN ID FAN', 14, 1, 'LOT', 410000000],
            ['Seksi Pemel. Turbin', 'Power Plant', '300001946133', 'OH27 - JASA OVERHAUL TURBIN UNIT 2', 21, 1, 'LOT', 1250000000],
            ['Seksi Pemel. Mesin FM 2/3', 'Tonasa 2', '300001946242', 'JASA ALIGNMENT DRIVE FINISH MILL TONASA 2', 6, 1, 'LOT', 328000000],
            ['Seksi Bengkel Mesin', 'Tonasa 3', '300001946318', 'JASA PERBAIKAN POROS DAN BEARING', 8, 2, 'UNIT', 78000000],
            ['Seksi Operasi RKC 4', 'Tonasa 4', '300001946414', 'JASA OVERHAUL UNIT HIDROLIK KILN', 5, 1, 'LOT', 390000000],
        ];

        $statuses = [
            'Lanjut', 'Lanjut', 'BMS', 'TS', 'Batal', 'Lanjut', 'PGO', 'Lanjut', 'Lanjut', 'TS',
            'Batal', 'PGO', 'Lanjut', 'Lanjut', 'TS', 'Lanjut', 'Batal', 'Lanjut', 'Lanjut', 'Lanjut',
            'Lanjut', 'Lanjut', 'PGO', 'Lanjut', 'Lanjut', 'BMS', 'Lanjut', 'Batal', 'Lanjut', 'TS',
            'Lanjut', 'Lanjut', 'PGO', 'Lanjut', 'Batal', 'Lanjut', 'Lanjut', 'Lanjut', 'Batal', 'Lanjut',
        ];
        $processes = ['Tender', 'Tender', 'Tender', 'Kontrak Penyambungan', 'Kontrak Area', 'Kontrak Area', 'Kontrak Area', 'Kontrak Penyambungan', 'Kontrak BMS', 'Kontrak Area', 'Kontrak Hydraulic', 'Kontrak Hydraulic', 'Kontrak Lining', 'Kontrak Lining', 'Kontrak Rebricking', 'Tender', 'Kontrak Area', 'Bengkel Mesin', 'Bengkel Mesin', 'Kontrak Hydraulic'];
        $equipmentNames = ['Chain Reclaimer', 'Apron Feeder', 'Cement Mill', 'Bucket Elevator', 'Weigh Feeder', 'Panel Feeder', 'Innerpart Mill', 'Belt Conveyor', 'Chute Gate', 'Service Cooler', 'Roller Mill', 'Roller Mill', 'Classifier', 'Classifier', 'Rotary Kiln', 'Motor ID Fan', 'Turbin', 'Drive Finish Mill', 'Poros dan Bearing', 'Unit Hidrolik Kiln'];

        $rows = [];
        foreach (array_merge($statuses, ['Lanjut', 'PGO', 'Lanjut', 'Batal', 'TS']) as $index => $status) {
            $position = $index % count($base);
            [$unit, $plant, $notification, $description, $duration, $qty, $uom, $price] = $base[$position];
            $variant = intdiv($index, count($base));
            if ($variant > 0) {
                $notification = (string) ((int) $notification + 2000 * $variant + $index);
                $price = (int) round($price * 1.04);
            }
            $isEvaluated = $status === self::STATUS_APPROVED || in_array($status, self::STATUS_INTERNAL, true);
            $process = match ($status) {
                self::STATUS_APPROVED => $processes[$position],
                self::STATUS_CANCELLED => 'Dibatalkan',
                default => '',
            };
            $area = match ($position) {
                14, 15, 19 => 'Kiln',
                16 => 'Turbin',
                18 => 'Bengkel',
                default => 'Finish Mill',
            };

            $rows[] = [
                'id' => 'sj-'.($index + 1),
                'year' => $index < count($statuses) ? 2026 : 2027,
                'unit' => $unit,
                'plant' => $plant,
                'notification' => $notification,
                'description' => $description,
                'duration' => $duration,
                'uom_duration' => 'Hari',
                'qty' => $qty,
                'uom_qty' => $uom,
                'price' => $price,
                'status' => $status,
                'process' => $process,
                'area' => $area,
                'functional_location' => 'ST-43'.($plant === 'Power Plant' ? '10' : '0'.substr($plant, -1)).'-'.substr($area, 0, 2).'-'.(400 + $position),
                'equipment_name' => $equipmentNames[$position],
                'equipment_id' => (string) (50006201 + $position),
                'detail' => '',
                'evaluation_note' => '',
                'duration_approved' => $isEvaluated ? $duration : null,
                'uom_duration_approved' => $isEvaluated ? 'Hari' : '',
                'qty_approved' => $isEvaluated ? $qty : null,
                'uom_qty_approved' => $isEvaluated ? $uom : '',
                'price_approved' => $isEvaluated ? $price : null,
                'notes' => $index < 4 ? self::seedNotes($index) : [],
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private static function seedNotes(int $index): array
    {
        $all = [
            ['id' => 'seed-1', 'date' => '2026-10-20', 'status' => 'Selesai', 'text' => 'Evaluasi lingkup jasa ganti chain reclamer disetujui, jadwal pekerjaan mengikuti window overhaul Q3 2026.'],
            ['id' => 'seed-2', 'date' => '2026-10-21', 'status' => 'In Progress', 'text' => 'Koordinasi vendor jasa lamela apron feeder, menunggu konfirmasi ketersediaan tenaga kerja dan jadwal mobilisasi.'],
            ['id' => 'seed-3', 'date' => '2026-10-22', 'status' => 'Penting', 'text' => 'Verifikasi ulang durasi pekerjaan tyer M roller 553 karena melebihi rencana awal 10 hari.'],
        ];

        return $index === 0 ? $all : [$all[min($index, 2)]];
    }
}
