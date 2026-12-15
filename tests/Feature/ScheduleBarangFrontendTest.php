<?php

namespace Tests\Feature;

use App\Support\Schedule\Barang\PageData;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScheduleBarangFrontendTest extends TestCase
{
    public function test_barang_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'barang',
            'workTypeLabel' => 'Rencana Kerja Barang',
        ])->assertDontSee('sb-hero', false)->assertSeeInOrder([
            'Dashboard',
            'Disetujui',
            'Dibatalkan',
            'Rekap Ajuan',
            'Rencana Anggaran',
            'Persentase Anggaran',
            'Catatan Penting',
            'Ajuan Tiap Pabrik',
            'Tahap Ajuan',
            'Rekap Ajuan Unit Kerja',
            'Daftar Ajuan Barang',
            'Tampilkan Rincian',
            'Rencana Anggaran Unit Kerja',
            'Kelola Ajuan Barang',
            'Kelola Informasi/Catatan',
            'Kelola Rencana Anggaran',
        ], false);
    }

    public function test_budget_tab_can_be_opened_from_the_url(): void
    {
        request()->query->set('tab', 'anggaran');

        $view = $this->view('modules.schedule.barang.tabs');
        $view->assertSee('data-initial-tab="anggaran"', false);

        $this->assertMatchesRegularExpression('/data-sb-panel="anggaran"\s*>/', (string) $view);
        $this->assertMatchesRegularExpression('/data-sb-panel="dashboard"\s+hidden\s*>/', (string) $view);
    }

    public function test_dashboard_budget_cards_display_the_miliar_unit(): void
    {
        $html = (string) $this->view('modules.schedule.barang.kpi-anggaran', ['compact' => true]);

        $this->assertSame(3, substr_count($html, 'class="sb-kpi-unit">Miliar</small>'));
    }

    public function test_barang_detail_table_uses_indonesian_headers_and_a_catatan_column(): void
    {
        $view = $this->view('modules.schedule.barang.ajuan-form')->assertSee([
            'ID Peralatan', 'QTY Peralatan (BOM)', 'Estimasi Waktu Pemakaian Suku Cadang', 'Deskripsi Material Grup',
            'No. Notifikasi', 'No. Order', 'No. Material Master', 'Jangka Waktu Pengiriman (Bulan)',
            'Masa Garansi (Bulan)', 'Unggah Gambar/Foto', 'Harga Perkiraan Perancang (HPP)',
            'Tautan Pembelian E-Commerce/RFI', 'Total Harga Disetujui',
        ])->assertSee('class="sb-row-note">Catatan</th>', false)
            ->assertDontSee('evaluation_note', false)
            ->assertDontSee('Catatan Evaluasi');

        $html = (string) $view;
        preg_match_all('/data-sb-detail-field="([^"]+)"\s+class="sb-number"/', $html, $rightAligned);

        $this->assertSame(['price', 'total', 'price_approved', 'approvedTotal'], $rightAligned[1]);
        $this->assertMatchesRegularExpression('/data-sb-detail-field="qty_bom"\s+class=""/', $html);
        $this->assertMatchesRegularExpression('/data-sb-detail-field="lifetime"\s+class=""/', $html);
    }

    public function test_barang_summary_table_aligns_only_prices_to_the_right(): void
    {
        $html = (string) $this->view('modules.schedule.barang.ajuan-list', ['listKey' => 'rekap']);
        $summaryTable = strstr($html, '</table>', true);
        preg_match_all('/<th scope="col" class="sb-number">([^<]+)<\/th>/', $summaryTable, $rightAligned);

        $this->assertSame(['Harga Satuan', 'Total Harga'], $rightAligned[1]);
    }

    public function test_barang_edit_form_uses_indonesian_labels_and_preserves_option_values(): void
    {
        $this->view('modules.schedule.barang.modal-edit', ['sb' => PageData::make()])
            ->assertSee([
                'ID Peralatan', 'Jumlah Peralatan (BOM)', 'Deskripsi Singkat Material', 'Deskripsi Lengkap Material',
                'Penggunaan Merek', 'Jangka Waktu Pengiriman (Bulan)', 'Harga Perkiraan Perancang (HPP)',
                'Total Harga Disetujui (Rp)', 'Pilih Berkas', 'Belum ada berkas dipilih',
            ])
            ->assertSee([
                '<option value="Open Brand">Merek Bebas</option>',
                '<option value="NO">Tidak Sesuai</option>',
                '<option value="Critical Sparepart">Suku Cadang Kritis</option>',
                '<option value="Fire bricks">Bata Tahan Api</option>',
                'for="sb-drawing"',
            ], false);
    }

    public function test_schedule_overview_route_is_removed(): void
    {
        $this->assertFalse(Route::has('admin.schedule.overview'));
        $this->assertTrue(Route::has('admin.schedule'));
    }

    public function test_dummy_rows_only_use_known_statuses_and_unique_ids(): void
    {
        $rows = PageData::make()['rows'];
        $statuses = [
            PageData::STATUS_APPROVED,
            PageData::STATUS_PENDING,
            PageData::STATUS_CANCELLED,
        ];

        $this->assertNotEmpty($rows);
        $this->assertSame(count($rows), count(array_unique(array_column($rows, 'id'))));
        foreach ($rows as $row) {
            $this->assertContains($row['status'], $statuses);
        }
    }

    public function test_dummy_budgets_are_unique_by_year_plant_and_unit(): void
    {
        $data = PageData::make();
        $keys = [];

        foreach ($data['budgets'] as $budget) {
            $key = implode('|', [$budget['year'], $budget['plant'], $budget['unit']]);

            $this->assertArrayNotHasKey($key, $keys);
            $this->assertContains($budget['year'], $data['years']);
            $this->assertContains($budget['plant'], $data['plants']);
            $this->assertGreaterThan(0, $budget['amount']);

            $keys[$key] = true;
        }
    }
}
