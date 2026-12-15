<?php

namespace Tests\Feature;

use App\Support\Schedule\Barang\PageData;
use DOMDocument;
use DOMXPath;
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

    public function test_barang_edit_form_has_two_languages_and_preserves_option_values(): void
    {
        $this->view('modules.schedule.barang.modal-edit', ['sb' => PageData::make()])
            ->assertSee([
                'ID Peralatan', 'Jumlah Peralatan (BOM)', 'Deskripsi Singkat Material', 'Deskripsi Lengkap Material',
                'Penggunaan Merek', 'Jangka Waktu Pengiriman (Bulan)', 'Harga Perkiraan Perancang (HPP)',
                'Total Harga Disetujui (Rp)', 'Pilih Berkas', 'Belum ada berkas dipilih',
            ])
            ->assertSee([
                '<option value="Open Brand" data-sb-edit-text="open_brand">Merek Bebas</option>',
                '<option value="NO" data-sb-edit-text="bom_no">Tidak Sesuai</option>',
                '<option value="Critical Sparepart" data-sb-edit-text="critical_spare">Suku Cadang Kritis</option>',
                '<option value="Fire bricks" data-sb-edit-text="fire_bricks">Bata Tahan Api</option>',
                'Manage Material Requests', 'Choose File',
                'for="sb-drawing"',
            ], false)
            ->assertDontSee('data-sb-edit-language', false);
    }

    public function test_barang_edit_form_marks_manual_fields_and_locks_automatic_fields(): void
    {
        $html = (string) $this->view('modules.schedule.barang.modal-edit', ['sb' => PageData::make()]);
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $query = new DOMXPath($document);
        $manualFields = [];
        foreach ($query->query('//label[span[@class="sb-manual-mark"]]/*[@name]') as $control) {
            $manualFields[] = $control->getAttribute('name');
        }

        $this->assertSame([
            'unit', 'plant_section', 'plant', 'program', 'equipment_id', 'qty_bom', 'lifetime', 'usage_plan',
            'notification', 'order', 'material_no', 'qty', 'delivery', 'warranty', 'coo', 'po_ref', 'po_date', 'price',
            'bom_status', 'material_category', 'qty_approved', 'price_approved', 'category', 'stage',
        ], $manualFields);

        foreach (['year', 'functional_location', 'equipment_description', 'uom_bom', 'mat_group', 'mat_group_description', 'mrp_type', 'equipment_type', 'short_text', 'long_text', 'uom', 'qty_price', 'total', 'approved_total'] as $field) {
            $this->assertSame(1.0, $query->evaluate('count(//*[@name="'.$field.'" and @readonly])'), $field);
        }

        foreach (['unit', 'plant_section', 'plant', 'brand_policy', 'brand_reference', 'warranty_type', 'coo', 'material_category', 'status', 'stage', 'category'] as $field) {
            $this->assertSame(1.0, $query->evaluate('count(//select[@name="'.$field.'"])'), $field);
        }

        $this->assertGreaterThan(1, $query->evaluate('count(//details[@data-sb-documents]//input[@type="checkbox"])'));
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
