<?php

namespace App\Support\Schedule\NotulensiRapat;

/**
 * Data dummy untuk tampilan Rencana Kerja Notulensi Rapat / MOM (frontend saja).
 * Modul ini sengaja terpisah dari submenu Rencana Kerja lainnya agar mudah dirawat.
 * Ganti isi make() dengan data dari database saat backend siap; bentuk array dipakai langsung oleh
 * view modules.schedule.notulensi-rapat.* dan public/assets/js/schedule/notulensi-rapat/schedule.js.
 */
class PageData
{
    /**
     * @return array<string, mixed>
     */
    public static function make(): array
    {
        return [
            'updatedAt' => '12/11/2026, 13:40',
            'years' => [2026, 2027, 2025],
            'plants' => ['Tonasa 5', 'Tonasa 4', 'Tonasa 3', 'Tonasa 2', 'Power Plant'],
            'defaultHse' => self::defaultHse(),
            'meetings' => self::meetings(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function defaultHse(): array
    {
        return [
            'Unit Kerja dan Vendor wajib menaati semua aturan K3 yang berlaku di PT. Semen Tonasa.',
            'Sebelum melakukan pekerjaan Unit Kerja & Pihak Vendor wajib membuat izin kerja dan job safety analisis sebelum melaksanakan pekerjaan.',
            'Setiap pekerjaan baik Karyawan, Outsourcing dan tenaga kerja pihak ketiga wajib menggunakan APD standar sesuai dengan aturan yang berlaku di PT Semen Tonasa.',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function meetings(): array
    {
        $standardItems = [
            [
                'deskripsi' => 'Kendala Pekerjaan',
                'masalah' => "1. Crane 90 Ton belum ready\n2. Spare part belum ready",
                'tindak_lanjut' => "1. Percepatan kedatangan crane 90 Ton\n2. Percepatan kedatangan barang",
                'note' => "• Koordinasi dengan team pengendali untuk percepatan kedatangan crane.\n• Pastikan semua dokumen syarat operasi dan izin K3 sudah terpenuhi.",
                'pic' => "Unit Kerja\nOVH",
            ],
            [
                'deskripsi' => 'Pekerjaan Tambahan',
                'masalah' => '1. Bearing ID Fan Rusak.',
                'tindak_lanjut' => "1. Penggantian Bearing Fan.\n2. Butuh tambahan Jasa pekerjaan Rp. 50.000.000.",
                'note' => "• Lama penggantian 3 hari\n• Pekerjaan tidak menambah hari overhaul.\n• Penambahan biaya butuh persetujuan dari GM atau PIC Proyek.\n• Unit kerja segera membuat notifikasi dan HPP untuk proses pengadaan.\n• Unit PNS membuat dokumen (HPP dan BOQ) untuk proses pengadaan.\n• Unit MPE agar menyediakan budget untuk proses PO.\n• Unit SPO agar segera membuat PO dan dikonfirmasi ke pihak vendor untuk proses izin K3 dan lain-lain.",
                'pic' => "Mekanik KCM 5\nPNS\nMPE\nSPO\nOVH",
            ],
            [
                'deskripsi' => 'Tambahan Spare Part',
                'masalah' => '1. Bearing ID Fan Rusak, stock bearing belum tersedia',
                'tindak_lanjut' => "1. Percepatan pengadaan bearing sebanyak 2 EA.\n2. Estimasi biaya Rp. 30.000.000,00",
                'note' => "• Stock bearing ready Makassar\n• Lama pengiriman 2 hari setelah diterbitkan PO.\n• Unit kerja segera membuat notifikasi permintaan.\n• Unit PNS agar segera dibuatkan order permintaan dan dikonfirmasi ke PSC.\n• Unit PNS agar segera berkoordinasi dengan IC atau Gudang untuk percepatan PO.",
                'pic' => "Unit Kerja\nPNS\nPSC",
            ],
        ];

        $seeds = [
            ['Tonasa 5', 2026, '2026-10-19', '16:00', '16:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 5', 'Rapat Koordinasi Overhaul', 'Ruang Rapat CCR Lantai 2', 'Sonal Pilo, S.ST', 'Suaib', ['Progres Overhaul', 'Hal-hal urgent lainnya']],
            ['Tonasa 5', 2026, '2026-10-20', '16:00', '16:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 5', 'Rapat Koordinasi Overhaul', 'Ruang Rapat CCR Lantai 2', 'Sonal Pilo, S.ST', 'Suaib', ['Progres Overhaul', 'Hal-hal urgent lainnya']],
            ['Tonasa 5', 2026, '2026-10-21', '16:00', '16:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 5', 'Rapat Koordinasi Overhaul', 'Ruang Rapat CCR Lantai 2', 'Sonal Pilo, S.ST', 'Suaib', ['Progres Overhaul', 'Hal-hal urgent lainnya']],
            ['Tonasa 5', 2026, '2026-10-22', '16:00', '16:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 5', 'Rapat Koordinasi Overhaul', 'Ruang Rapat CCR Lantai 2', 'Sonal Pilo, S.ST', 'Suaib', ['Progres Overhaul', 'Hal-hal urgent lainnya']],
            ['Tonasa 5', 2026, '2026-10-23', '16:00', '16:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 5', 'Rapat Koordinasi Overhaul', 'Ruang Rapat CCR Lantai 2', 'Sonal Pilo, S.ST', 'Suaib', ['Progres Overhaul', 'Hal-hal urgent lainnya']],
            ['Tonasa 4', 2026, '2026-10-15', '15:00', '15:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 4', 'Rapat Koordinasi Overhaul', 'Ruang Rapat Kiln 4', 'Rahmat A., S.T', 'Budi Santoso', ['Kesiapan Material & Jasa', 'Evaluasi Jalur Kritis Kiln 4']],
            ['Tonasa 3', 2026, '2026-10-12', '14:00', '14:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 3', 'Rapat Koordinasi Overhaul', 'Ruang Rapat Workshop', 'Amir F., S.T', 'Sari W.', ['Progress Fabrikasi Plat', 'Kesiapan Tenaga Kerja']],
            ['Tonasa 2', 2026, '2026-10-08', '10:00', '10:00 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL TONASA 2', 'Rapat Koordinasi Overhaul', 'Ruang Rapat FM 2/3', 'Hendra K., S.T', 'Sari W.', ['Inspeksi Finish Mill 2', 'Verifikasi Spare Part Gudang']],
            ['Power Plant', 2026, '2026-10-05', '09:30', '09:30 Wita - Selesai', 'RAPAT KOORDINASI OVERHAUL POWER PLANT', 'Rapat Koordinasi Overhaul', 'Ruang Rapat PLTU', 'Irwan S., S.T', 'Suaib', ['Kesiapan Overhaul Turbin Unit 2', 'Izin Kerja & K3 Vendor']],
            ['Tonasa 5', 2027, '2027-01-18', '16:00', '16:00 Wita - Selesai', 'RAPAT KICK OFF OVERHAUL TONASA 5 2027', 'Rapat Kick Off Overhaul', 'Ruang Rapat CCR Lantai 2', 'Sonal Pilo, S.ST', 'Suaib', ['Penetapan Jadwal Overhaul 2027', 'Finalisasi Daftar Ajuan Kritis']],
        ];

        return array_map(static function (array $seed, int $index) use ($standardItems): array {
            [$plant, $year, $date, $timeStart, $timeLabel, $title, $description, $location, $leader, $secretary, $agenda] = $seed;

            return [
                'id' => 'sn-'.($index + 1),
                'year' => $year,
                'plant' => $plant,
                'date' => $date,
                'time_start' => $timeStart,
                'time_label' => $timeLabel,
                'title' => $title,
                'description' => $description,
                'location' => $location,
                'agenda' => $agenda,
                'leader' => $leader,
                'secretary' => $secretary,
                'hse' => self::defaultHse(),
                'items' => $standardItems,
                'footer_note' => 'Seluruh tindak lanjut agar dilaporkan kembali pada rapat koordinasi berikutnya.',
                'sign_city' => 'Pangkep',
                'sign_date' => $date,
                'attachments' => [
                    'foto1' => '',
                    'foto2' => '',
                    'daftar_hadir' => '',
                ],
            ];
        }, $seeds, array_keys($seeds));
    }
}
