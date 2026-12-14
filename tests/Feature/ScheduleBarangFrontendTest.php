<?php

namespace Tests\Feature;

use App\Support\ScheduleBarangPageData;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScheduleBarangFrontendTest extends TestCase
{
    public function test_barang_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'barang',
            'workTypeLabel' => 'Rencana Kerja Barang',
        ])->assertSeeInOrder([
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

        $view = $this->view('modules.schedule-barang.tabs');
        $view->assertSee('data-initial-tab="anggaran"', false);

        $this->assertMatchesRegularExpression('/data-sb-panel="anggaran"\s*>/', (string) $view);
        $this->assertMatchesRegularExpression('/data-sb-panel="dashboard"\s+hidden\s*>/', (string) $view);
    }

    public function test_schedule_overview_route_is_removed(): void
    {
        $this->assertFalse(Route::has('admin.schedule.overview'));
        $this->assertTrue(Route::has('admin.schedule'));
    }

    public function test_dummy_rows_only_use_known_statuses_and_unique_ids(): void
    {
        $rows = ScheduleBarangPageData::make()['rows'];
        $statuses = [
            ScheduleBarangPageData::STATUS_APPROVED,
            ScheduleBarangPageData::STATUS_PENDING,
            ScheduleBarangPageData::STATUS_CANCELLED,
        ];

        $this->assertNotEmpty($rows);
        $this->assertSame(count($rows), count(array_unique(array_column($rows, 'id'))));
        foreach ($rows as $row) {
            $this->assertContains($row['status'], $statuses);
        }
    }

    public function test_dummy_budgets_are_unique_by_year_plant_and_unit(): void
    {
        $data = ScheduleBarangPageData::make();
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
