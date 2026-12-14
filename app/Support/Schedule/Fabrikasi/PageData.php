<?php

namespace App\Support\Schedule\Fabrikasi;

/**
 * Data dummy untuk tampilan Rencana Kerja Fabrikasi (frontend saja).
 * Modul ini sengaja terpisah dari submenu Rencana Kerja lainnya agar mudah dirawat.
 * Ganti isi make() dengan data dari database saat backend siap; bentuk array dipakai langsung oleh
 * view modules.schedule.fabrikasi.* dan public/assets/js/schedule/fabrikasi/schedule.js.
 */
class PageData
{
    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_PENDING = 'Pending';

    public const STATUS_CANCELLED = 'Batal';

    public const WORK_TYPES = ['Fabrikasi', 'Jasa Fabrikasi'];

    public const STAGES = [
        'Material Plat & Profil',
        'Cutting & Bending',
        'Welding & Assembly',
        'Machining & Finishing',
        'QC & Siap Pasang',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function make(): array
    {
        return [
            'updatedAt' => '12/11/2026, 13:40',
            'years' => [2026, 2027, 2025],
            'plants' => ['Tonasa 5', 'Tonasa 4', 'Tonasa 2/3', 'Power Plant'],
            'workTypes' => self::WORK_TYPES,
            'stages' => self::STAGES,
            'budgets' => self::budgets(),
            'importantNotes' => [
                [
                    'id' => 'sf-info-1',
                    'date' => '2026-11-21',
                    'status' => 'Penting',
                    'text' => 'Pastikan nomor material Master/MDDS, spesifikasi plat, dan status drawing fabrikasi sudah diverifikasi sebelum pemotongan material.',
                ],
            ],
            'rows' => self::rows(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function budgets(): array
    {
        // [unit kerja, plant, pagu]
        $plans2026 = [
            ['PEM. MESIN PACKER', 'Tonasa 5', 1450000000],
            ['EP/DC', 'Tonasa 5', 2850000000],
            ['CRUSHER & CONV. MAINT.', 'Tonasa 5', 3400000000],
            ['SEKSI PEMEL. MESIN FM 4/5', 'Tonasa 5', 2200000000],
            ['SEKSI PEMEL. MESIN KCM 4/5', 'Tonasa 4', 2600000000],
            ['SEKSI PEMEL. MESIN RM 4/5', 'Tonasa 4', 1900000000],
            ['SEKSI OPERASI RKC 4', 'Tonasa 4', 1350000000],
            ['SEKSI PEMEL. MESIN FM 2/3', 'Tonasa 2/3', 1650000000],
            ['SEKSI BENGKEL MESIN', 'Tonasa 2/3', 1200000000],
            ['SEKSI PEMEL. BOILER', 'Power Plant', 1800000000],
        ];

        $plansByYear = [
            2026 => $plans2026,
            2027 => [
                ['PEM. MESIN PACKER', 'Tonasa 5', 1600000000],
                ['EP/DC', 'Tonasa 5', 3100000000],
                ['CRUSHER & CONV. MAINT.', 'Tonasa 5', 3600000000],
                ['SEKSI PEMEL. MESIN KCM 4/5', 'Tonasa 4', 2750000000],
                ['SEKSI PEMEL. MESIN FM 2/3', 'Tonasa 2/3', 1750000000],
                ['SEKSI PEMEL. BOILER', 'Power Plant', 1950000000],
            ],
        ];

        $budgets = [];
        foreach ($plansByYear as $year => $items) {
            foreach ($items as $index => [$unit, $plant, $amount]) {
                $budgets[] = [
                    'id' => "sf-pagu-{$year}-{$index}",
                    'year' => $year,
                    'unit' => $unit,
                    'plant' => $plant,
                    'amount' => $amount,
                ];
            }
        }

        return $budgets;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function rows(): array
    {
        // [plant, unit kerja, notifikasi, no. material/MDDS, short text, qty, uom, harga satuan, jenis ajuan, tahap]
        $base = [
            ['Tonasa 5', 'PEM. MESIN PACKER', '300002145101', '5100017649', 'PLATE,STEEL;8X1200X2400MM;A36/SS400', 4, 'EA', 28500000, 'Fabrikasi', 'Material Plat & Profil'],
            ['Tonasa 5', 'EP/DC', '300002145102', '5100040139', 'PLATE,WEAR;3X1500X3000MM;MIN.500HB', 45, 'EA', 34500000, 'Fabrikasi', 'Cutting & Bending'],
            ['Tonasa 5', 'EP/DC', '300002145103', '5100017728', 'PLATE,SS;6X1500X3000MM;S41003 (DINDING MBF)', 3, 'EA', 52000000, 'Fabrikasi', 'Welding & Assembly'],
            ['Tonasa 5', 'EP/DC', '300002145104', '5100017729', 'PLATE,SS;6X1500X3000MM;S41003 (HOPPER EP)', 6, 'EA', 52000000, 'Jasa Fabrikasi', 'Welding & Assembly'],
            ['Tonasa 5', 'EP/DC', '300002145105', '5100005927', 'PLATE,SS;3X1500X3000MM;SUS304', 8, 'EA', 29800000, 'Fabrikasi', 'Cutting & Bending'],
            ['Tonasa 5', 'EP/DC', '300002145106', '5100017649', 'PLATE,STEEL;8X1200X2400MM;A36/SS400 (CASING)', 4, 'EA', 28500000, 'Jasa Fabrikasi', 'Machining & Finishing'],
            ['Tonasa 5', 'EP/DC', '300002145107', '5100017720', 'PLATE,SS;4X1500X3000MM;S41003', 2, 'EA', 38000000, 'Fabrikasi', 'QC & Siap Pasang'],
            ['Tonasa 5', 'CRUSHER & CONV. MAINT.', '300002145108', '5100017634', 'PLATE,STEEL;30X1200X2400MM;A36/SS400', 2, 'EA', 68500000, 'Fabrikasi', 'Material Plat & Profil'],
            ['Tonasa 5', 'CRUSHER & CONV. MAINT.', '300002145109', '5100005872', 'PLATE,STEEL;SS-41;1200MM;2400MM;40MM', 2, 'EA', 84000000, 'Jasa Fabrikasi', 'Machining & Finishing'],
            ['Tonasa 5', 'CRUSHER & CONV. MAINT.', '300002145110', '5100017630', 'PLATE,STEEL;20X1500X6000MM;A36/SS400', 4, 'EA', 96000000, 'Fabrikasi', 'Cutting & Bending'],
            ['Tonasa 4', 'SEKSI PEMEL. MESIN KCM 4/5', '300002145111', '5100017775', 'PLATE,STEEL;10X1200X2400MM;A36/SS400 (CHUTE)', 12, 'EA', 34000000, 'Fabrikasi', 'Welding & Assembly'],
            ['Tonasa 4', 'SEKSI PEMEL. MESIN RM 4/5', '300002145112', '5100017733', 'PLATE,WEAR;12X1500X3000MM;MIN.360HB', 14, 'EA', 78000000, 'Jasa Fabrikasi', 'Welding & Assembly'],
            ['Tonasa 4', 'SEKSI OPERASI RKC 4', '300002145113', '5100005925', 'PLATE,STEEL;6X1200X2400MM;A36/SS400 (DUCTING)', 10, 'EA', 24500000, 'Fabrikasi', 'QC & Siap Pasang'],
            ['Tonasa 2/3', 'SEKSI PEMEL. MESIN FM 2/3', '300002145114', '5100017751', 'PLATE,WEAR;20X1500X3000MM;MIN.450HB', 8, 'EA', 112000000, 'Fabrikasi', 'Material Plat & Profil'],
            ['Tonasa 2/3', 'SEKSI BENGKEL MESIN', '300002145115', '5100017790', 'FABRICATION HOUSING BEARING SEPARATOR FM 3', 2, 'SET', 185000000, 'Jasa Fabrikasi', 'Machining & Finishing'],
            ['Power Plant', 'SEKSI PEMEL. BOILER', '300002145116', '5100017812', 'PLATE,BOILER;SA516 GR70;16X1500X6000MM', 6, 'EA', 142000000, 'Fabrikasi', 'QC & Siap Pasang'],
        ];

        $statuses = [
            self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_PENDING, self::STATUS_APPROVED,
            self::STATUS_CANCELLED, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_PENDING,
            self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED, self::STATUS_APPROVED,
            self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_APPROVED,
            self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED, self::STATUS_PENDING,
            self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED,
        ];
        $evaluators = ['Rahmat A.', 'Sari W.', 'Budi S.', 'Amir F.'];

        $rows = [];
        foreach ($statuses as $index => $status) {
            [$plant, $unit, $notification, $materialNo, $shortText, $qty, $uom, $price, $workType, $stage] = $base[$index % count($base)];
            $variant = intdiv($index, count($base));
            if ($variant > 0) {
                $notification = (string) ((int) $notification + 100 * $variant + $index);
                $materialNo = (string) ((int) $materialNo + 23 * $variant + $index);
            }
            $cancelled = $status === self::STATUS_CANCELLED;
            $approved = $status === self::STATUS_APPROVED;
            $year = $index < 20 ? 2026 : 2027;

            $rows[] = [
                'id' => 'sf-'.($index + 1),
                'year' => $year,
                'plant' => $plant,
                'unit' => $unit,
                'notification' => $notification,
                'material_no' => $materialNo,
                'short_text' => $shortText,
                'qty' => $qty,
                'uom' => $uom,
                'price' => $price,
                'qty_approved' => $approved ? $qty : 0,
                'price_approved' => $price,
                'work_type' => $workType,
                'stage' => $stage,
                'status' => $status,
                'bom_status' => $cancelled ? 'NO' : 'OK',
                'mrp_type' => 'M0'.(($index % 3) + 1),
                'rif' => 'R0'.(($index % 3) + 1),
                'drawing' => $index % 2 === 0 ? 'Drawing_Fab_'.($index + 1).'.dwg' : '',
                'plant_section' => $plant === 'Power Plant' ? '4310' : '430'.($index % 5 + 1),
                'program' => 'FAB-'.$year.' '.$shortText,
                'equipment_id' => 'EQ-FAB-'.(7100 + $index),
                'qty_bom' => $qty,
                'uom_bom' => $uom,
                'lifetime' => 12,
                'usage_plan' => 'Q'.(($index % 4) + 1).' '.$year,
                'order' => 'ORD-FAB-'.(4100 + $index),
                'reservation' => 'RES-FAB-'.str_pad((string) (10 + $index), 4, '0', STR_PAD_LEFT),
                'mat_group' => 'MG-FAB-0'.(($index % 4) + 1),
                'po_ref' => 'PO-FAB-'.(55100 + $index),
                'po_date' => '2026-02-14',
                'pic' => $evaluators[$index % count($evaluators)],
                'evaluation_note' => $cancelled
                    ? 'Ajuan fabrikasi dibatalkan karena penyesuaian lingkup overhaul.'
                    : 'Spesifikasi plat dan gambar kerja fabrikasi telah diverifikasi tim workshop '.$plant.'.',
                'long_text' => $shortText.'. Fabrikasi mengacu pada gambar kerja resmi dan standar pengelasan PT Semen Tonasa.',
                'notes' => $index < 3 ? self::seedNotes($index) : [],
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
            ['id' => 'seed-1', 'date' => '2026-10-20', 'status' => 'Selesai', 'text' => 'Drawing plat dinding MBF EP/DC Tonasa 5 sudah disetujui dan siap masuk tahap cutting.'],
            ['id' => 'seed-2', 'date' => '2026-10-21', 'status' => 'In Progress', 'text' => 'Konfirmasi ketersediaan plat wear 500HB di gudang material untuk kebutuhan Crusher.'],
            ['id' => 'seed-3', 'date' => '2026-10-22', 'status' => 'Penting', 'text' => 'Prioritaskan penyelesaian jasa fabrikasi housing bearing sebelum window overhaul dimulai.'],
        ];

        return $index === 0 ? $all : [$all[min($index, 2)]];
    }
}
