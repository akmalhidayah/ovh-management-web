<?php

namespace Tests\Feature;

use App\Support\Schedule\Barang\PageData;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScheduleBarangFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_schedule_renders_five_tabs_dashboard_and_modals_without_dummy_label(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'barang',
            'workTypeLabel' => 'Rencana Kerja Barang',
        ])->assertDontSee('sb-hero', false)
            ->assertDontSee('Data contoh')
            ->assertSeeInOrder([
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

    public function test_barang_edit_form_has_two_languages_and_pdf_options(): void
    {
        $this->view('modules.schedule.barang.modal-edit', ['sb' => PageData::make()])
            ->assertSee([
                'ID Peralatan', 'Jumlah Peralatan (BOM)', 'Deskripsi Singkat Material', 'Deskripsi Lengkap Material',
                'Penggunaan Merek', 'Jangka Waktu Pengiriman (Bulan)', 'Harga Perkiraan Perancang (HPP)',
                'Total Harga Disetujui (Rp)', 'Pilih Berkas', 'Belum ada berkas dipilih',
            ])
            ->assertSee([
                '<option value="Open Brand" data-sb-edit-text="open_brand">Merek Bebas</option>',
                '<option value="Sama dengan Existing" data-sb-edit-text="same_as_existing">Sama dengan Existing</option>',
                '<option value="OEM" data-sb-edit-text="oem_brand">OEM</option>',
                '<option value="NO" data-sb-edit-text="bom_no">Tidak Sesuai</option>',
                '<option value="Critical Sparepart" data-sb-edit-text="critical_spare">Suku Cadang Kritis</option>',
                '<option value="Overhaul" data-sb-edit-text="overhaul_category">Overhaul</option>',
                '<option value="Fire bricks" data-sb-edit-text="fire_bricks">Bata Tahan Api</option>',
                'Manage Material Requests', 'Choose File',
                'for="sb-drawing"',
            ], false)
            ->assertDontSee('data-sb-edit-language', false);
    }

    public function test_barang_edit_form_allows_manual_material_entry_and_locks_calculated_fields(): void
    {
        $html = (string) $this->view('modules.schedule.barang.modal-edit', ['sb' => PageData::make()]);
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $query = new DOMXPath($document);

        // Kolom hasil kalkulasi tetap readonly.
        foreach (['year', 'qty_price', 'total', 'approved_total'] as $field) {
            $this->assertSame(1.0, $query->evaluate('count(//*[@name="'.$field.'" and @readonly])'), $field);
        }

        // Kolom material dapat diisi manual saat database kosong atau item baru.
        foreach (['short_text', 'long_text', 'uom', 'mat_group', 'mat_group_description', 'mrp_type', 'equipment_type'] as $field) {
            $this->assertSame(0.0, $query->evaluate('count(//*[@name="'.$field.'" and @readonly])'), $field);
        }

        foreach (['unit', 'plant_section', 'plant', 'brand_policy', 'brand_reference', 'warranty_type', 'coo', 'material_category', 'status', 'stage', 'category'] as $field) {
            $this->assertSame(1.0, $query->evaluate('count(//select[@name="'.$field.'"])'), $field);
        }

        $this->assertGreaterThan(1, $query->evaluate('count(//details[@data-sb-documents]//input[@type="checkbox"])'));
    }

    public function test_schedule_overview_route_is_removed_and_barang_backend_routes_exist(): void
    {
        $this->assertFalse(Route::has('admin.schedule.overview'));
        $this->assertTrue(Route::has('admin.schedule'));
        $this->assertTrue(Route::has('admin.schedule.barang.data'));
        $this->assertTrue(Route::has('admin.schedule.barang.requests.store'));
        $this->assertTrue(Route::has('admin.schedule.barang.budgets.store'));
        $this->assertTrue(Route::has('admin.schedule.barang.notes.store'));
        $this->assertTrue(Route::has('admin.schedule.barang.export.excel'));
        $this->assertTrue(Route::has('admin.schedule.barang.export.pdf'));
    }

    public function test_page_data_starts_clean_without_dummy_rows_or_budgets(): void
    {
        $data = PageData::make();

        $this->assertSame([], $data['rows']);
        $this->assertSame([], $data['budgets']);
        $this->assertSame([], $data['importantNotes']);
    }
}
