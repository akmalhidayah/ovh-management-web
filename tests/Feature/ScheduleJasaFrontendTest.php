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
        ])->assertSeeInOrder([
            'Rencana Kerja Jasa',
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

    public function test_dummy_requests_use_known_statuses_and_separate_procurement_from_internal_work(): void
    {
        $data = PageData::make();
        $rows = $data['rows'];
        $statuses = [
            PageData::STATUS_APPROVED,
            PageData::STATUS_CANCELLED,
            PageData::STATUS_PENDING,
            ...PageData::STATUS_INTERNAL,
        ];

        $this->assertNotEmpty($rows);
        $this->assertSame(count($rows), count(array_unique(array_column($rows, 'id'))));
        $this->assertSame(PageData::STATUS_INTERNAL, $data['internalStatuses']);

        foreach ($rows as $row) {
            $this->assertContains($row['status'], $statuses);

            if ($row['status'] === PageData::STATUS_APPROVED) {
                $this->assertContains($row['process'], $data['processes']);
            }
            if (in_array($row['status'], PageData::STATUS_INTERNAL, true)) {
                $this->assertSame('', $row['process']);
                $this->assertGreaterThan(0, $row['duration_approved']);
            }
        }
    }

    public function test_dummy_budgets_have_one_amount_per_year_plant_and_unit(): void
    {
        $data = PageData::make();
        $keys = array_map(
            fn (array $budget): string => implode('|', [$budget['year'], $budget['plant'], $budget['unit']]),
            $data['budgets'],
        );

        $this->assertNotEmpty($keys);
        $this->assertSame(count($keys), count(array_unique($keys)));
    }
}
