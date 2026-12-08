<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRencanaOverhaulFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_renders_the_four_planning_tabs_and_their_editors(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.kalender-overhaul'));

        $response->assertOk()
            ->assertViewHas('planningData', fn (array $data): bool => count($data['overhaul']) === 10
                && count($data['barang']) === 14
                && count($data['jasa']) === 15)
            ->assertSeeInOrder([
                'data-rop-tab="overhaul"',
                'data-rop-tab="barang"',
                'data-rop-tab="jasa"',
                'data-rop-tab="kalender"',
            ], false)
            ->assertSee('data-rop-account="'.$admin->id.'"', false)
            ->assertSee('data-rop-excel-url="'.route('admin.kalender-overhaul.export.excel').'"', false)
            ->assertSee('data-rop-schedule', false)
            ->assertSee('data-rop-records', false)
            ->assertSee('Update Gantt Chart')
            ->assertSee('Buat Jadwal')
            ->assertSee('Export Gambar (PNG)')
            ->assertSee('rencana-overhaul.js?v=');
    }

    public function test_planning_data_is_behind_the_admin_route(): void
    {
        $this->get(route('admin.kalender-overhaul'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.kalender-overhaul'))
            ->assertRedirect(route($user->dashboardRouteName()));
    }
}
