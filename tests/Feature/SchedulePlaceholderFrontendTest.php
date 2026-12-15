<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulePlaceholderFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_sidebar_lists_all_six_submenus_in_order(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $workTypes = ['barang', 'jasa', 'capex', 'fabrikasi', 'pgo', 'notulensi-rapat'];

        $this->actingAs($admin)
            ->get(route('admin.schedule'))
            ->assertOk()
            ->assertSeeInOrder(array_map(
                fn (string $workType): string => 'href="'.route('admin.schedule', ['work_type' => $workType]).'"',
                $workTypes,
            ), false);
    }

    public function test_new_schedule_pages_show_their_dashboard_and_active_menu(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin);

        foreach ([
            'fabrikasi' => ['Rencana Kerja Fabrikasi', 'sf'],
            'pgo' => ['Rencana Kerja PGO', 'sp'],
            'notulensi-rapat' => ['Notulensi Rapat', 'sn'],
        ] as $workType => [$title, $prefix]) {
            $url = route('admin.schedule', ['work_type' => $workType]);
            $this->get($url)
                ->assertOk()
                ->assertSee('<title>'.$title.' - Overhaul PT. Semen Tonasa</title>', false)
                ->assertSee('href="'.$url.'" class="sidebar-sublink active"', false)
                ->assertSee('data-'.$prefix.' data-initial-tab="dashboard"', false)
                ->assertSee('/assets/js/schedule/'.$workType.'/schedule.js?v=', false);
        }
    }
}
