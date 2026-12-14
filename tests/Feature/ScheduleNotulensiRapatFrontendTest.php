<?php

namespace Tests\Feature;

use App\Support\Schedule\NotulensiRapat\PageData;
use Tests\TestCase;

class ScheduleNotulensiRapatFrontendTest extends TestCase
{
    public function test_notulensi_rapat_renders_dashboard_table_and_pdf_modals(): void
    {
        $this->view('modules.schedule-content', [
            'workType' => 'notulensi-rapat',
            'workTypeLabel' => 'Notulensi Rapat',
        ])->assertDontSee('sn-hero', false)->assertSeeInOrder([
            'Dashboard',
            'Tambah Notulen',
            'Total MOM',
            'Rapat Terakhir',
            'Dokumen PDF',
            'Daftar Notulen Rapat',
            'Pratinjau Notulen PDF',
            'Buka di tab baru',
            'Ubah Notulen Rapat',
            'Informasi HSE',
            'Simpan Perubahan',
        ], false);
    }

    public function test_notulensi_rapat_module_is_independent_from_other_schedule_modules(): void
    {
        $html = $this->view('modules.schedule.notulensi-rapat.index')->__toString();

        $this->assertStringContainsString('data-sn', $html);
        $this->assertStringNotContainsString('data-sb', $html);
        $this->assertStringNotContainsString('data-sj', $html);
        $this->assertStringNotContainsString('data-sc', $html);
        $this->assertStringNotContainsString('data-sf', $html);
        $this->assertStringNotContainsString('data-sp', $html);
    }

    public function test_dummy_meetings_have_unique_ids_and_valid_structure(): void
    {
        $data = PageData::make();
        $meetings = $data['meetings'];

        $this->assertNotEmpty($meetings);
        $this->assertSame(count($meetings), count(array_unique(array_column($meetings, 'id'))));

        foreach ($meetings as $meeting) {
            $this->assertContains($meeting['year'], $data['years']);
            $this->assertContains($meeting['plant'], $data['plants']);
            $this->assertNotEmpty($meeting['title']);
            $this->assertNotEmpty($meeting['agenda']);
            $this->assertNotEmpty($meeting['items']);
        }
    }
}
