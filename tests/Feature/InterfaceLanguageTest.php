<?php

namespace Tests\Feature;

use App\Http\Middleware\SetInterfaceLocale;
use App\Models\User;
use App\Support\AdminMenuPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_switch_language_from_the_header_and_keep_the_schedule_tab(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin);
        $barang = route('admin.schedule', ['work_type' => 'barang', 'tab' => 'rekap']);

        $this->get($barang)->assertOk()
            ->assertSeeInOrder(['bi-bell', 'data-interface-language', '🇮🇩', '🇬🇧', 'topbar-account-btn'], false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('action="'.route('preferences.language').'"', false)
            ->assertSee('data-sb-edit-text="title">Kelola Ajuan Barang</h2>', false)
            ->assertDontSee('data-sb-edit-language', false);

        $this->from($barang)->post(route('preferences.language'), ['locale' => 'en'])
            ->assertRedirect($barang)
            ->assertSessionHas(SetInterfaceLocale::SESSION_KEY, 'en');

        $this->get($barang)->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Materials Work Plan')
            ->assertSee('data-sb-tab="rekap">Request Summary</button>', false)
            ->assertSee('>Materials Requests</h2>', false)
            ->assertSee('>Request Status</th>', false)
            ->assertSee('>Show Details</span>', false)
            ->assertSee('data-initial-tab="rekap"', false)
            ->assertSee('data-sb-edit-text="title">Manage Material Requests</h2>', false)
            ->assertSee('<option value="Lanjut" data-sb-edit-text="approved">Approved</option>', false);

        foreach (['jasa' => ['Services Work Plan', 'Service Requests'], 'capex' => ['Capex Work Plan', 'Capex Requests'], 'fabrikasi' => ['Fabrication Work Plan', 'Fabrication Requests'], 'pgo' => ['PGO Work Plan', 'PGO Requests'], 'notulensi-rapat' => ['Meeting Minutes', 'Meeting Minutes List']] as $type => [$title, $section]) {
            $this->get(route('admin.schedule', ['work_type' => $type]))->assertOk()
                ->assertSee('<title>'.$title.' - Overhaul PT. Semen Tonasa</title>', false)
                ->assertSee($section)
                ->assertSee('>Year</span>', false)
                ->assertSee('>All Plants</option>', false);
        }

        $this->from($barang)->post(route('preferences.language'), ['locale' => 'id'])
            ->assertRedirect($barang)
            ->assertSessionHas(SetInterfaceLocale::SESSION_KEY, 'id');

        $this->get($barang)->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('data-sb-tab="rekap">Rekap Ajuan</button>', false);
    }

    public function test_user_header_uses_the_same_language_preference(): void
    {
        $user = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $dashboard = route('user.qc.dashboard');

        $this->actingAs($user)->from($dashboard)->post(route('preferences.language'), ['locale' => 'en'])
            ->assertRedirect($dashboard);

        $this->get($dashboard)->assertOk()
            ->assertSeeInOrder(['bi-bell', 'data-interface-language', '🇮🇩', '🇬🇧', 'inspector-user-chip'], false)
            ->assertSee('QC History');
    }

    public function test_english_covers_dashboard_overhaul_and_inspection_menu_contents(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin)->withSession([SetInterfaceLocale::SESSION_KEY => 'en']);

        foreach ([
            'admin.dashboard' => 'Procurement Progress',
            'admin.kalender-overhaul' => 'Create Schedule',
            'admin.qc' => 'Equipment Summary by Area',
            'admin.commissioning' => 'Equipment Summary by Area',
            'admin.template-form-qc.index' => 'Ready-to-Use Templates',
            'admin.template-form-commissioning.index' => 'Ready-to-Use Templates',
        ] as $route => $copy) {
            $this->get(route($route))->assertOk()->assertSee($copy);
        }
    }

    public function test_invalid_language_and_external_referrer_are_handled(): void
    {
        $url = route('preferences.language');
        $this->postJson($url, ['locale' => 'en'])->assertUnauthorized();

        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin)->withSession([SetInterfaceLocale::SESSION_KEY => 'en'])
            ->postJson($url, ['locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('locale')
            ->assertSessionHas(SetInterfaceLocale::SESSION_KEY, 'en');

        $this->from('https://external.example/path')->post($url, ['locale' => 'id'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_existing_barang_preference_and_route_remain_compatible(): void
    {
        $url = route('admin.schedule.barang.form-language');
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin)->withSession(['schedule.barang.form_locale' => 'en'])
            ->get(route('admin.schedule'))->assertOk()
            ->assertSee('<html lang="en">', false);

        $this->postJson($url, ['locale' => 'id'])->assertNoContent()
            ->assertSessionHas(SetInterfaceLocale::SESSION_KEY, 'id');

        AdminMenuPermissions::setPermissions(['admin' => ['dashboard.dashboard']]);
        $this->postJson($url, ['locale' => 'en'])->assertForbidden()
            ->assertSessionHas(SetInterfaceLocale::SESSION_KEY, 'id');
    }
}
