<?php

namespace Tests\Feature\Schedule;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleCapexBudget;
use App\Models\ScheduleCapexNote;
use App\Models\ScheduleCapexRequest;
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

class CapexBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_enforce_authentication_usertype_and_admin_menu_permissions(): void
    {
        // Guest tidak terautentikasi ditolak (401 pada JSON).
        $this->getJson(route('admin.schedule.capex.data'))->assertUnauthorized();

        // User non-admin dialihkan ke dashboard user.
        $regularUser = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $this->actingAs($regularUser)
            ->getJson(route('admin.schedule.capex.data'))
            ->assertRedirect(route($regularUser->dashboardRouteName()));

        // Role approval tanpa menu planning.schedule diblokir 403.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)
            ->postJson(route('admin.schedule.capex.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'unit' => 'SEKSI PEMELIHARAAN KCM 4/5',
                'amount' => 500000000,
            ])
            ->assertForbidden();

        // Role approval dengan izin planning.schedule tetap read-only.
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.schedule'],
        ]);

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.capex.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.capex.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'unit' => 'SEKSI PEMELIHARAAN KCM 4/5',
                'amount' => 500000000,
            ])
            ->assertForbidden();
    }

    public function test_bootstrap_data_starts_clean_and_merges_woms_org_and_master_data(): void
    {
        WomsSection::query()->create([
            'woms_id' => 301,
            'name' => 'SEKSI WOMS CAPEX AKTIF',
            'present_in_source' => true,
        ]);
        WomsSection::query()->create([
            'woms_id' => 302,
            'name' => 'SEKSI WOMS CAPEX HILANG',
            'present_in_source' => false,
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG CAPEX AKTIF',
            'section' => 'SEKSI ORG CAPEX AKTIF',
            'status' => 'active',
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG CAPEX NONAKTIF',
            'section' => 'SEKSI ORG CAPEX NONAKTIF',
            'status' => 'inactive',
        ]);
        MasterDataRecord::query()->create([
            'document_category' => MasterDataRecord::CATEGORY_QC,
            'year' => '2026',
            'func_location' => 'ST-4305-CR-521',
            'equipment_no' => 'EQ-T5-5210',
            'section_no' => '521CR01',
            'description' => 'LIMESTONE CRUSHER 521',
            'plant' => 'Tonasa 5',
            'area' => 'Crusher',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.schedule.capex.data', ['year' => 2026]));

        $response->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.budgets', [])
            ->assertJsonPath('data.importantNotes', []);

        $units = $response->json('data.units');
        $this->assertContains('SEKSI WOMS CAPEX AKTIF', $units);
        $this->assertNotContains('SEKSI WOMS CAPEX HILANG', $units);
        $this->assertContains('SEKSI ORG CAPEX AKTIF', $units);
        $this->assertContains('UNIT ORG CAPEX AKTIF', $units);
        $this->assertNotContains('SEKSI ORG CAPEX NONAKTIF', $units);

        $equipment = $response->json('data.equipmentCatalog.0');
        $this->assertSame('EQ-T5-5210', $equipment['equipment_id']);
        $this->assertSame('ST-4305-CR-521', $equipment['functional_location']);
    }

    public function test_single_and_multi_item_atomic_create_update_draft_and_bom_rules(): void
    {
        $admin = $this->admin();

        // 1. Draft cukup year, plant, unit — status dipaksa Pending.
        $draft = $this->actingAs($admin)->postJson(route('admin.schedule.capex.requests.store'), [
            'is_draft' => true,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI CRUSHER',
            'status' => 'Lanjut',
            'process' => 'Tender',
            'items' => [
                ['material_no' => '', 'short_text' => 'Draf Hammer', 'qty' => 2, 'uom' => 'EA', 'price' => 10000000],
            ],
        ]);

        $draft->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.approved_total_price', 0);

        $draftId = (int) $draft->json('record.id');

        // 2. Final Lanjut tanpa proses pengadaan ditolak 422.
        $this->actingAs($admin)->putJson(route('admin.schedule.capex.requests.update', $draftId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI CRUSHER',
            'status' => 'Lanjut',
            'process' => '',
            'items' => [
                ['material_no' => '1000324490', 'short_text' => 'HAMMER CRUSHER', 'qty' => 10, 'uom' => 'EA', 'price' => 30000000],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('process');

        // 3. Final Lanjut dengan qty_approved > qty ditolak 422.
        $this->actingAs($admin)->putJson(route('admin.schedule.capex.requests.update', $draftId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI CRUSHER',
            'status' => 'Lanjut',
            'process' => 'Tender',
            'qty_approved' => 15,
            'price_approved' => 30000000,
            'items' => [
                ['material_no' => '1000324490', 'short_text' => 'HAMMER CRUSHER', 'qty' => 10, 'uom' => 'EA', 'price' => 30000000],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('qty_approved');

        // 4. Multi-item create atomik (2 baris sekaligus dalam 1 transaksi).
        $multi = $this->actingAs($admin)->postJson(route('admin.schedule.capex.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI CRUSHER',
            'project' => 'ST-5 REPLACE PART CRUSHER T5',
            'qty_bom' => 10,
            'status' => 'Lanjut',
            'process' => 'Tender',
            'order' => 'ORD-5501',
            'items' => [
                ['material_no' => '1000324491', 'short_text' => 'HAMMER HEAD', 'qty' => 8, 'uom' => 'EA', 'price' => 25000000],
                ['material_no' => '1000324492', 'short_text' => 'LINER PLATE', 'qty' => 12, 'uom' => 'EA', 'price' => 15000000],
            ],
        ]);

        $multi->assertCreated()->assertJsonCount(2, 'records');
        // Item 1: qty 8 <= qty_bom 10 -> bom_status OK, approved_total = 200jt.
        $this->assertSame('OK', $multi->json('records.0.bom_status'));
        $this->assertEquals(200000000, $multi->json('records.0.approved_total_price'));
        $this->assertSame('ORD-5501', $multi->json('records.0.order'));
        // Item 2: qty 12 > qty_bom 10 -> bom_status NO, approved_total = 180jt.
        $this->assertSame('NO', $multi->json('records.1.bom_status'));
        $this->assertEquals(180000000, $multi->json('records.1.approved_total_price'));

        // 5. Update dengan multi-item: item 1 memperbarui draftId, item 2 membuat record baru dalam 1 transaksi.
        $updatedMulti = $this->actingAs($admin)->putJson(route('admin.schedule.capex.requests.update', $draftId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI CRUSHER',
            'status' => 'Batal',
            'items' => [
                ['material_no' => '1000324493', 'short_text' => 'ITEM BATAL 1', 'qty' => 4, 'uom' => 'EA', 'price' => 5000000],
                ['material_no' => '1000324494', 'short_text' => 'ITEM BATAL 2', 'qty' => 2, 'uom' => 'EA', 'price' => 5000000],
            ],
        ]);

        $updatedMulti->assertOk()
            ->assertJsonCount(2, 'records')
            ->assertJsonPath('records.0.id', $draftId)
            ->assertJsonPath('records.0.bom_status', 'NO')
            ->assertJsonPath('records.0.process', 'Dibatalkan')
            ->assertJsonPath('records.0.approved_total_price', 0);

        // Histori material muncul di materialCatalog.
        $state = $this->actingAs($admin)->getJson(route('admin.schedule.capex.data', ['year' => 2026]));
        $materialNos = array_column($state->json('data.materialCatalog'), 'material_no');
        $this->assertContains('1000324491', $materialNos);
        $this->assertContains('1000324492', $materialNos);
    }

    public function test_dashboard_percentage_fallback_without_budget_and_with_budget_plus_overrun_sorting(): void
    {
        $admin = $this->admin();

        // Buat 2 ajuan tanpa pagu anggaran terlebih dahulu:
        // Unit Overrun: Ajuan 200jt, Disetujui 150jt; Unit Sesuai: Ajuan 100jt, Disetujui 50jt.
        // Total Ajuan = 300jt, Total Disetujui = 200jt.
        $this->actingAs($admin)->postJson(route('admin.schedule.capex.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT CAPEX OVERRUN',
            'status' => 'Lanjut',
            'process' => 'Tender',
            'qty_approved' => 15,
            'price_approved' => 10000000,
            'items' => [
                ['material_no' => 'M-1', 'short_text' => 'ITEM A', 'qty' => 20, 'uom' => 'EA', 'price' => 10000000],
            ],
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.capex.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT CAPEX SESUAI',
            'status' => 'Lanjut',
            'process' => 'Kontrak Area',
            'qty_approved' => 5,
            'price_approved' => 10000000,
            'items' => [
                ['material_no' => 'M-2', 'short_text' => 'ITEM B', 'qty' => 10, 'uom' => 'EA', 'price' => 10000000],
            ],
        ])->assertCreated();

        // Kondisi 1: belum ada pagu -> fallback ke rumus PDF (Disetujui / Total Ajuan) = 200/300 = 66.7%.
        $withoutBudget = $this->actingAs($admin)
            ->getJson(route('admin.schedule.capex.data', ['year' => 2026]))
            ->assertOk();

        $this->assertSame('requested', $withoutBudget->json('data.dashboard.percent_source'));
        $this->assertSame(66.7, $withoutBudget->json('data.dashboard.approved_percent'));

        // Ajuan Tiap Pabrik Tonasa 4 = 200jt / 300jt = 66.7%.
        $tonasa4 = collect($withoutBudget->json('data.dashboard.plants'))->firstWhere('plant', 'Tonasa 4');
        $this->assertSame(66.7, $tonasa4['percent']);

        // Kondisi 2: tambahkan pagu anggaran -> beralih ke (Disetujui / Rencana Anggaran).
        // Pagu Overrun = 100jt (ajuan 200% Melebihi), Pagu Sesuai = 300jt (ajuan 33.3% Sesuai). Total pagu = 400jt -> 200/400 = 50%.
        $this->actingAs($admin)->postJson(route('admin.schedule.capex.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT CAPEX OVERRUN',
            'amount' => 100000000,
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.capex.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT CAPEX SESUAI',
            'amount' => 300000000,
        ])->assertCreated();

        $withBudget = $this->actingAs($admin)
            ->getJson(route('admin.schedule.capex.data', ['year' => 2026]))
            ->assertOk();

        $this->assertSame('budget', $withBudget->json('data.dashboard.percent_source'));
        $this->assertEquals(50.0, $withBudget->json('data.dashboard.approved_percent'));

        // Rekap Ajuan Unit Kerja terurut dari overrun tertinggi (UNIT CAPEX OVERRUN 200%) ke terendah (UNIT CAPEX SESUAI 33.3%).
        $recap = $withBudget->json('data.budgetRecap');
        $this->assertSame('UNIT CAPEX OVERRUN', $recap[0]['unit']);
        $this->assertSame('Melebihi', $recap[0]['requested_status']);
        $this->assertSame('UNIT CAPEX SESUAI', $recap[1]['unit']);
        $this->assertSame('Sesuai', $recap[1]['requested_status']);
    }

    public function test_drawing_upload_validation_and_authorized_download(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        // Tolak file berbahaya berkedok ekstensi tidak sah.
        $evil = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->actingAs($admin)->post(route('admin.schedule.capex.requests.store'), [
            'is_draft' => 1,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMELIHARAAN KCM 4/5',
            'drawing' => $evil,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('drawing');

        // Unggah file PDF valid.
        $validPdf = UploadedFile::fake()->createWithContent('layout-capex.pdf', "%PDF-1.4\n%Capex drawing");
        $created = $this->actingAs($admin)->post(route('admin.schedule.capex.requests.store'), [
            'is_draft' => 0,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMELIHARAAN KCM 4/5',
            'status' => 'Pending',
            'items' => json_encode([
                ['material_no' => '1000335126', 'short_text' => 'BELT BUCKET ELEVATOR', 'qty' => 2, 'uom' => 'UNIT', 'price' => 500000000],
            ]),
            'drawing' => $validPdf,
        ], ['Accept' => 'application/json'])->assertCreated();

        $recordId = (int) $created->json('record.id');
        $record = ScheduleCapexRequest::query()->findOrFail($recordId);
        $this->assertNotNull($record->drawing_path);
        $this->assertStringStartsWith('schedule/capex/drawings/2026/', $record->drawing_path);
        Storage::disk('local')->assertExists($record->drawing_path);

        // Download terotorisasi berhasil.
        $this->actingAs($admin)
            ->get(route('admin.schedule.capex.requests.drawing', $record))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Hapus ajuan menghapus file drawing bila tidak dipakai record lain.
        $storedPath = $record->drawing_path;
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.capex.requests.destroy', $record))
            ->assertNoContent();
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_budget_crud_rejects_duplicates_case_and_space_insensitively(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)->postJson(route('admin.schedule.capex.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Seksi Pemeliharaan Mesin FM 4/5',
            'amount' => 8500000000,
        ])->assertCreated();

        $budgetId = (int) $created->json('record.id');

        // Duplikasi beda spasi/kapitalisasi ditolak 422.
        $this->actingAs($admin)->postJson(route('admin.schedule.capex.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => '  SEKSI PEMELIHARAAN   MESIN FM 4/5 ',
            'amount' => 9000000000,
        ])->assertUnprocessable()->assertJsonValidationErrors('unit');

        // Update pagu sendiri diperbolehkan.
        $this->actingAs($admin)->putJson(route('admin.schedule.capex.budgets.update', $budgetId), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Seksi Pemeliharaan Mesin FM 4/5',
            'amount' => 9200000000,
        ])->assertOk()->assertJsonPath('record.amount', 9200000000);

        // Delete pagu berhasil (204).
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.capex.budgets.destroy', $budgetId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_capex_budgets', ['id' => $budgetId]);
    }

    public function test_notes_crud_across_scopes_and_enforces_500_char_limit(): void
    {
        $admin = $this->admin();
        $budget = ScheduleCapexBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMELIHARAAN RM 4/5',
            'unit_normalized' => ScheduleCapexBudget::normalizeUnit('SEKSI PEMELIHARAAN RM 4/5'),
            'amount' => 2800000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $capexRequest = ScheduleCapexRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMELIHARAAN RM 4/5',
            'material_no' => '1000336859',
            'short_text' => 'GRINDING ROLLER TIRE RM 421',
            'qty' => 2,
            'uom' => 'UNIT',
            'price' => 1120000000,
            'total_price' => 2240000000,
            'status' => 'Pending',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Batas 500 karakter wajib ditegakkan.
        $this->actingAs($admin)->postJson(route('admin.schedule.capex.notes.store'), [
            'scope' => ScheduleCapexNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => str_repeat('z', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors('content');

        // Scope important, request, budget berhasil dibuat & dibaca.
        $important = $this->actingAs($admin)->postJson(route('admin.schedule.capex.notes.store'), [
            'scope' => ScheduleCapexNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => 'Verifikasi drawing Capex sebelum tender.',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.capex.notes.store'), [
            'scope' => ScheduleCapexNote::SCOPE_REQUEST,
            'reference_id' => $capexRequest->id,
            'note_date' => '2026-11-22',
            'status' => 'In Progress',
            'content' => 'Menunggu spesifikasi final pabrikan.',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.capex.notes.store'), [
            'scope' => ScheduleCapexNote::SCOPE_BUDGET,
            'reference_id' => $budget->id,
            'note_date' => '2026-11-23',
            'status' => 'Selesai',
            'content' => 'Pagu Capex RM disetujui.',
        ])->assertCreated();

        $this->actingAs($admin)
            ->getJson(route('admin.schedule.capex.notes.index', [
                'scope' => ScheduleCapexNote::SCOPE_REQUEST,
                'reference_id' => $capexRequest->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'notes')
            ->assertJsonPath('notes.0.content', 'Menunggu spesifikasi final pabrikan.');

        $noteId = (int) $important->json('record.id');
        $this->actingAs($admin)->putJson(route('admin.schedule.capex.notes.update', $noteId), [
            'note_date' => '2026-11-25',
            'status' => 'Selesai',
            'content' => 'Drawing Capex selesai diverifikasi.',
        ])->assertOk()->assertJsonPath('record.status', 'Selesai');

        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.capex.notes.destroy', $noteId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_capex_notes', ['id' => $noteId]);
    }

    public function test_excel_and_pdf_exports_cover_all_tabs_and_39_column_detail(): void
    {
        $admin = $this->admin();

        ScheduleCapexBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMELIHARAAN KCM 4/5',
            'unit_normalized' => ScheduleCapexBudget::normalizeUnit('SEKSI PEMELIHARAAN KCM 4/5'),
            'amount' => 4200000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ScheduleCapexRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'plant_section' => '4304',
            'unit' => 'SEKSI PEMELIHARAAN KCM 4/5',
            'project' => 'ST-4 REPLACE BELT BUCKET ELEVATOR',
            'mrp_type' => 'M01',
            'material_no' => '1000335126',
            'short_text' => '=HYPERLINK("http://evil.test","BELT BUCKET")',
            'qty' => 2,
            'uom' => 'UNIT',
            'price' => 1450000000,
            'total_price' => 2900000000,
            'qty_approved' => 2,
            'price_approved' => 1450000000,
            'approved_total_price' => 2900000000,
            'bom_status' => 'OK',
            'rif' => 'R01',
            'status' => 'Lanjut',
            'process' => 'Kontrak Penyambungan',
            'is_draft' => false,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ScheduleCapexNote::query()->create([
            'scope' => ScheduleCapexNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => 'Catatan ekspor capex valid.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // 1. Excel mode rincian 39 kolom data + No. = 40 kolom (A..AN) + aman dari formula injection.
        $excelDetail = $this->actingAs($admin)->get(route('admin.schedule.capex.export.excel', [
            'tab' => 'rekap',
            'mode' => 'detail',
            'year' => 2026,
        ]));
        $excelDetail->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->loadSpreadsheet($excelDetail)->getActiveSheet();
        $this->assertSame('AN', $sheet->getHighestColumn()); // Kolom ke-40 (No. + 39 kolom) = AN.
        $this->assertSame('=HYPERLINK("http://evil.test","BELT BUCKET")', $sheet->getCell('Q6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('Q6')->getDataType());

        // 2. Excel seluruh tab lain (disetujui, dibatalkan, anggaran, budget-manager, notes).
        foreach (['disetujui', 'dibatalkan', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $this->actingAs($admin)->get(route('admin.schedule.capex.export.excel', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        // 3. Export PDF DomPDF pada seluruh tab.
        foreach (['disetujui', 'dibatalkan', 'rekap', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $pdfResponse = $this->actingAs($admin)->get(route('admin.schedule.capex.export.pdf', [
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
        $path = tempnam(sys_get_temp_dir(), 'sc-xlsx-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }
}
