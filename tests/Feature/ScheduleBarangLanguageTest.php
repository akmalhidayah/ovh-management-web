<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminMenuPermissions;
use App\Support\Schedule\Barang\AjuanForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleBarangLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_language_is_used_to_render_the_barang_form(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        $this->actingAs($admin);

        $this->get(route('admin.schedule'))->assertOk()
            ->assertSee('data-sb-edit-text="title">Kelola Ajuan Barang</h2>', false)
            ->assertSee('data-save-url="'.route('admin.schedule.barang.form-language', [], false).'"', false);

        $this->postJson(route('admin.schedule.barang.form-language'), ['locale' => 'en'])
            ->assertNoContent()
            ->assertSessionHas(AjuanForm::LOCALE_SESSION_KEY, 'en');

        $this->get(route('admin.schedule', ['tab' => 'rekap']))->assertOk()
            ->assertSee('aria-labelledby="sb-edit-title" lang="en"', false)
            ->assertSee('data-sb-edit-text="title">Manage Material Requests</h2>', false)
            ->assertSee('<option value="en" lang="en" selected>English</option>', false)
            ->assertSee('<option value="Lanjut" data-sb-edit-text="approved">Approved</option>', false);

        $this->get(route('admin.schedule', ['work_type' => 'jasa']))->assertOk()
            ->assertSee('Kelola Ajuan Jasa')
            ->assertDontSee('data-sb-edit-language', false);

        $this->postJson(route('admin.schedule.barang.form-language'), ['locale' => 'id'])
            ->assertNoContent()
            ->assertSessionHas(AjuanForm::LOCALE_SESSION_KEY, 'id');

        $this->get(route('admin.schedule'))->assertOk()
            ->assertSee('data-sb-edit-text="title">Kelola Ajuan Barang</h2>', false);
    }

    public function test_unsupported_language_leaves_the_saved_preference_unchanged(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $this->actingAs($admin)->withSession([AjuanForm::LOCALE_SESSION_KEY => 'en'])
            ->postJson(route('admin.schedule.barang.form-language'), ['locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('locale')
            ->assertSessionHas(AjuanForm::LOCALE_SESSION_KEY, 'en');
    }

    public function test_saving_language_requires_schedule_menu_access(): void
    {
        $url = route('admin.schedule.barang.form-language');
        $this->postJson($url, ['locale' => 'en'])->assertUnauthorized();

        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
        AdminMenuPermissions::setPermissions(['admin' => ['dashboard.dashboard']]);

        $this->actingAs($admin)->postJson($url, ['locale' => 'en'])
            ->assertForbidden()
            ->assertSessionMissing(AjuanForm::LOCALE_SESSION_KEY);
    }
}
