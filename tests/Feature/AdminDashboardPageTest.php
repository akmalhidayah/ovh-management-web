<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_new_layout_sections(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin', 'name' => 'Admin Overhaul']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Selamat Datang')
            ->assertSee('Admin Overhaul')
            ->assertSee('Segarkan')
            ->assertSee('Status Overhaul Terdekat')
            ->assertSee('Progres Pengadaan')
            ->assertSee('Progres Kesiapan')
            ->assertSee('Overhaul Berikutnya')
            ->assertSee('Kelola Informasi')
            ->assertSee('Kelola Informasi / Catatan')
            ->assertSee('id="adashNotesModal"', false)
            ->assertSee('data-adash-notes=', false)
            ->assertSee('Unduh PDF')
            ->assertSee('data-adash-chart', false)
            ->assertSee('assets/js/admin-dashboard.js', false);
    }

    public function test_admin_dashboard_ignores_unknown_year_filter(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $currentYear = (int) now()->year;

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['year' => '1999']))
            ->assertOk()
            ->assertViewHas('selectedYear', $currentYear);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['year' => $currentYear - 1]))
            ->assertOk()
            ->assertViewHas('selectedYear', $currentYear - 1);
    }

    public function test_non_admin_cannot_open_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect();
    }
}
