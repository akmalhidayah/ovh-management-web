<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Schedule\NotulensiRapat\PageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleNotulensiRapatFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_notulensi_rapat_renders_three_tabs_tables_and_modals_without_dummy_labels(): void
    {
        $admin = User::factory()->create([
            'usertype' => 'admin',
            'role' => User::ROLE_ADMIN,
        ]);

        $view = $this->actingAs($admin)->view('modules.schedule-content', [
            'workType' => 'notulensi-rapat',
            'workTypeLabel' => 'Notulensi Rapat',
        ]);

        $view->assertDontSee('sn-hero', false)
            ->assertDontSee('Data contoh', false)
            ->assertSeeInOrder([
                'Persiapan',
                'Overhaul',
                'Term of Reference (TOR)',
                'Tambah Notulen',
                'Daftar Notulen Rapat Persiapan',
                'Daftar Notulen Rapat Overhaul',
                'Daftar Term of Reference (TOR)',
                'Pratinjau Dokumen PDF',
                'Unduh PDF',
                'Buka di tab baru',
                'Komentar Review TOR',
                'Ubah Notulen Rapat',
                'Informasi HSE',
                'Simpan Draft',
                'Simpan Final',
                'Tambah Term of Reference (TOR)',
                '6. Susunan Acara',
                'Disusun Oleh',
                'Disetujui Oleh',
            ], false);
    }

    public function test_notulensi_rapat_module_is_independent_from_other_schedule_modules(): void
    {
        $admin = User::factory()->create([
            'usertype' => 'admin',
            'role' => User::ROLE_ADMIN,
        ]);

        $html = $this->actingAs($admin)
            ->view('modules.schedule.notulensi-rapat.index')
            ->__toString();

        $this->assertStringContainsString('data-sn', $html);
        $this->assertStringContainsString('data-sn-tab="persiapan"', $html);
        $this->assertStringContainsString('data-sn-tab="overhaul"', $html);
        $this->assertStringContainsString('data-sn-tab="tor"', $html);
        $this->assertStringNotContainsString('data-sb', $html);
        $this->assertStringNotContainsString('data-sj', $html);
        $this->assertStringNotContainsString('data-sc', $html);
        $this->assertStringNotContainsString('data-sf', $html);
        $this->assertStringNotContainsString('data-sp', $html);
    }

    public function test_page_data_starts_clean_without_dummy_records(): void
    {
        $admin = User::factory()->create([
            'usertype' => 'admin',
            'role' => User::ROLE_ADMIN,
        ]);

        $data = PageData::make($admin);

        $this->assertTrue($data['canManage']);
        $this->assertSame([], $data['meetings']);
        $this->assertSame([], $data['tors']);
        $this->assertNotEmpty($data['years']);
        $this->assertNotEmpty($data['plants']);
        $this->assertSame(0, $data['kpis']['persiapan']['total']);
        $this->assertSame(0, $data['kpis']['overhaul']['total']);
        $this->assertSame(0, $data['kpis']['tor']['total']);
    }
}
