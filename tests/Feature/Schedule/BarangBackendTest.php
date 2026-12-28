<?php

namespace Tests\Feature\Schedule;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleBarangBudget;
use App\Models\ScheduleBarangNote;
use App\Models\ScheduleBarangRequest;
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

class BarangBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_enforce_authentication_usertype_and_admin_menu_permissions(): void
    {
        // Guest tidak terautentikasi ditolak (401 pada JSON).
        $this->getJson(route('admin.schedule.barang.data'))->assertUnauthorized();

        // User non-admin dialihkan ke dashboard user.
        $regularUser = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $this->actingAs($regularUser)
            ->getJson(route('admin.schedule.barang.data'))
            ->assertRedirect(route($regularUser->dashboardRouteName()));

        // Role approval tanpa menu planning.schedule diblokir 403.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)
            ->postJson(route('admin.schedule.barang.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'unit' => 'SEKSI PEMEL. MESIN KCM 4/5',
                'amount' => 100000000,
            ])
            ->assertForbidden();

        // Role approval yang diberi menu planning.schedule tetap read-only (boleh baca/ekspor, dilarang mutasi).
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.schedule'],
        ]);

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.barang.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.barang.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'unit' => 'SEKSI PEMEL. MESIN KCM 4/5',
                'amount' => 100000000,
            ])
            ->assertForbidden();
    }

    public function test_bootstrap_data_starts_clean_and_merges_woms_org_and_master_data(): void
    {
        WomsSection::query()->create([
            'woms_id' => 101,
            'name' => 'SEKSI WOMS AKTIF',
            'present_in_source' => true,
        ]);
        WomsSection::query()->create([
            'woms_id' => 102,
            'name' => 'SEKSI WOMS HILANG',
            'present_in_source' => false,
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG AKTIF',
            'section' => 'SEKSI ORG AKTIF',
            'status' => 'active',
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG NONAKTIF',
            'section' => 'SEKSI ORG NONAKTIF',
            'status' => 'inactive',
        ]);
        MasterDataRecord::query()->create([
            'document_category' => MasterDataRecord::CATEGORY_QC,
            'year' => '2026',
            'func_location' => 'ST-4304-RM-421',
            'equipment_no' => 'EQ-T4-9001',
            'section_no' => '421RM01',
            'description' => 'RAW MILL 421',
            'plant' => 'Tonasa 4',
            'area' => 'Raw Mill',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.schedule.barang.data', ['year' => 2026]));

        $response->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.budgets', [])
            ->assertJsonPath('data.importantNotes', []);

        $units = $response->json('data.units');
        $this->assertContains('SEKSI WOMS AKTIF', $units);
        $this->assertNotContains('SEKSI WOMS HILANG', $units);
        $this->assertContains('SEKSI ORG AKTIF', $units);
        $this->assertContains('UNIT ORG AKTIF', $units);
        $this->assertNotContains('SEKSI ORG NONAKTIF', $units);

        $equipment = $response->json('data.equipmentCatalog.0');
        $this->assertSame('EQ-T4-9001', $equipment['equipment_id']);
        $this->assertSame('ST-4304-RM-421', $equipment['functional_location']);
        $this->assertSame('RAW MILL 421', $equipment['equipment_description']);
    }

    public function test_draft_and_final_request_lifecycle_with_server_side_calculations(): void
    {
        $admin = $this->admin();

        // 1. Simpan Draft cukup year, unit, plant — status dipaksa Pending.
        $draftResponse = $this->actingAs($admin)->postJson(route('admin.schedule.barang.requests.store'), [
            'is_draft' => true,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. MESIN RM 4/5',
            'status' => 'Lanjut',
            'qty' => 2,
            'price' => 5000000,
        ]);

        $draftResponse->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.total_price', 10000000)
            ->assertJsonPath('record.approved_total_price', 0);

        $requestId = (int) $draftResponse->json('record.id');

        // 2. Final dengan qty_approved > qty wajib ditolak 422.
        $this->actingAs($admin)->putJson(route('admin.schedule.barang.requests.update', $requestId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. MESIN RM 4/5',
            'short_text' => 'BEARING SPHERICAL ROLLER 22320',
            'qty_bom' => 4,
            'qty' => 3,
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 5,
            'price_approved' => 9500000,
        ])->assertUnprocessable()->assertJsonValidationErrors('qty_approved');

        // 3. Final status Lanjut dengan qty <= qty_bom: bom_status otomatis OK & total dihitung server-side.
        $approvedResponse = $this->actingAs($admin)->putJson(route('admin.schedule.barang.requests.update', $requestId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. MESIN RM 4/5',
            'material_no' => '1000889911',
            'short_text' => 'BEARING SPHERICAL ROLLER 22320',
            'uom' => 'PCE',
            'order' => 'ORD-8899',
            'qty_bom' => 4,
            'qty' => 3,
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 2,
            'price_approved' => 9500000,
            'stage' => 'Tahap 1',
            'brand_policy' => 'Sama dengan Existing',
            'category' => 'Overhaul',
            'bom_status' => 'NO', // Diabaikan karena server auto-compute qty (3) <= qty_bom (4) => OK.
        ]);

        $approvedResponse->assertOk()
            ->assertJsonPath('record.is_draft', false)
            ->assertJsonPath('record.order', 'ORD-8899')
            ->assertJsonPath('record.total_price', 30000000)
            ->assertJsonPath('record.approved_total_price', 19000000)
            ->assertJsonPath('record.bom_status', 'OK')
            ->assertJsonPath('record.status', 'Lanjut');

        $this->assertDatabaseHas('schedule_barang_requests', [
            'id' => $requestId,
            'order_no' => 'ORD-8899',
            'bom_status' => 'OK',
            'evaluated_by' => $admin->id,
        ]);

        // 4. Final dengan qty > qty_bom => bom_status otomatis NO.
        $overBom = $this->actingAs($admin)->postJson(route('admin.schedule.barang.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. MESIN RM 4/5',
            'short_text' => 'V-BELT B-85',
            'qty_bom' => 2,
            'qty' => 5,
            'price' => 1000000,
            'status' => 'Pending',
            'bom_status' => 'OK',
        ]);

        $overBom->assertCreated()
            ->assertJsonPath('record.bom_status', 'NO')
            ->assertJsonPath('record.total_price', 5000000)
            ->assertJsonPath('record.approved_total_price', 0);

        // 5. Final status Batal => bom_status dipaksa NO & approved_total_price = 0.
        $cancelled = $this->actingAs($admin)->postJson(route('admin.schedule.barang.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'short_text' => 'OIL SEAL NBR',
            'qty_bom' => 10,
            'qty' => 4,
            'price' => 2000000,
            'status' => 'Batal',
            'bom_status' => 'OK',
        ]);

        $cancelled->assertCreated()
            ->assertJsonPath('record.status', 'Batal')
            ->assertJsonPath('record.bom_status', 'NO')
            ->assertJsonPath('record.approved_total_price', 0);

        // Histori material otomatis muncul di materialCatalog.
        $state = $this->actingAs($admin)->getJson(route('admin.schedule.barang.data', ['year' => 2026]));
        $materialNumbers = array_column($state->json('data.materialCatalog'), 'material_no');
        $this->assertContains('1000889911', $materialNumbers);

        // Hapus ajuan.
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.barang.requests.destroy', $requestId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_barang_requests', ['id' => $requestId]);
    }

    public function test_dashboard_metrics_plant_percentage_and_overrun_sorting(): void
    {
        $admin = $this->admin();

        // Pagu Unit A = 100jt, Ajuan = 150jt (150% Melebihi), Disetujui = 120jt (120% Melebihi)
        $this->actingAs($admin)->postJson(route('admin.schedule.barang.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT OVERRUN',
            'amount' => 100000000,
        ])->assertCreated();

        // Pagu Unit B = 200jt, Ajuan = 100jt (50% Sesuai), Disetujui = 80jt (40% Sesuai)
        $this->actingAs($admin)->postJson(route('admin.schedule.barang.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT SESUAI',
            'amount' => 200000000,
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.barang.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT OVERRUN',
            'short_text' => 'ITEM OVERRUN',
            'qty' => 15,
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 12,
            'price_approved' => 10000000,
            'stage' => 'Tahap 1',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.barang.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT SESUAI',
            'short_text' => 'ITEM SESUAI',
            'qty' => 10,
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 8,
            'price_approved' => 10000000,
            'stage' => 'Tahap 2',
        ])->assertCreated();

        $response = $this->actingAs($admin)
            ->getJson(route('admin.schedule.barang.data', ['year' => 2026]))
            ->assertOk();

        // Persentase Anggaran = (200jt / 300jt) * 100% = 66.7%
        $this->assertSame(66.7, $response->json('data.dashboard.approved_percent'));

        // Ajuan Tiap Pabrik Tonasa 4 = (Disetujui Pabrik 200jt / Ajuan Pabrik 250jt) * 100% = 80%
        $tonasa4 = collect($response->json('data.dashboard.plants'))->firstWhere('plant', 'Tonasa 4');
        $this->assertNotNull($tonasa4);
        $this->assertEquals(80.0, $tonasa4['percent']);

        // Rekap Ajuan Unit Kerja terurut dari overrun tertinggi (UNIT OVERRUN 150%) ke terendah (UNIT SESUAI 50%).
        $recap = $response->json('data.budgetRecap');
        $this->assertSame('UNIT OVERRUN', $recap[0]['unit']);
        $this->assertSame('Melebihi', $recap[0]['requested_status']);
        $this->assertSame('UNIT SESUAI', $recap[1]['unit']);
        $this->assertSame('Sesuai', $recap[1]['requested_status']);
    }

    public function test_drawing_upload_validation_and_authorized_download(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        // Tolak file berbahaya berkedok .dwg / ekstensi tidak diizinkan.
        $invalidFile = UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;');
        $this->actingAs($admin)->post(route('admin.schedule.barang.requests.store'), [
            'is_draft' => 1,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. EP/DC',
            'drawing' => $invalidFile,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('drawing');

        // Unggah file PDF valid.
        $validPdf = UploadedFile::fake()->createWithContent('sketsa-komponen.pdf', "%PDF-1.4\n%Test drawing");
        $created = $this->actingAs($admin)->post(route('admin.schedule.barang.requests.store'), [
            'is_draft' => 0,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. EP/DC',
            'short_text' => 'ELECTRODE EP',
            'qty' => 2,
            'price' => 1500000,
            'status' => 'Pending',
            'drawing' => $validPdf,
        ], ['Accept' => 'application/json'])->assertCreated();

        $recordId = (int) $created->json('record.id');
        $record = ScheduleBarangRequest::query()->findOrFail($recordId);
        $this->assertNotNull($record->drawing_path);
        Storage::disk('local')->assertExists($record->drawing_path);

        // Download terotorisasi berhasil.
        $download = $this->actingAs($admin)
            ->get(route('admin.schedule.barang.requests.drawing', $record));
        $download->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Hapus ajuan juga menghapus file drawing dari disk private.
        $storedPath = $record->drawing_path;
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.barang.requests.destroy', $record))
            ->assertNoContent();
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_budget_crud_rejects_duplicates_case_and_space_insensitively(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)->postJson(route('admin.schedule.barang.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Seksi Pemel. Mesin FM 4/5',
            'amount' => 1250000000,
        ])->assertCreated();

        $budgetId = (int) $created->json('record.id');

        // Duplikasi dengan huruf besar/spasi ekstra wajib ditolak 422.
        $this->actingAs($admin)->postJson(route('admin.schedule.barang.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => '  SEKSI PEMEL.   MESIN FM 4/5 ',
            'amount' => 1500000000,
        ])->assertUnprocessable()->assertJsonValidationErrors('unit');

        // Update pagu sendiri diperbolehkan.
        $this->actingAs($admin)->putJson(route('admin.schedule.barang.budgets.update', $budgetId), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Seksi Pemel. Mesin FM 4/5',
            'amount' => 1750000000,
        ])->assertOk()->assertJsonPath('record.amount', 1750000000);

        // Delete pagu berhasil (204).
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.barang.budgets.destroy', $budgetId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_barang_budgets', ['id' => $budgetId]);
    }

    public function test_notes_crud_across_scopes_and_enforces_500_char_limit(): void
    {
        $admin = $this->admin();
        $budget = ScheduleBarangBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. RM 4/5',
            'unit_normalized' => ScheduleBarangBudget::normalizeUnit('SEKSI PEMEL. RM 4/5'),
            'amount' => 500000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $barangRequest = ScheduleBarangRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. RM 4/5',
            'short_text' => 'ROLLER TIRE',
            'qty' => 1,
            'price' => 100000000,
            'total_price' => 100000000,
            'status' => 'Pending',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Batas 500 karakter wajib ditegakkan.
        $this->actingAs($admin)->postJson(route('admin.schedule.barang.notes.store'), [
            'scope' => ScheduleBarangNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-20',
            'status' => 'Penting',
            'content' => str_repeat('x', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors('content');

        // Scope important, request, budget berhasil dibuat & diambil.
        $important = $this->actingAs($admin)->postJson(route('admin.schedule.barang.notes.store'), [
            'scope' => ScheduleBarangNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-20',
            'status' => 'Penting',
            'content' => 'Periksa kelengkapan BOM sebelum FGD.',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.barang.notes.store'), [
            'scope' => ScheduleBarangNote::SCOPE_REQUEST,
            'reference_id' => $barangRequest->id,
            'note_date' => '2026-11-21',
            'status' => 'In Progress',
            'content' => 'Menunggu konfirmasi vendor.',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.barang.notes.store'), [
            'scope' => ScheduleBarangNote::SCOPE_BUDGET,
            'reference_id' => $budget->id,
            'note_date' => '2026-11-22',
            'status' => 'Selesai',
            'content' => 'Pagu disepakati.',
        ])->assertCreated();

        $this->actingAs($admin)
            ->getJson(route('admin.schedule.barang.notes.index', [
                'scope' => ScheduleBarangNote::SCOPE_REQUEST,
                'reference_id' => $barangRequest->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'notes')
            ->assertJsonPath('notes.0.content', 'Menunggu konfirmasi vendor.');

        $noteId = (int) $important->json('record.id');
        $this->actingAs($admin)->putJson(route('admin.schedule.barang.notes.update', $noteId), [
            'note_date' => '2026-11-25',
            'status' => 'Selesai',
            'content' => 'BOM sudah diverifikasi.',
        ])->assertOk()->assertJsonPath('record.status', 'Selesai');

        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.barang.notes.destroy', $noteId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_barang_notes', ['id' => $noteId]);
    }

    public function test_excel_and_pdf_exports_cover_all_tabs_and_48_column_detail(): void
    {
        $admin = $this->admin();

        ScheduleBarangBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. KCM 4/5',
            'unit_normalized' => ScheduleBarangBudget::normalizeUnit('SEKSI PEMEL. KCM 4/5'),
            'amount' => 500000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ScheduleBarangRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. KCM 4/5',
            'material_no' => '1000293841',
            'short_text' => '=HYPERLINK("http://evil.test","BEARING")',
            'qty' => 2,
            'uom' => 'PCE',
            'price' => 15000000,
            'total_price' => 30000000,
            'qty_approved' => 2,
            'price_approved' => 15000000,
            'approved_total_price' => 30000000,
            'bom_status' => 'OK',
            'status' => 'Lanjut',
            'stage' => 'Tahap 1',
            'is_draft' => false,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ScheduleBarangNote::query()->create([
            'scope' => ScheduleBarangNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-20',
            'status' => 'Penting',
            'content' => 'Catatan ekspor valid.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // 1. Excel mode rincian 48 kolom + aman dari formula injection.
        $excelDetail = $this->actingAs($admin)->get(route('admin.schedule.barang.export.excel', [
            'tab' => 'rekap',
            'mode' => 'detail',
            'year' => 2026,
        ]));
        $excelDetail->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->loadSpreadsheet($excelDetail)->getActiveSheet();
        $this->assertSame('AV', $sheet->getHighestColumn()); // Kolom ke-48 = AV.
        $this->assertSame('=HYPERLINK("http://evil.test","BEARING")', $sheet->getCell('U6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('U6')->getDataType());

        // 2. Excel tab lain (disetujui, dibatalkan, anggaran, budget-manager, notes).
        foreach (['disetujui', 'dibatalkan', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $this->actingAs($admin)->get(route('admin.schedule.barang.export.excel', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        // 3. Export PDF DomPDF pada seluruh tab.
        foreach (['disetujui', 'dibatalkan', 'rekap', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $pdfResponse = $this->actingAs($admin)->get(route('admin.schedule.barang.export.pdf', [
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
        $path = tempnam(sys_get_temp_dir(), 'sb-xlsx-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }
}
