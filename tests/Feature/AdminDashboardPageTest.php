<?php

namespace Tests\Feature;

use App\Models\OverhaulNote;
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
            ->assertSee('Belum ada informasi.')
            ->assertSee('Kelola Informasi')
            ->assertSee('Kelola Informasi / Catatan')
            ->assertSee('id="adashNotesModal"', false)
            ->assertSee('data-adash-notes=', false)
            ->assertSee('data-adash-notes-api="'.route('admin.kalender-overhaul').'"', false)
            ->assertSee('Unduh PDF')
            ->assertSee('data-adash-chart', false)
            ->assertSee('assets/js/admin-dashboard.js', false);
    }

    public function test_admin_dashboard_displays_latest_planning_notes_and_hides_editor_for_read_only_role(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);

        OverhaulNote::create([
            'context' => 'overhaul',
            'note_date' => '2026-12-01',
            'body' => 'Catatan lama ke-4 yang tidak tampil di ringkasan kartu',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        OverhaulNote::create([
            'context' => 'overhaul',
            'note_date' => '2026-12-05',
            'body' => 'Kiln Tonasa 5 siap inspeksi awal',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        OverhaulNote::create([
            'context' => 'barang',
            'note_date' => '2026-12-06',
            'body' => 'PO refractory sudah terbit',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        OverhaulNote::create([
            'context' => 'jasa',
            'note_date' => '2026-12-07',
            'body' => 'Kontrak vendor mekanikal ditandatangani',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('notes', fn (array $notes): bool => count($notes) === 4)
            ->assertSee('Pengadaan Jasa')
            ->assertSee('Kontrak vendor mekanikal ditandatangani')
            ->assertSee('Pengadaan Barang')
            ->assertSee('PO refractory sudah terbit')
            ->assertSee('Rencana Overhaul')
            ->assertSee('Kiln Tonasa 5 siap inspeksi awal')
            ->assertDontSee('Belum ada informasi.');

        $this->actingAs($approval)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kontrak vendor mekanikal ditandatangani')
            ->assertDontSee('Kelola Informasi')
            ->assertDontSee('id="adashNotesModal"', false);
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
