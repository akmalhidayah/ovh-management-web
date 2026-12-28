<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Schedule\Capex\PageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleCapexFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_capex_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'capex',
            'workTypeLabel' => 'Rencana Kerja Capex',
        ])->assertDontSee('sc-hero', false)
            ->assertDontSee('Data contoh')
            ->assertSee('id="sc-equipment-options"', false)
            ->assertSee('id="sc-material-options"', false)
            ->assertSeeInOrder([
                'Dashboard',
                'Disetujui',
                'Dibatalkan',
                'Rekap Ajuan',
                'Rencana Anggaran',
                'Persentase Anggaran',
                'Catatan Penting',
                'Ajuan Tiap Pabrik',
                'Rekap Ajuan Unit Kerja',
                'Daftar Ajuan Capex',
                'Tampilkan Rincian',
                'Rencana Anggaran Unit Kerja',
                'Kelola Ajuan Capex',
                'Lokasi &amp; Unit Kerja',
                'Order Permintaan',
                'Kelola Informasi/Catatan',
                'Kelola Rencana Anggaran',
            ], false);
    }

    public function test_budget_tab_can_be_opened_from_the_url(): void
    {
        request()->query->set('tab', 'anggaran');

        $view = $this->view('modules.schedule.capex.tabs');
        $view->assertSee('data-initial-tab="anggaran"', false);

        $this->assertMatchesRegularExpression('/data-sc-panel="anggaran"\s*>/', (string) $view);
        $this->assertMatchesRegularExpression('/data-sc-panel="dashboard"\s+hidden\s*>/', (string) $view);
    }

    public function test_capex_module_is_independent_from_other_schedule_modules(): void
    {
        $html = $this->view('modules.schedule.capex.tabs')->__toString();

        $this->assertStringContainsString('data-sc', $html);
        $this->assertStringNotContainsString('data-sb', $html);
        $this->assertStringNotContainsString('data-sj', $html);
        $this->assertStringNotContainsString('schedule-barang', $html);
        $this->assertStringNotContainsString('schedule-jasa', $html);
        $this->assertStringNotContainsString('schedule/barang', $html);
        $this->assertStringNotContainsString('schedule/jasa', $html);
    }

    public function test_page_data_starts_clean_without_dummy_records_and_exposes_capex_endpoints(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $data = PageData::make($admin);

        $this->assertTrue($data['canManage']);
        $this->assertSame([], $data['rows']);
        $this->assertSame([], $data['budgets']);
        $this->assertSame([], $data['importantNotes']);
        $this->assertSame(PageData::PROCUREMENT_PROCESSES, $data['processes']);
        $this->assertSame('requested', $data['dashboard']['percent_source']);
        $this->assertArrayHasKey('data', $data['endpoints']);
        $this->assertArrayHasKey('requestsStore', $data['endpoints']);
        $this->assertArrayHasKey('budgetsStore', $data['endpoints']);
        $this->assertArrayHasKey('notesStore', $data['endpoints']);
        $this->assertArrayHasKey('exportExcel', $data['endpoints']);
        $this->assertArrayHasKey('exportPdf', $data['endpoints']);
    }
}
