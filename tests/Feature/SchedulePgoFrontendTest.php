<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Schedule\Pgo\PageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulePgoFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_pgo_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'pgo',
            'workTypeLabel' => 'Rencana Kerja PGO',
        ])->assertDontSee('sp-hero', false)
            ->assertDontSee('Data contoh')
            ->assertSee('id="sp-equipment-options"', false)
            ->assertSee('id="sp-material-options"', false)
            ->assertSee('Dikerjakan PGO')
            ->assertSee('Dikerjakan TS')
            ->assertSee('Total PGO')
            ->assertSee('Total TS')
            ->assertSee('Scope Pekerjaan')
            ->assertSee('Foto Lokasi Pekerjaan')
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
                'Daftar Ajuan PGO',
                'Tampilkan Rincian',
                'Rencana Anggaran Unit Kerja',
                'Kelola Ajuan PGO',
                'Kelola Informasi/Catatan',
                'Kelola Rencana Anggaran',
            ], false);
    }

    public function test_budget_tab_can_be_opened_from_the_url(): void
    {
        request()->query->set('tab', 'anggaran');

        $view = $this->view('modules.schedule.pgo.index');
        $view->assertSee('data-initial-tab="anggaran"', false);

        $this->assertMatchesRegularExpression('/data-sp-panel="anggaran"\s*>/', (string) $view);
        $this->assertMatchesRegularExpression('/data-sp-panel="dashboard"\s+hidden\s*>/', (string) $view);
    }

    public function test_pgo_module_is_independent_from_other_schedule_modules(): void
    {
        $html = $this->view('modules.schedule.pgo.index')->__toString();

        $this->assertStringContainsString('data-sp', $html);
        $this->assertStringNotContainsString('data-sb', $html);
        $this->assertStringNotContainsString('data-sj', $html);
        $this->assertStringNotContainsString('data-sc', $html);
        $this->assertStringNotContainsString('data-sf', $html);
        $this->assertStringNotContainsString('data-sn', $html);
    }

    public function test_page_data_starts_clean_without_dummy_records_and_exposes_pgo_endpoints(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $data = PageData::make($admin);

        $this->assertTrue($data['canManage']);
        $this->assertSame([], $data['rows']);
        $this->assertSame([], $data['budgets']);
        $this->assertSame([], $data['importantNotes']);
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
