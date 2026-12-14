<?php

namespace App\Support\Schedule\Capex;

/**
 * Data dummy untuk tampilan Rencana Kerja Capex (frontend saja).
 * Modul ini sengaja terpisah dari Rencana Kerja Barang dan Jasa agar mudah dirawat.
 * Ganti isi make() dengan data dari database saat backend siap; bentuk array dipakai langsung oleh
 * view modules.schedule.capex.* dan public/assets/js/schedule/capex/schedule.js.
 */
class PageData
{
    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_PENDING = 'Pending';

    public const STATUS_CANCELLED = 'Batal';

    public const PROCUREMENT_PROCESSES = [
        'Tender',
        'Kontrak Rebricking',
        'Kontrak Area',
        'Kontrak Hydraulic',
        'Kontrak Lining',
        'Kontrak Penyambungan',
        'Penunjukan Langsung',
        'Pengadaan Langsung',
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
            'processes' => self::PROCUREMENT_PROCESSES,
            'budgets' => self::budgets(),
            'importantNotes' => [
                [
                    'id' => 'sc-info-1',
                    'date' => '2026-11-21',
                    'status' => 'Penting',
                    'text' => 'Verifikasi spesifikasi teknis, status BOM, dan drawing untuk setiap item Capex sebelum proses pengadaan.',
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
            ['SEKSI PEMELIHARAAN MESIN FM 4/5', 'Tonasa 5', 8500000000],
            ['SEKSI PEMELIHARAAN KCM 4/5', 'Tonasa 4', 4200000000],
            ['SEKSI PEMELIHARAAN RM 4/5', 'Tonasa 4', 2800000000],
            ['SEKSI PEMELIHARAAN EP/DC', 'Tonasa 4', 1950000000],
            ['SEKSI PEMELIHARAAN LISTRIK PABRIK 4', 'Tonasa 4', 2400000000],
            ['SEKSI OPERASI RKC 4', 'Tonasa 4', 1650000000],
            ['SEKSI PEMELIHARAAN RKC 4/5', 'Tonasa 5', 2250000000],
            ['SEKSI OPERASI FM 2/3', 'Tonasa 5', 950000000],
            ['SEKSI PEMELIHARAAN MESIN KILN 5', 'Tonasa 5', 3600000000],
            ['SEKSI PEMELIHARAAN FM 2/3', 'Tonasa 2', 1800000000],
            ['SEKSI OPERASI FM 4', 'Tonasa 2', 1250000000],
            ['SEKSI OPERASI CRUSHER', 'Tonasa 3', 2100000000],
            ['SEKSI PEMELIHARAAN MESIN KILN 3', 'Tonasa 3', 1900000000],
            ['SEKSI PEMELIHARAAN TURBIN', 'Power Plant', 3100000000],
            ['SEKSI PEMELIHARAAN LISTRIK PLTU', 'Power Plant', 1550000000],
        ];

        $plansByYear = [
            2026 => $plans2026,
            2027 => [
                ['SEKSI PEMELIHARAAN MESIN FM 4/5', 'Tonasa 5', 9100000000],
                ['SEKSI PEMELIHARAAN KCM 4/5', 'Tonasa 4', 4500000000],
                ['SEKSI PEMELIHARAAN RM 4/5', 'Tonasa 4', 3000000000],
                ['SEKSI PEMELIHARAAN EP/DC', 'Tonasa 4', 2150000000],
                ['SEKSI PEMELIHARAAN FM 2/3', 'Tonasa 2', 1950000000],
                ['SEKSI OPERASI CRUSHER', 'Tonasa 3', 2300000000],
                ['SEKSI PEMELIHARAAN TURBIN', 'Power Plant', 3400000000],
            ],
        ];

        $budgets = [];
        foreach ($plansByYear as $year => $items) {
            foreach ($items as $index => [$unit, $plant, $amount]) {
                $budgets[] = [
                    'id' => "sc-pagu-{$year}-{$index}",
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
        // [plant, unit kerja, MRP, no. material, short text, qty, uom, harga satuan, BOM, drawing, RIF, judul project, proses pengadaan]
        $base = [
            ['Tonasa 4', 'SEKSI PEMELIHARAAN EP/DC', 'M01', '1000293841', 'BEARING BALL 6205 C3 SKF', 24, 'PCE', 12500000, 'OK', true, 'R01', 'ST-4 REPLACE BEARING BALL EP 4', 'Tender'],
            ['Tonasa 5', 'SEKSI OPERASI FM 2/3', 'M02', '1000293845', 'OIL SEAL 45x62x8 NBR HEAVY DUTY', 10, 'PCE', 18500000, 'NO', false, 'R02', 'ST-5 REPLACE OIL SEAL FM 5', 'Pengadaan Langsung'],
            ['Tonasa 2', 'SEKSI OPERASI FM 4', 'M01', '1000301120', 'FIREBRICKS TYPE AL-60 HIGH ALUMINA', 500, 'PCS', 1450000, 'OK', true, 'R01', 'ST-2 REPLACE FIREBRICKS KILN 2', 'Kontrak Rebricking'],
            ['Tonasa 3', 'SEKSI PEMELIHARAAN MESIN KILN 3', 'M03', '1000305582', 'CASTABLE DENSE C-16 SUPER', 120, 'BAG', 6200000, 'NO', false, 'R03', 'ST-3 REPAIR CASTABLE COOLER 3', 'Kontrak Rebricking'],
            ['Power Plant', 'SEKSI PEMELIHARAAN TURBIN', 'M01', '1000312009', 'ANCHOR V-TYPE STAINLESS STEEL 310', 1500, 'PCS', 985000, 'OK', true, 'R01', 'PP REPLACE ANCHOR BOILER UNIT 2', 'Tender'],
            ['Tonasa 5', 'SEKSI PEMELIHARAAN RKC 4/5', 'M02', '1000318742', 'V-BELT B-85 GATES SUPER HC SET', 16, 'PCE', 42500000, 'OK', true, 'R02', 'ST-5 REPLACE V-BELT FAN RKC 5', 'Kontrak Area'],
            ['Tonasa 4', 'SEKSI PEMELIHARAAN LISTRIK PABRIK 4', 'M01', '1000320011', 'CABLE NYY 4x16 MM2 0,6/1KV ARMORED', 250, 'MTR', 4100000, 'NO', false, 'R01', 'ST-4 REPLACE CABLE MOTOR KILN 4', 'Tender'],
            ['Tonasa 3', 'SEKSI OPERASI CRUSHER', 'M02', '1000324490', 'HAMMER FOR LIMESTONE CRUSHER 80D160 TK520', 40, 'EA', 31000000, 'OK', true, 'R02', 'ST-3 REPLACE PART CRUSHER T3 LC 321.CR01', 'Tender'],
            ['Tonasa 4', 'SEKSI OPERASI RKC 4', 'M01', '1000326017', 'BEARING SPHERICAL ROLLER 22320 CC', 8, 'PCE', 92500000, 'OK', true, 'R01', 'ST-4 REPLACE BEARING ROLLER RKC 4', 'Kontrak Hydraulic'],
            ['Tonasa 5', 'SEKSI PEMELIHARAAN MESIN FM 4/5', 'M02', '1000327754', 'MECHANICAL SEAL SIZE 65 MM CARTRIDGE', 6, 'SET', 385000000, 'NO', false, 'R02', 'ST-5 REPLACE MECHANICAL SEAL FM 4/5', 'Kontrak Area'],
            ['Tonasa 2', 'SEKSI PEMELIHARAAN FM 2/3', 'M01', '1000329903', 'GRINDING BALL DIAMETER 30 MM HIGH CHROME', 20, 'TON', 43000000, 'OK', true, 'R01', 'ST-2 REPLACE GRINDING MEDIA FM 2/3', 'Tender'],
            ['Power Plant', 'SEKSI PEMELIHARAAN LISTRIK PLTU', 'M03', '1000331266', 'CONTACTOR 3 POLE 80 A 220 V PANEL', 20, 'PCE', 39500000, 'OK', false, 'R03', 'PP UPGRADE PANEL CONTACTOR PLTU', 'Penunjukan Langsung'],
            ['Tonasa 5', 'SEKSI PEMELIHARAAN MESIN KILN 5', 'M02', '1000333470', 'CASTABLE LOW CEMENT 1700 C KILN', 300, 'BAG', 6900000, 'OK', true, 'R02', 'ST-5 REBRICKING KILN BURNER ZONE', 'Kontrak Rebricking'],
            ['Tonasa 4', 'SEKSI PEMELIHARAAN KCM 4/5', 'M01', '1000335126', 'BELT BUCKET ELEVATOR 1450MM T200 BEUMER', 2, 'UNIT', 1450000000, 'OK', true, 'R01', 'ST-4 REPLACE BELT BUCKET ELEVATOR KCM 4/5', 'Kontrak Penyambungan'],
            ['Tonasa 4', 'SEKSI PEMELIHARAAN RM 4/5', 'M02', '1000336859', 'GRINDING ROLLER TIRE RM 421 HARDFACING', 2, 'UNIT', 1120000000, 'OK', true, 'R02', 'ST-4 REPLACE ROLLER TIRE RM 4/5', 'Kontrak Lining'],
        ];

        $statuses = [
            self::STATUS_APPROVED, self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED,
            self::STATUS_APPROVED, self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_CANCELLED,
            self::STATUS_APPROVED, self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_APPROVED,
            self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_APPROVED, self::STATUS_PENDING, self::STATUS_APPROVED,
            self::STATUS_CANCELLED, self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_PENDING,
            self::STATUS_APPROVED, self::STATUS_APPROVED, self::STATUS_CANCELLED, self::STATUS_PENDING,
        ];
        $evaluators = ['Rahmat A.', 'Sari W.', 'Budi S.', 'Amir F.'];

        $rows = [];
        foreach ($statuses as $index => $status) {
            [$plant, $unit, $mrp, $materialNo, $shortText, $qty, $uom, $price, $bom, $hasDrawing, $rif, $project, $process] = $base[$index % count($base)];
            $variant = intdiv($index, count($base));
            if ($variant > 0) {
                $materialNo = (string) ((int) $materialNo + 17 * $variant + $index);
            }
            $cancelled = $status === self::STATUS_CANCELLED;
            $approved = $status === self::STATUS_APPROVED;
            $year = $index < 24 ? 2026 : 2027;

            $rows[] = [
                'id' => 'sc-'.($index + 1),
                'year' => $year,
                'plant' => $plant,
                'unit' => $unit,
                'project' => $project,
                'status' => $status,
                'process' => $cancelled ? 'Dibatalkan' : $process,
                'bom_status' => $cancelled ? 'NO' : $bom,
                'mrp_type' => $mrp,
                'material_no' => $materialNo,
                'short_text' => $shortText,
                'qty' => $qty,
                'uom' => $uom,
                'price' => $price,
                'qty_approved' => $approved ? $qty : 0,
                'price_approved' => $price,
                'drawing' => $hasDrawing ? 'Drawing_Capex_v'.(($index % 3) + 1).'.pdf' : '',
                'rif' => $rif,
                'plant_section' => $plant === 'Power Plant' ? '4310' : '430'.substr($plant, -1),
                'functional_location' => 'ST-43'.($plant === 'Power Plant' ? '10' : substr($plant, -1)).'-CPX-'.(401 + $index),
                'equipment_id' => 'EQ-T'.($plant === 'Power Plant' ? 'P' : substr($plant, -1)).'-'.(9982 + $index),
                'qty_bom' => $qty,
                'uom_bom' => $uom,
                'lifetime' => 12,
                'usage_plan' => 'Q'.(($index % 4) + 1).' '.$year,
                'notification' => 'NOT-'.(8810 + $index),
                'order' => 'ORD-'.(9921 + $index),
                'reservation' => 'RES-'.str_pad((string) (12 + $index), 4, '0', STR_PAD_LEFT),
                'mat_group' => 'MG-0'.(($index % 5) + 1),
                'long_text' => $shortText.'. Spesifikasi mengikuti standar pabrikan dan hasil evaluasi Tim Overhaul untuk kebutuhan Capex tahun '.$year.'.',
                'delivery' => ($index % 4) + 2,
                'warranty' => 12,
                'warranty_type' => 'Pabrikan',
                'coo' => 'Certificate of Origin (COO)',
                'link' => 'https://vendor.co.id/capex/'.($index + 1),
                'po_ref' => 'PO-2025-'.(881902 + $index),
                'po_date' => '2025-01-12',
                'evaluation_note' => $cancelled
                    ? 'Ajuan dibatalkan berdasarkan hasil evaluasi efisiensi anggaran dan ketersediaan stok.'
                    : 'Spesifikasi teknis sesuai kajian awal dan standar pabrikan '.$plant.'.',
                'pic' => $evaluators[$index % count($evaluators)],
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
            ['id' => 'seed-1', 'date' => '2026-10-20', 'status' => 'Selesai', 'text' => 'Evaluasi spesifikasi Bearing Ball 6205 C3 SKF Tonasa 4, status BOM OK dan disetujui untuk pembelian Q3 2026.'],
            ['id' => 'seed-2', 'date' => '2026-10-21', 'status' => 'In Progress', 'text' => 'Koordinasi vendor pengadaan material Oil Seal Tonasa 5, menunggu konfirmasi ketersediaan stok dan jadwal pengiriman.'],
            ['id' => 'seed-3', 'date' => '2026-10-22', 'status' => 'Penting', 'text' => 'Audit pembatalan item Capex (Batal) karena efisiensi anggaran dan penyesuaian lingkup overhaul.'],
        ];

        return $index === 0 ? $all : [$all[min($index, 2)]];
    }
}
