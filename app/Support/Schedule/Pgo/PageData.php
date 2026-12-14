<?php

namespace App\Support\Schedule\Pgo;

/**
 * Data dummy untuk tampilan Rencana Kerja PGO (frontend saja).
 * Modul ini sengaja terpisah dari submenu Rencana Kerja lainnya agar mudah dirawat.
 * Ganti isi make() dengan data dari database saat backend siap; bentuk array dipakai langsung oleh
 * view modules.schedule.pgo.* dan public/assets/js/schedule/pgo/schedule.js.
 */
class PageData
{
    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_PENDING = 'Pending';

    public const STATUS_CANCELLED = 'Batal';

    public const STAGES = ['Tahap 2', 'Tahap 1', 'Fire bricks', 'Castable', 'Anchor'];

    /**
     * @return array<string, mixed>
     */
    public static function make(): array
    {
        return [
            'updatedAt' => '12/11/2026, 13:40',
            'years' => [2026, 2027, 2025],
            'plants' => ['Tonasa 2', 'Tonasa 3', 'Tonasa 4', 'Tonasa 5', 'Power Plant'],
            'stages' => self::STAGES,
            'budgets' => self::budgets(),
            'importantNotes' => [
                [
                    'id' => 'sp-info-1',
                    'date' => '2026-11-21',
                    'status' => 'Penting',
                    'text' => 'Sinkronkan kebutuhan material dan pekerjaan PGO lintas tahap agar tidak terjadi duplikasi pengadaan.',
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
            ['SEKSI PEMELIHARAAN MESIN FM 4/5', 'Tonasa 5', 6800000000],
            ['SEKSI OPERASI KILN 5', 'Tonasa 5', 4200000000],
            ['SEKSI PEMELIHARAAN RKC 4/5', 'Tonasa 5', 3100000000],
            ['SEKSI PEMELIHARAAN KCM 4/5', 'Tonasa 4', 5400000000],
            ['SEKSI PEMELIHARAAN RM 4/5', 'Tonasa 4', 3900000000],
            ['SEKSI OPERASI RKC 4', 'Tonasa 4', 2400000000],
            ['SEKSI PEMELIHARAAN LISTRIK PABRIK 4', 'Tonasa 4', 1850000000],
            ['SEKSI PEMELIHARAAN FM 2/3', 'Tonasa 2', 2600000000],
            ['SEKSI PEMELIHARAAN EP/DC', 'Tonasa 2', 1450000000],
            ['SEKSI PEMELIHARAAN MESIN RKC 3', 'Tonasa 3', 2800000000],
            ['SEKSI BENGKEL MESIN', 'Tonasa 3', 1100000000],
            ['SEKSI PEMELIHARAAN BOILER', 'Power Plant', 3600000000],
            ['SEKSI PEMELIHARAAN TURBIN', 'Power Plant', 2900000000],
        ];

        $plansByYear = [
            2026 => $plans2026,
            2027 => [
                ['SEKSI PEMELIHARAAN MESIN FM 4/5', 'Tonasa 5', 7200000000],
                ['SEKSI PEMELIHARAAN KCM 4/5', 'Tonasa 4', 5800000000],
                ['SEKSI PEMELIHARAAN FM 2/3', 'Tonasa 2', 2900000000],
                ['SEKSI PEMELIHARAAN MESIN RKC 3', 'Tonasa 3', 3000000000],
                ['SEKSI PEMELIHARAAN BOILER', 'Power Plant', 3850000000],
            ],
        ];

        $budgets = [];
        foreach ($plansByYear as $year => $items) {
            foreach ($items as $index => [$unit, $plant, $amount]) {
                $budgets[] = [
                    'id' => "sp-pagu-{$year}-{$index}",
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
        // [plant, unit kerja, notifikasi, no. material, short text, qty, uom, harga satuan, tahap]
        $base = [
            ['Tonasa 5', 'SEKSI PEMELIHARAAN MESIN FM 4/5', '4000018211', '6100024101', 'PGO REPLACE DIAPHRAGM LINER & GRATE PLATE FM 5', 4, 'SET', 620000000, 'Tahap 1'],
            ['Tonasa 5', 'SEKSI OPERASI KILN 5', '4000018212', '6100024102', 'FIREBRICKS MAGNESIA SPINEL BURNING ZONE KILN 5', 1800, 'PCS', 980000, 'Fire bricks'],
            ['Tonasa 5', 'SEKSI PEMELIHARAAN RKC 4/5', '4000018213', '6100024103', 'CASTABLE LOW CEMENT 1700 C CYCLONE PREHEATER', 420, 'BAG', 3600000, 'Castable'],
            ['Tonasa 4', 'SEKSI PEMELIHARAAN KCM 4/5', '4000018214', '6100024104', 'PGO OVERHAUL BUCKET ELEVATOR CHAIN & SPROCKET', 2, 'SET', 1350000000, 'Tahap 2'],
            ['Tonasa 4', 'SEKSI PEMELIHARAAN RM 4/5', '4000018215', '6100024105', 'PGO REPLACE ROLLER TIRE & TABLE LINER RM 421', 2, 'UNIT', 1480000000, 'Tahap 1'],
            ['Tonasa 4', 'SEKSI OPERASI RKC 4', '4000018216', '6100024106', 'ANCHOR V-TYPE STAINLESS STEEL 310 PREHEATER 4', 2400, 'PCS', 390000, 'Anchor'],
            ['Tonasa 4', 'SEKSI PEMELIHARAAN LISTRIK PABRIK 4', '4000018217', '6100024107', 'PGO PREVENTIVE OVERHAUL MOTOR ID FAN 6,6 KV', 1, 'LOT', 980000000, 'Tahap 2'],
            ['Tonasa 2', 'SEKSI PEMELIHARAAN FM 2/3', '4000018218', '6100024108', 'PGO REPLACE BALL CHARGE & SHELL LINER FM 2', 3, 'SET', 540000000, 'Tahap 1'],
            ['Tonasa 2', 'SEKSI PEMELIHARAAN EP/DC', '4000018219', '6100024109', 'PGO REPLACE COLLECTING PLATE & RAPPING SHAFT EP', 18, 'EA', 52000000, 'Tahap 2'],
            ['Tonasa 3', 'SEKSI PEMELIHARAAN MESIN RKC 3', '4000018220', '6100024110', 'FIREBRICKS HIGH ALUMINA AL-70 TRANSITION ZONE', 1200, 'PCS', 820000, 'Fire bricks'],
            ['Tonasa 3', 'SEKSI BENGKEL MESIN', '4000018221', '6100024111', 'PGO REKONDISI PINION GEAR & SHAFT COOLER 3', 2, 'UNIT', 340000000, 'Tahap 2'],
            ['Power Plant', 'SEKSI PEMELIHARAAN BOILER', '4000018222', '6100024112', 'CASTABLE REFRACTORY BOILER FURNACE UNIT 2', 360, 'BAG', 4900000, 'Castable'],
            ['Power Plant', 'SEKSI PEMELIHARAAN TURBIN', '4000018223', '6100024113', 'ANCHOR HEAT RESISTANT ALLOY SUPERHEATER BOILER', 1600, 'PCS', 440000, 'Anchor'],
        ];

        $statuses = [
            self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_PENDING,
            self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED,
            self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED,
            self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED,
            self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_CANCELLED,
            self::STATUS_APPROVED, self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_APPROVED,
        ];
        $evaluators = ['Rahmat A.', 'Sari W.', 'Budi S.', 'Amir F.'];

        $rows = [];
        foreach ($statuses as $index => $status) {
            [$plant, $unit, $notification, $materialNo, $shortText, $qty, $uom, $price, $stage] = $base[$index % count($base)];
            $variant = intdiv($index, count($base));
            if ($variant > 0) {
                $notification = (string) ((int) $notification + 200 * $variant + $index);
                $materialNo = (string) ((int) $materialNo + 31 * $variant + $index);
            }
            $cancelled = $status === self::STATUS_CANCELLED;
            $approved = $status === self::STATUS_APPROVED;
            $year = $index < 19 ? 2026 : 2027;

            $rows[] = [
                'id' => 'sp-'.($index + 1),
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
                'stage' => $stage,
                'status' => $status,
                'bom_status' => $cancelled ? 'NO' : 'OK',
                'mrp_type' => 'M0'.(($index % 3) + 1),
                'plant_section' => $plant === 'Power Plant' ? '4310' : '430'.substr($plant, -1),
                'functional_location' => 'ST-43'.($plant === 'Power Plant' ? '10' : substr($plant, -1)).'-PGO-'.(301 + $index),
                'equipment_id' => 'EQ-PGO-'.(6100 + $index),
                'program' => 'PGO-'.$year.' '.$shortText,
                'order' => 'ORD-PGO-'.(5200 + $index),
                'reservation' => 'RES-PGO-'.str_pad((string) (10 + $index), 4, '0', STR_PAD_LEFT),
                'po_ref' => 'PO-PGO-'.(77100 + $index),
                'po_date' => '2026-01-20',
                'usage_plan' => 'Q'.(($index % 4) + 1).' '.$year,
                'drawing' => $index % 2 === 0 ? 'Drawing_PGO_'.($index + 1).'.pdf' : '',
                'pic' => $evaluators[$index % count($evaluators)],
                'evaluation_note' => $cancelled
                    ? 'Ajuan PGO dibatalkan setelah evaluasi ulang ketersediaan stok dan prioritas jadwal.'
                    : 'Lingkup pekerjaan dan kebutuhan PGO sesuai dengan jadwal overhaul '.$plant.'.',
                'long_text' => $shortText.'. Pengendalian jadwal dan kualitas eksekusi dilakukan langsung oleh Tim PGO & Overhaul.',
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
            ['id' => 'seed-1', 'date' => '2026-10-20', 'status' => 'Selesai', 'text' => 'Kebutuhan firebricks Kiln 5 tahap 1 sudah dikunci dan masuk proses verifikasi gudang.'],
            ['id' => 'seed-2', 'date' => '2026-10-21', 'status' => 'In Progress', 'text' => 'Koordinasi penjadwalan tenaga kerja PGO untuk pemasangan castable Preheater Tonasa 4.'],
            ['id' => 'seed-3', 'date' => '2026-10-22', 'status' => 'Penting', 'text' => 'Pastikan anchor SS310 tersedia minimal 2 minggu sebelum shutdown Kiln dimulai.'],
        ];

        return $index === 0 ? $all : [$all[min($index, 2)]];
    }
}
