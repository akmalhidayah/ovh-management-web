<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Schedule\Jasa\PageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleJasaFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_jasa_schedule_renders_six_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'jasa',
        ])->assertDontSee('sj-hero', false)
            ->assertDontSee('Data contoh')
            ->assertSee('id="sj-equipment-options"', false)
            ->assertSeeInOrder([
                'Dashboard',
                'Disetujui',
                'Dikerjakan PGO &amp; TS',
                'Dibatalkan',
                'Rekap Ajuan',
                'Rencana Anggaran',
                'Persentase Anggaran',
                'Catatan Penting',
                'Ajuan Tiap Pabrik',
                'Proses Pengadaan',
                'Rekap Ajuan Unit Kerja',
                'Daftar Ajuan Jasa',
                'Total Dikerjakan PGO/TS',
                'Tampilkan Rincian',
                'Rencana Anggaran Unit Kerja',
                'Kelola Ajuan Jasa',
                'Lokasi &amp; Unit Kerja',
                'Order Permintaan',
                'Kelola Informasi/Catatan',
                'Kelola Rencana Anggaran',
            ], false);
    }

    public function test_existing_internal_tab_link_still_opens_the_pgo_and_ts_list(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.schedule', ['work_type' => 'jasa', 'tab' => 'intern']))
            ->assertOk()
            ->assertSee('data-initial-tab="intern"', false)
            ->assertSee('aria-controls="sj-panel-intern"', false)
            ->assertSee('Total Dikerjakan PGO/TS');
    }

    public function test_schedule_pages_load_only_the_assets_from_their_own_submenu(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin);
        $modules = ['barang' => 'sb', 'jasa' => 'sj', 'capex' => 'sc'];

        foreach ($modules as $type => $prefix) {
            $response = $this->get(route('admin.schedule', ['work_type' => $type]))
                ->assertOk()
                ->assertSee('data-'.$prefix.' data-initial-tab="dashboard"', false)
                ->assertSee('/assets/css/schedule/'.$type.'/schedule.css?v=', false)
                ->assertSee('/assets/js/schedule/'.$type.'/schedule.js?v=', false);

            foreach (array_diff(array_keys($modules), [$type]) as $otherType) {
                $response->assertDontSee('/assets/css/schedule/'.$otherType.'/', false);
                $response->assertDontSee('/assets/js/schedule/'.$otherType.'/', false);
            }
        }
    }

    public function test_page_data_starts_clean_without_dummy_records_and_exposes_jasa_endpoints(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $data = PageData::make($admin);

        $this->assertTrue($data['canManage']);
        $this->assertSame([], $data['rows']);
        $this->assertSame([], $data['budgets']);
        $this->assertSame([], $data['importantNotes']);
        $this->assertSame(PageData::STATUS_INTERNAL, $data['internalStatuses']);
        $this->assertSame(PageData::PROCUREMENT_PROCESSES, $data['processes']);
        $this->assertArrayHasKey('data', $data['endpoints']);
        $this->assertArrayHasKey('requestsStore', $data['endpoints']);
        $this->assertArrayHasKey('budgetsStore', $data['endpoints']);
        $this->assertArrayHasKey('notesStore', $data['endpoints']);
        $this->assertArrayHasKey('exportExcel', $data['endpoints']);
        $this->assertArrayHasKey('exportPdf', $data['endpoints']);
    }
}
