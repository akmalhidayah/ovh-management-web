<?php

namespace Tests\Feature;

use App\Support\Schedule\Pgo\PageData;
use Tests\TestCase;

class SchedulePgoFrontendTest extends TestCase
{
    public function test_pgo_schedule_renders_five_tabs_dashboard_and_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'pgo',
            'workTypeLabel' => 'Rencana Kerja PGO',
        ])->assertDontSee('sp-hero', false)->assertSeeInOrder([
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

    public function test_dummy_rows_and_budgets_follow_invariants(): void
    {
        $data = PageData::make();
        $rows = $data['rows'];
        $statuses = [PageData::STATUS_APPROVED, PageData::STATUS_PENDING, PageData::STATUS_CANCELLED];

        $this->assertNotEmpty($rows);
        $this->assertSame(count($rows), count(array_unique(array_column($rows, 'id'))));
        foreach ($rows as $row) {
            $this->assertContains($row['status'], $statuses);
            $this->assertContains($row['stage'], PageData::STAGES);
            if ($row['status'] === PageData::STATUS_CANCELLED) {
                $this->assertSame('NO', $row['bom_status']);
                $this->assertSame(0, $row['qty_approved']);
            }
        }

        $keys = [];
        foreach ($data['budgets'] as $budget) {
            $key = implode('|', [$budget['year'], $budget['plant'], $budget['unit']]);
            $this->assertArrayNotHasKey($key, $keys);
            $this->assertGreaterThan(0, $budget['amount']);
            $keys[$key] = true;
        }
    }
}
