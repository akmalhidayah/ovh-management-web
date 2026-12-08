<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\OverhaulPlanningSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRencanaOverhaulFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_renders_the_four_planning_tabs_from_database_state(): void
    {
        $this->seed(OverhaulPlanningSeeder::class);
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.kalender-overhaul'));

        $response->assertOk()
            ->assertViewHas('planningState', function (array $state): bool {
                $schedules = (array) $state['schedules'];

                return count($schedules['overhaul:2027:0']) === 10
                    && count($schedules['barang:2027:0']) === 14
                    && count($schedules['jasa:2027:0']) === 15
                    && count($state['notes']['overhaul']) === 3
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
            ->assertSee('data-rop-schedule', false)
            ->assertSee('data-rop-records', false)
            ->assertSee('data-rop-revisions', false)
            ->assertSee('id="rop-plant-options"', false)
            ->assertSee('id="rop-area-options"', false)
            ->assertSee('Update Gantt Chart')
            ->assertSee('Buat Jadwal')
            ->assertSee('Riwayat Revisi')
            ->assertSee('Export Gambar (PNG)')
            ->assertSee('rencana-overhaul.js?v=')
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
