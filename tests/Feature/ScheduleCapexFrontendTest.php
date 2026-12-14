<?php

namespace Tests\Feature;

use App\Support\Schedule\Capex\PageData;
use Tests\TestCase;

class ScheduleCapexFrontendTest extends TestCase
{
    public function test_capex_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'capex',
            'workTypeLabel' => 'Rencana Kerja Capex',
        ])->assertSeeInOrder([
            'Rencana Kerja Capex',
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

    public function test_dummy_rows_keep_cancelled_items_without_bom_approval(): void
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
            if ($row['status'] === PageData::STATUS_CANCELLED) {
                $this->assertSame('NO', $row['bom_status']);
                $this->assertSame(0, $row['qty_approved']);
            }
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
