<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\OverhaulPlanningSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRencanaOverhaulFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_renders_clean_empty_planning_tabs_without_dummy_data(): void
    {
        $this->seed(OverhaulPlanningSeeder::class);
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.kalender-overhaul'));

        $response->assertOk()
            ->assertViewHas('planningState', function (array $state): bool {
                return (array) $state['schedules'] === []
                    && $state['notes']['overhaul'] === []
                    && $state['notes']['barang'] === []
                    && $state['notes']['jasa'] === []
                    && $state['programs'] === []
                    && $state['updated'] === null
                    && $state['canManage'] === true;
            })
            ->assertSeeInOrder([
                'data-rop-tab="overhaul"',
                'data-rop-tab="barang"',
                'data-rop-tab="jasa"',
                'data-rop-tab="kalender"',
            ], false)
            ->assertSee('data-rop-api="'.route('admin.kalender-overhaul').'"', false)
            ->assertSee('data-rop-excel-url="'.route('admin.kalender-overhaul.export.excel').'"', false)
            ->assertSee('data-rop-logo-url=', false)
            ->assertSee('data-rop-schedule', false)
            ->assertSee('data-rop-records', false)
            ->assertSee('data-rop-revisions', false)
            ->assertSee('data-rop-editor="notes-view"', false)
            ->assertSee('data-rop-record-manage', false)
            ->assertSee('data-rop-fullscreen', false)
            ->assertSee('id="rop-plant-options"', false)
            ->assertSee('id="rop-area-options"', false)
            ->assertSee('Lihat Semua')
            ->assertSee('Layar Penuh')
            ->assertSee('Update Gantt Chart')
            ->assertSee('Buat Jadwal')
            ->assertSee('Riwayat Revisi')
            ->assertSee('Export Gambar (PNG)')
            ->assertSee('rencana-overhaul.js?v=')
            ->assertDontSee('data-rop-record-excel', false)
            ->assertDontSee('Data contoh')
            ->assertDontSee('Memuat data')
            ->assertDontSee('data-rop-account', false);
    }

    public function test_planning_data_is_behind_the_admin_route(): void
    {
        $this->get(route('admin.kalender-overhaul'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.kalender-overhaul'))
            ->assertRedirect(route($user->dashboardRouteName()));
    }
}
