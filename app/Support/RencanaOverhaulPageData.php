<?php

namespace App\Support;

/**
 * Data contoh awal Rencana Overhaul & Pengadaan.
 *
 * Sejak data disimpan di database, kelas ini hanya dipakai OverhaulPlanningSeeder
 * sebagai isi awal. Halaman membaca data dari OverhaulPlanningService::state().
 */
class RencanaOverhaulPageData
{
    public static function make(): array
    {
        $mainArea = 'Kiln, Coal Mill, Raw Mill & Crusher';
        $standardPlan = [16, 16, 22.5, 16, 16, 22.5, 16, 16];

        return [
            'overhaul' => [
                // Pabrik, area, awal rencana 2027, durasi rencana, awal/akhir aktual 2027, durasi kalender 2026.
                ['Tonasa 5', $mainArea, '2027-03-22', 28, '2027-03-22', '2027-05-09', 18, 21.95, $standardPlan],
                ['Tonasa 5', 'Finish Mill 552', '2027-03-22', 16, null, null, 15, 22.34, $standardPlan],
                ['Tonasa 5', 'Finish Mill 553', '2027-03-22', 20, null, null, 15, 16, $standardPlan],
                ['Tonasa 4', $mainArea, '2027-05-25', 28, null, null, 19, 16, $standardPlan],
                ['Tonasa 4', 'Finish Mill 419', '2027-05-25', 19, '2027-05-25', '2027-06-12', 24, 24.5, $standardPlan],
                ['Tonasa 4', 'Finish Mill 420', '2027-06-01', 25, null, null, 15, 20, $standardPlan],
                ['Tonasa 2', 'Finish Mill 2', '2027-07-01', 16, null, null, 24, 15, $standardPlan],
                ['Tonasa 3', 'Finish Mill 3', '2027-02-01', 16, null, null, 24, 15, $standardPlan],
                ['Power Plant', 'BTG C', '2027-03-22', 28, null, null, 18, 21.95, [16, null, 22.5, null, 16, null, 16, null]],
                ['Power Plant', 'BTG D', '2027-05-25', 28, null, null, null, null, [null, 16, null, 16, null, 22.5, null, 16]],
            ],
            'barang' => [
                ['Perencanaan & persetujuan anggaran', 'OVH', '2026-10-19', '2026-10-25', '2026-10-19', '2026-11-04'],
                ['Rapat koordinasi rencana pengajuan anggaran', 'OVH', '2026-10-19', '2026-10-25', '2026-10-19', '2026-10-25'],
                ['Buat list ajuan, notifikasi, order dan kelengkapan dokumen', 'USER', '2026-10-26', '2026-11-23', '2026-10-26'],
                ['Rekap ajuan, evaluasi & BA persetujuan ajuan', 'OVH', '2026-11-23', '2026-12-15'],
                ['Kirim list ajuan disetujui ke PSC', 'OVH', '2026-12-01', '2026-12-15'],
                ['Evaluasi & cek kelengkapan', 'PSC', '2026-12-15', '2027-01-13'],
                ['FGD & persetujuan anggaran', 'PSC', '2027-01-01', '2027-01-15'],
                ['Kirim list ajuan ke IC', 'IC', '2027-01-27', '2027-01-31'],
                ['Evaluasi & BA persetujuan', 'IC', '2027-02-01', '2027-03-31'],
                ['Buat dokumen tender, PPP, PPK, IKPP, create PR & dll.', 'IC', '2027-04-01', '2027-06-30'],
                ['Kirim dokumen ke pengadaan', 'IC', '2027-05-01', '2027-08-30'],
                ['Proses pengadaan (tender – PO)', 'PENGADAAN', '2027-06-01', '2027-11-30'],
                ['Pengiriman', 'PENGADAAN', '2027-08-01', '2028-03-27'],
                ['Siap di gudang', 'PENGADAAN', '2028-01-01', '2028-05-29'],
            ],
            'jasa' => [
                ['Rapat koordinasi pengajuan jasa overhaul', 'OVH', '2027-06-01', '2027-06-01', '2027-06-01'],
                ['Buat list ajuan, jasa & kelengkapan dokumen', 'OVH', '2027-06-02', '2027-07-31'],
                ['Rekap evaluasi ajuan & BA', 'OVH', '2027-07-01', '2027-08-31'],
                ['Buat dokumen, review dan persetujuan dokumen tender', 'OVH', '2027-08-01', '2027-09-30'],
                ['Kirim dokumen tender ke pengadaan', 'OVH', '2027-09-01', '2027-10-31'],
                ['Proses pengadaan (tender – pengumuman pemenang)', 'OVH', '2027-10-01', '2027-12-31'],
                ['Kontrak & persetujuan', 'OVH', '2027-12-01', '2028-01-31'],
                ['Siap', 'OVH', '2028-01-01', '2028-02-29'],
                ['Buat HPP & persetujuan', 'OVH', '2027-11-01', '2027-12-31'],
                ['Buat PO & koordinasi dengan vendor', 'OVH', '2027-12-31', '2028-01-15'],
                ['Kick off meeting vendor', 'OVH', '2028-01-22', '2028-01-22'],
                ['Check up', 'OVH', '2028-01-23', '2028-02-29'],
                ['Safety induction', 'OVH', '2028-02-01', '2028-03-15'],
                ['Mobilisasi vendor & persiapan lapangan', 'OVH', '2028-02-29', '2028-03-15'],
                ['Pelaksanaan pekerjaan jasa overhaul', 'OVH', '2028-02-01', '2028-06-30'],
            ],
            'notes' => [
                ['2026-10-27', 'Jadwal overhaul Finish Mill 2 dimajukan menyesuaikan RKAP Produksi.'],
                ['2026-10-27', 'Overhaul Tonasa 4 (pemotongan shell kiln) tetap direncanakan tahun 2027, agar dilakukan revisi hari overhaul.'],
                ['2026-11-03', 'Perbaikan pondasi maindrive utara dan selatan dibatalkan karena akan menambah durasi overhaul Tonasa 4 melebihi 28 hari.'],
            ],
            'programs' => [
                'Kiln' => ['Penggantian BTA 86 Meter', 'Penggantian lifering/tyre pondasi 2', 'Penggantian ducting TAD'],
                'Coal Mill' => ['Penggantian bag filter coal mill'],
                'Raw Mill' => ['Pengelasan tabel', 'Penggantian grinding table RM 5', 'Penggantian grinding roller RM 5'],
                'Crusher' => ['Penggantian hammer crusher'],
            ],
        ];
    }
}
