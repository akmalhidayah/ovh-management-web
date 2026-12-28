<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Schedule\Fabrikasi\PageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleFabrikasiFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_fabrikasi_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'fabrikasi',
            'workTypeLabel' => 'Rencana Kerja Fabrikasi',
        ])->assertDontSee('sf-hero', false)
            ->assertDontSee('Data contoh')
            ->assertSee('id="sf-equipment-options"', false)
            ->assertSee('id="sf-material-options"', false)
            ->assertSee('Scope Pekerjaan')
            ->assertSee('Rincian Kebutuhan Material')
            ->assertSee('Dikerjakan BMS')
            ->assertSee('Dikerjakan PKM')
            ->assertSeeInOrder([
                'Dashboard',
                'Disetujui',
                'Dibatalkan',
                'Rekap Ajuan',
                'Rencana Anggaran',
                'Persentase Anggaran',
                'Catatan Penting',
                'Ajuan Tiap Pabrik',
                'Jasa Fabrikasi',
                'Tahap Pengerjaan Fabrikasi',
                'Rekap Ajuan Unit Kerja',
                'Daftar Ajuan Fabrikasi',
                'Tampilkan Rincian',
                'Rencana Anggaran Unit Kerja',
                'Kelola Ajuan Fabrikasi',
                'Kelola Informasi/Catatan',
                'Kelola Rencana Anggaran',
            ], false);
    }

    public function test_budget_tab_can_be_opened_from_the_url(): void
    {
        request()->query->set('tab', 'anggaran');

        $view = $this->view('modules.schedule.fabrikasi.index');
        $view->assertSee('data-initial-tab="anggaran"', false);

        $this->assertMatchesRegularExpression('/data-sf-panel="anggaran"\s*>/', (string) $view);
        $this->assertMatchesRegularExpression('/data-sf-panel="dashboard"\s+hidden\s*>/', (string) $view);
    }

    public function test_fabrikasi_module_is_independent_from_other_schedule_modules(): void
    {
        $html = $this->view('modules.schedule.fabrikasi.index')->__toString();

        $this->assertStringContainsString('data-sf', $html);
        $this->assertStringNotContainsString('data-sb', $html);
        $this->assertStringNotContainsString('data-sj', $html);
        $this->assertStringNotContainsString('data-sc', $html);
        $this->assertStringNotContainsString('data-sp', $html);
        $this->assertStringNotContainsString('data-sn', $html);
    }

    public function test_page_data_starts_clean_without_dummy_records_and_exposes_fabrikasi_endpoints(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $data = PageData::make($admin);

        $this->assertTrue($data['canManage']);
        $this->assertSame([], $data['rows']);
        $this->assertSame([], $data['budgets']);
        $this->assertSame([], $data['importantNotes']);
        $this->assertSame(PageData::WORK_TYPES, $data['workTypes']);
        $this->assertSame(PageData::EXECUTORS, $data['executors']);
        $this->assertSame(PageData::STAGES, $data['stages']);
        $this->assertSame('requested', $data['dashboard']['percent_source']);
        $this->assertArrayHasKey('data', $data['endpoints']);
        $this->assertArrayHasKey('requestsStore', $data['endpoints']);
        $this->assertArrayHasKey('budgetsStore', $data['endpoints']);
        $this->assertArrayHasKey('notesStore', $data['endpoints']);
        $this->assertArrayHasKey('exportExcel', $data['endpoints']);
        $this->assertArrayHasKey('exportPdf', $data['endpoints']);
    }
}
