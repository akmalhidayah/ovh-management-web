<?php

namespace Tests\Feature\Schedule;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleFabrikasiBudget;
use App\Models\ScheduleFabrikasiNote;
use App\Models\ScheduleFabrikasiRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\AdminMenuPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class FabrikasiBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_enforce_authentication_usertype_and_admin_menu_permissions(): void
    {
        // Guest tidak terautentikasi ditolak 401.
        $this->getJson(route('admin.schedule.fabrikasi.data'))->assertUnauthorized();

        // User non-admin dialihkan ke dashboard user.
        $regularUser = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $this->actingAs($regularUser)
            ->getJson(route('admin.schedule.fabrikasi.data'))
            ->assertRedirect(route($regularUser->dashboardRouteName()));

        // Role approval tanpa menu planning.schedule diblokir 403.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)
            ->postJson(route('admin.schedule.fabrikasi.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'EP/DC',
                'amount' => 500000000,
            ])
            ->assertForbidden();

        // Role approval dengan izin planning.schedule tetap read-only.
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.schedule'],
        ]);

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.fabrikasi.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.fabrikasi.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'EP/DC',
                'amount' => 500000000,
            ])
            ->assertForbidden();
    }

    public function test_bootstrap_data_starts_clean_and_merges_woms_org_and_master_data(): void
    {
        WomsSection::query()->create([
            'woms_id' => 401,
            'name' => 'SEKSI WOMS FABRIKASI AKTIF',
            'present_in_source' => true,
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG FAB AKTIF',
            'section' => 'SEKSI ORG FAB AKTIF',
            'status' => 'active',
        ]);
        MasterDataRecord::query()->create([
            'document_category' => MasterDataRecord::CATEGORY_QC,
            'year' => '2026',
            'func_location' => 'ST-4305-EP-510',
            'equipment_no' => 'EQ-FAB-5100',
            'section_no' => '510EP01',
            'description' => 'ELECTROSTATIC PRECIPITATOR 510',
            'plant' => 'Tonasa 5',
            'area' => 'EP/DC',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.schedule.fabrikasi.data', ['year' => 2026]));

        $response->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.budgets', [])
            ->assertJsonPath('data.importantNotes', []);

        $plants = $response->json('data.plants');
        $this->assertContains('Tonasa 2/3', $plants);
        $this->assertContains('Packing Plant', $plants);

        $units = $response->json('data.units');
        $this->assertContains('SEKSI WOMS FABRIKASI AKTIF', $units);
        $this->assertContains('SEKSI ORG FAB AKTIF', $units);
        $this->assertContains('UNIT ORG FAB AKTIF', $units);

        $equipment = $response->json('data.equipmentCatalog.0');
        $this->assertSame('EQ-FAB-5100', $equipment['equipment_id']);
    }

    public function test_draft_vs_final_nested_materials_auto_sum_and_scope_readonly_protection(): void
    {
        $admin = $this->admin();

        // 1. Draft cukup year, plant, unit — status dipaksa Pending.
        $draft = $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => true,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'status' => 'Lanjut',
            'scope_of_work' => 'Lingkup awal draf fabrikasi dinding MBF.',
        ]);

        $draft->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.drawing_status', ScheduleFabrikasiRequest::DRAWING_NOT_UPLOADED);

        // 2. Final dengan rincian kebutuhan material bersarang -> total_price otomatis dari SUM(materials.total_price).
        $created = $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'work_type' => 'Fabrikasi',
            'executor' => 'BMS',
            'pic_user' => 'Syarifuddin',
            'pic_phone' => '081234567890',
            'material_no' => '5100017728',
            'short_text' => 'FABRICATION HOPPER EP 5',
            'scope_of_work' => 'Pembuatan hopper EP 5 sesuai gambar kerja rev-2.',
            'qty' => 1,
            'uom' => 'LOT',
            'price' => 1000000, // Diabaikan untuk total_price karena materials diisi!
            'status' => 'Lanjut',
            'stage' => 'Welding & Assembly',
            'materials' => [
                ['material_no' => '5100017649', 'description' => 'PLATE STEEL 8MM', 'qty' => 4, 'uom' => 'EA', 'unit_price' => 10000000],
                ['material_no' => '5100040139', 'description' => 'WEAR PLATE 3MM', 'qty' => 2, 'uom' => 'EA', 'unit_price' => 15000000],
            ],
        ]);

        // SUM = (4 * 10jt) + (2 * 15jt) = 70jt.
        $created->assertCreated()
            ->assertJsonPath('record.total_price', 70000000)
            ->assertJsonPath('record.approved_total_price', 70000000)
            ->assertJsonPath('record.executor', 'BMS')
            ->assertJsonPath('record.pic_user', 'Syarifuddin')
            ->assertJsonPath('record.materials_count', 2)
            ->assertJsonPath('record.scope_of_work', 'Pembuatan hopper EP 5 sesuai gambar kerja rev-2.');

        $requestId = (int) $created->json('record.id');
        $this->assertDatabaseCount('schedule_fabrikasi_materials', 2);

        // 3. Proteksi read-only Scope Pekerjaan saat evaluasi (evaluation_mode=true / sudah dievaluasi).
        $evaluated = $this->actingAs($admin)->putJson(route('admin.schedule.fabrikasi.requests.update', $requestId), [
            'is_draft' => false,
            'evaluation_mode' => true,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'work_type' => 'Fabrikasi',
            'executor' => 'BMS',
            'material_no' => '5100017728',
            'short_text' => 'FABRICATION HOPPER EP 5',
            'scope_of_work' => 'COBA DIUBAH DIAM-DIAM SAAT EVALUASI',
            'qty' => 1,
            'uom' => 'LOT',
            'price' => 1000000,
            'status' => 'Lanjut',
            'stage' => 'QC & Siap Pasang',
            'evaluation_note' => 'Sudah selesai QC.',
        ]);

        // Scope asli wajib terjaga tidak berubah!
        $evaluated->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Pembuatan hopper EP 5 sesuai gambar kerja rev-2.')
            ->assertJsonPath('record.stage', 'QC & Siap Pasang');

        // 3b. Ajuan buatan Admin yang masih Pending & belum dievaluasi tetap boleh diperbaiki typo scope-nya (scope_locked = false).
        $adminPending = $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'work_type' => 'Fabrikasi',
            'material_no' => '5100017799',
            'short_text' => 'CHUTE PENDING TYPO',
            'scope_of_work' => 'Typo lingkup awal',
            'qty' => 1,
            'uom' => 'EA',
            'price' => 5000000,
            'status' => 'Pending',
        ]);
        $adminPending->assertCreated()->assertJsonPath('record.scope_locked', false);

        $this->actingAs($admin)->putJson(route('admin.schedule.fabrikasi.requests.update', (int) $adminPending->json('record.id')), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'work_type' => 'Fabrikasi',
            'material_no' => '5100017799',
            'short_text' => 'CHUTE PENDING TYPO',
            'scope_of_work' => 'Lingkup awal sudah diperbaiki',
            'qty' => 1,
            'uom' => 'EA',
            'price' => 5000000,
            'status' => 'Pending',
        ])->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Lingkup awal sudah diperbaiki')
            ->assertJsonPath('record.scope_locked', false);

        // 4. Ajuan bersumber dari user_portal juga wajib terkunci scope_of_work-nya bahkan tanpa flag evaluation_mode.
        $portalRecord = ScheduleFabrikasiRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. KCM 4/5',
            'work_type' => 'Jasa Fabrikasi',
            'material_no' => '5100017775',
            'short_text' => 'CHUTE DISCHARGE KCM',
            'scope_of_work' => 'Lingkup resmi dari portal user.',
            'qty' => 2,
            'uom' => 'EA',
            'price' => 20000000,
            'total_price' => 40000000,
            'status' => 'Pending',
            'source' => ScheduleFabrikasiRequest::SOURCE_USER_PORTAL,
            'is_draft' => false,
        ]);

        $this->actingAs($admin)->putJson(route('admin.schedule.fabrikasi.requests.update', $portalRecord->id), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. KCM 4/5',
            'work_type' => 'Jasa Fabrikasi',
            'executor' => 'PKM',
            'material_no' => '5100017775',
            'short_text' => 'CHUTE DISCHARGE KCM',
            'scope_of_work' => 'Teks baru yang harus ditolak',
            'qty' => 2,
            'uom' => 'EA',
            'price' => 20000000,
            'status' => 'Lanjut',
            'qty_approved' => 2,
            'price_approved' => 20000000,
        ])->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Lingkup resmi dari portal user.')
            ->assertJsonPath('record.executor', 'PKM');
    }

    public function test_dashboard_executors_bms_pkm_and_percentage_fallback_with_overrun_sorting(): void
    {
        $admin = $this->admin();

        // Buat 2 ajuan (1 BMS Disetujui 100jt, 1 PKM Pending 100jt) tanpa pagu terlebih dahulu.
        $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'UNIT FAB OVERRUN',
            'work_type' => 'Fabrikasi',
            'executor' => 'BMS',
            'material_no' => 'M-FAB-1',
            'short_text' => 'HOPPER A',
            'qty' => 10,
            'uom' => 'EA',
            'price' => 10000000,
            'qty_approved' => 10,
            'price_approved' => 10000000,
            'status' => 'Lanjut',
            'stage' => 'Cutting & Bending',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'UNIT FAB SESUAI',
            'work_type' => 'Jasa Fabrikasi',
            'executor' => 'PKM',
            'material_no' => 'M-FAB-2',
            'short_text' => 'DUCTING B',
            'qty' => 10,
            'uom' => 'EA',
            'price' => 10000000,
            'status' => 'Pending',
            'stage' => 'Welding & Assembly',
        ])->assertCreated();

        // Tanpa pagu -> fallback Disetujui (100jt) / Total Ajuan (200jt) = 50%.
        $noBudget = $this->actingAs($admin)
            ->getJson(route('admin.schedule.fabrikasi.data', ['year' => 2026]))
            ->assertOk();

        $this->assertSame('requested', $noBudget->json('data.dashboard.percent_source'));
        $this->assertEquals(50.0, $noBudget->json('data.dashboard.approved_percent'));
        $this->assertSame(1, $noBudget->json('data.dashboard.bms_count'));
        $this->assertSame(1, $noBudget->json('data.dashboard.pkm_count'));
        $this->assertEquals(100000000, $noBudget->json('data.dashboard.executors.BMS.approved'));

        // Tambahkan pagu: Overrun = 50jt (200% Melebihi), Sesuai = 200jt (50% Sesuai). Total pagu = 250jt -> 100/250 = 40%.
        $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'UNIT FAB OVERRUN',
            'amount' => 50000000,
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'UNIT FAB SESUAI',
            'amount' => 200000000,
        ])->assertCreated();

        $withBudget = $this->actingAs($admin)
            ->getJson(route('admin.schedule.fabrikasi.data', ['year' => 2026]))
            ->assertOk();

        $this->assertSame('budget', $withBudget->json('data.dashboard.percent_source'));
        $this->assertEquals(40.0, $withBudget->json('data.dashboard.approved_percent'));

        $recap = $withBudget->json('data.budgetRecap');
        $this->assertSame('UNIT FAB OVERRUN', $recap[0]['unit']);
        $this->assertSame('Melebihi', $recap[0]['requested_status']);
        $this->assertSame('UNIT FAB SESUAI', $recap[1]['unit']);
        $this->assertSame('Sesuai', $recap[1]['requested_status']);
    }

    public function test_drawing_upload_auto_status_and_authorized_download(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        // Tolak file berbahaya.
        $evil = UploadedFile::fake()->createWithContent('bad.php', '<?php system("id");');
        $this->actingAs($admin)->post(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => 1,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'drawing' => $evil,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('drawing');

        // Unggah file PDF valid -> drawing_status otomatis 'Sudah Diunggah'.
        $validPdf = UploadedFile::fake()->createWithContent('gambar-kerja-hopper.pdf', "%PDF-1.4\n%Fabrikasi drawing");
        $created = $this->actingAs($admin)->post(route('admin.schedule.fabrikasi.requests.store'), [
            'is_draft' => 0,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'work_type' => 'Fabrikasi',
            'material_no' => '5100017649',
            'short_text' => 'PLATE STEEL 8MM',
            'qty' => 4,
            'uom' => 'EA',
            'price' => 10000000,
            'status' => 'Pending',
            'drawing' => $validPdf,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('record.drawing_status', ScheduleFabrikasiRequest::DRAWING_UPLOADED);

        $recordId = (int) $created->json('record.id');
        $record = ScheduleFabrikasiRequest::query()->findOrFail($recordId);
        $this->assertStringStartsWith('schedule/fabrikasi/drawings/2026/', (string) $record->drawing_path);
        Storage::disk('local')->assertExists($record->drawing_path);

        // Download terotorisasi berhasil.
        $this->actingAs($admin)
            ->get(route('admin.schedule.fabrikasi.requests.drawing', $record))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Hapus ajuan menghapus file drawing & nested materials (cascade).
        $storedPath = $record->drawing_path;
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.fabrikasi.requests.destroy', $record))
            ->assertNoContent();
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_budget_crud_anti_duplicate_and_notes_crud_with_500_char_limit(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Crusher & Conv. Maint.',
            'amount' => 3400000000,
        ])->assertCreated();

        $budgetId = (int) $created->json('record.id');

        // Duplikasi beda huruf/spasi wajib ditolak 422.
        $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => '  CRUSHER &   CONV. MAINT. ',
            'amount' => 3600000000,
        ])->assertUnprocessable()->assertJsonValidationErrors('unit');

        // Batas 500 karakter catatan wajib ditegakkan.
        $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.notes.store'), [
            'scope' => ScheduleFabrikasiNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => str_repeat('k', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors('content');

        // Catatan valid pada scope budget & important.
        $note = $this->actingAs($admin)->postJson(route('admin.schedule.fabrikasi.notes.store'), [
            'scope' => ScheduleFabrikasiNote::SCOPE_BUDGET,
            'reference_id' => $budgetId,
            'note_date' => '2026-11-21',
            'status' => 'In Progress',
            'content' => 'Menunggu finalisasi pagu workshop.',
        ])->assertCreated();

        $noteId = (int) $note->json('record.id');
        $this->actingAs($admin)->putJson(route('admin.schedule.fabrikasi.notes.update', $noteId), [
            'note_date' => '2026-11-22',
            'status' => 'Selesai',
            'content' => 'Pagu workshop disetujui.',
        ])->assertOk()->assertJsonPath('record.status', 'Selesai');

        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.fabrikasi.notes.destroy', $noteId))
            ->assertNoContent();
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.fabrikasi.budgets.destroy', $budgetId))
            ->assertNoContent();
    }

    public function test_excel_and_pdf_exports_cover_all_tabs_and_detail_sheet(): void
    {
        $admin = $this->admin();

        ScheduleFabrikasiBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'unit_normalized' => ScheduleFabrikasiBudget::normalizeUnit('EP/DC'),
            'amount' => 2850000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $req = ScheduleFabrikasiRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'EP/DC',
            'work_type' => 'Fabrikasi',
            'executor' => 'BMS',
            'pic_user' => 'Syarifuddin',
            'pic_phone' => '081234567890',
            'material_no' => '5100017728',
            'short_text' => '=HYPERLINK("http://evil.test","PLATE SS")',
            'scope_of_work' => 'Fabrikasi dinding MBF.',
            'qty' => 3,
            'uom' => 'EA',
            'price' => 52000000,
            'total_price' => 156000000,
            'qty_approved' => 3,
            'price_approved' => 52000000,
            'approved_total_price' => 156000000,
            'stage' => 'Welding & Assembly',
            'bom_status' => 'OK',
            'drawing_status' => ScheduleFabrikasiRequest::DRAWING_NOT_UPLOADED,
            'status' => 'Lanjut',
            'is_draft' => false,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $req->materials()->create([
            'material_no' => '5100017649',
            'description' => 'PLATE STEEL 8MM',
            'qty' => 2,
            'uom' => 'EA',
            'unit_price' => 10000000,
            'total_price' => 20000000,
            'sort_order' => 0,
        ]);

        ScheduleFabrikasiNote::query()->create([
            'scope' => ScheduleFabrikasiNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => 'Catatan ekspor fabrikasi valid.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // 1. Excel mode rincian lengkap (A..AN) + anti formula injection.
        $excelDetail = $this->actingAs($admin)->get(route('admin.schedule.fabrikasi.export.excel', [
            'tab' => 'rekap',
            'mode' => 'detail',
            'year' => 2026,
        ]));
        $excelDetail->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->loadSpreadsheet($excelDetail)->getActiveSheet();
        $this->assertSame('AN', $sheet->getHighestColumn());
        $this->assertSame('=HYPERLINK("http://evil.test","PLATE SS")', $sheet->getCell('R6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('R6')->getDataType());

        // 2. Excel seluruh tab lain.
        foreach (['disetujui', 'dibatalkan', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $this->actingAs($admin)->get(route('admin.schedule.fabrikasi.export.excel', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        // 3. Export PDF DomPDF pada seluruh tab.
        foreach (['disetujui', 'dibatalkan', 'rekap', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $pdfResponse = $this->actingAs($admin)->get(route('admin.schedule.fabrikasi.export.pdf', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]));
            $pdfResponse->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
        }
    }

    private function admin(): User
    {
        return User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
    }

    private function loadSpreadsheet(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'sf-xlsx-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }
}
