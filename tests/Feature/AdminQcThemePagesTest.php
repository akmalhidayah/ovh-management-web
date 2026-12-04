<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQcThemePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_qc_and_commissioning_pages_render_new_theme(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        foreach (['admin.qc' => 'Quality Control', 'admin.commissioning' => 'Commissioning'] as $route => $title) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('assets/css/admin-qc-theme.css', false)
                ->assertSee('class="aqc-tabs"', false)
                ->assertSee($title)
                ->assertSee('Segarkan')
                ->assertSee('Rekap Peralatan per Area')
                ->assertSee('Progres per Area')
                ->assertSee('Formulir dengan Catatan')
                ->assertSee('Semua Status')
                ->assertSee('Semua Plant')
                ->assertSee('Semua Area')
                ->assertSee('Menampilkan 0 data');
        }
    }

    public function test_admin_template_pages_render_new_theme_with_status_counts(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        foreach (['admin.template-form-qc.index', 'admin.template-form-commissioning.index'] as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('assets/css/admin-qc-theme.css', false)
                ->assertSee('class="aqc-tabs"', false)
                ->assertSee('Template Siap Digunakan')
                ->assertSee('Draf Perlu Review')
                ->assertSee('aqc-chip-count', false)
                ->assertSee('Buat Template Manual');
        }
    }

    public function test_qc_tabs_only_show_menus_the_admin_role_may_open(): void
    {
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);

        $this->actingAs($approval)
            ->get(route('admin.qc'))
            ->assertOk()
            ->assertSee(route('admin.commissioning'), false)
            ->assertDontSee(route('admin.template-form-qc.index'), false)
            ->assertDontSee(route('admin.template-form-commissioning.index'), false);
    }
}
