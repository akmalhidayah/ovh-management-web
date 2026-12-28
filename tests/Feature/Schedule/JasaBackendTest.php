<?php

namespace Tests\Feature\Schedule;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleJasaBudget;
use App\Models\ScheduleJasaNote;
use App\Models\ScheduleJasaRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\AdminMenuPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class JasaBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_enforce_authentication_usertype_and_admin_menu_permissions(): void
    {
        // Guest tidak terautentikasi ditolak (401 pada JSON).
        $this->getJson(route('admin.schedule.jasa.data'))->assertUnauthorized();

        // User non-admin dialihkan ke dashboard user.
        $regularUser = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $this->actingAs($regularUser)
            ->getJson(route('admin.schedule.jasa.data'))
            ->assertRedirect(route($regularUser->dashboardRouteName()));

        // Role approval tanpa menu planning.schedule diblokir 403.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)
            ->postJson(route('admin.schedule.jasa.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'unit' => 'SEKSI PEMEL. MESIN KCM 4/5',
                'amount' => 150000000,
            ])
            ->assertForbidden();

        // Role approval yang diberi menu planning.schedule tetap read-only (boleh baca/ekspor, dilarang mutasi).
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.schedule'],
        ]);

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.jasa.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.jasa.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'unit' => 'SEKSI PEMEL. MESIN KCM 4/5',
                'amount' => 150000000,
            ])
            ->assertForbidden();
    }

    public function test_bootstrap_data_starts_clean_and_merges_woms_org_and_master_data(): void
    {
        WomsSection::query()->create([
            'woms_id' => 201,
            'name' => 'SEKSI WOMS JASA AKTIF',
            'present_in_source' => true,
        ]);
        WomsSection::query()->create([
            'woms_id' => 202,
            'name' => 'SEKSI WOMS JASA HILANG',
            'present_in_source' => false,
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG JASA AKTIF',
            'section' => 'SEKSI ORG JASA AKTIF',
            'status' => 'active',
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG JASA NONAKTIF',
            'section' => 'SEKSI ORG JASA NONAKTIF',
            'status' => 'inactive',
        ]);
        MasterDataRecord::query()->create([
            'document_category' => MasterDataRecord::CATEGORY_QC,
            'year' => '2026',
            'func_location' => 'ST-4305-KL-541',
            'equipment_no' => 'EQ-T5-5410',
            'section_no' => '541KL01',
            'description' => 'ROTARY KILN 541',
            'plant' => 'Tonasa 5',
            'area' => 'Kiln',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.schedule.jasa.data', ['year' => 2026]));

        $response->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.budgets', [])
            ->assertJsonPath('data.importantNotes', []);

        $units = $response->json('data.units');
        $this->assertContains('SEKSI WOMS JASA AKTIF', $units);
        $this->assertNotContains('SEKSI WOMS JASA HILANG', $units);
        $this->assertContains('SEKSI ORG JASA AKTIF', $units);
        $this->assertContains('UNIT ORG JASA AKTIF', $units);
        $this->assertNotContains('SEKSI ORG JASA NONAKTIF', $units);

        $equipment = $response->json('data.equipmentCatalog.0');
        $this->assertSame('EQ-T5-5410', $equipment['equipment_id']);
        $this->assertSame('ST-4305-KL-541', $equipment['functional_location']);
        $this->assertSame('ROTARY KILN 541', $equipment['equipment_name']);
    }

    public function test_draft_vs_final_and_three_way_routing_rules(): void
    {
        $admin = $this->admin();

        // 1. Draft cukup year, plant, unit — status dipaksa Pending.
        $draftResponse = $this->actingAs($admin)->postJson(route('admin.schedule.jasa.requests.store'), [
            'is_draft' => true,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI PEMEL. KILN 5',
            'status' => 'Lanjut',
            'process' => 'Tender',
            'qty' => 2,
            'price' => 50000000,
        ]);

        $draftResponse->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.process', '')
            ->assertJsonPath('record.total_price', 100000000)
            ->assertJsonPath('record.evaluated_total_price', 0)
            ->assertJsonPath('record.approved_total_price', 0);

        $requestId = (int) $draftResponse->json('record.id');

        // 2. Final Lanjut tanpa proses pengadaan wajib ditolak 422.
        $this->actingAs($admin)->putJson(route('admin.schedule.jasa.requests.update', $requestId), $this->validJasaPayload([
            'status' => 'Lanjut',
            'process' => '',
        ]))->assertUnprocessable()->assertJsonValidationErrors('process');

        // 3. Final Lanjut dengan proses pengadaan valid (1 dari 8 proses) -> masuk Disetujui.
        $approvedResponse = $this->actingAs($admin)->putJson(route('admin.schedule.jasa.requests.update', $requestId), $this->validJasaPayload([
            'status' => 'Lanjut',
            'process' => 'Kontrak Rebricking',
            'duration' => 14,
            'uom_duration' => 'Hari',
            'qty' => 2,
            'uom_qty' => 'LOT',
            'price' => 100000000,
            'duration_approved' => 12,
            'uom_duration_approved' => 'Hari',
            'qty_approved' => 1,
            'uom_qty_approved' => 'LOT',
            'price_approved' => 90000000,
        ]));

        $approvedResponse->assertOk()
            ->assertJsonPath('record.is_draft', false)
            ->assertJsonPath('record.status', 'Lanjut')
            ->assertJsonPath('record.process', 'Kontrak Rebricking')
            ->assertJsonPath('record.total_price', 200000000)
            ->assertJsonPath('record.evaluated_total_price', 90000000)
            ->assertJsonPath('record.approved_total_price', 90000000);

        $this->assertDatabaseHas('schedule_jasa_requests', [
            'id' => $requestId,
            'status' => 'Lanjut',
            'process' => 'Kontrak Rebricking',
            'evaluated_by' => $admin->id,
        ]);

        // 4. Final PGO / TS / BMS -> masuk Tab intern, process dikosongkan, evaluated_total_price terisi, approved_total_price = 0.
        foreach (['PGO', 'TS', 'BMS'] as $internalStatus) {
            $internalResponse = $this->actingAs($admin)->postJson(
                route('admin.schedule.jasa.requests.store'),
                $this->validJasaPayload([
                    'description' => "Pekerjaan internal {$internalStatus}",
                    'status' => $internalStatus,
                    'process' => 'Tender', // Harus dikosongkan oleh server.
                    'qty' => 2,
                    'price' => 25000000,
                    'qty_approved' => 2,
                    'price_approved' => 20000000,
                ])
            );

            $internalResponse->assertCreated()
                ->assertJsonPath('record.status', $internalStatus)
                ->assertJsonPath('record.process', '')
                ->assertJsonPath('record.evaluated_total_price', 40000000)
                ->assertJsonPath('record.approved_total_price', 0);
        }

        // 5. Final Batal -> process otomatis 'Dibatalkan', evaluated_total_price & approved_total_price = 0.
        $cancelled = $this->actingAs($admin)->postJson(
            route('admin.schedule.jasa.requests.store'),
            $this->validJasaPayload([
                'description' => 'Pekerjaan Dibatalkan',
                'status' => 'Batal',
                'process' => 'Tender',
                'qty' => 1,
                'price' => 30000000,
            ])
        );

        $cancelled->assertCreated()
            ->assertJsonPath('record.status', 'Batal')
            ->assertJsonPath('record.process', 'Dibatalkan')
            ->assertJsonPath('record.evaluated_total_price', 0)
            ->assertJsonPath('record.approved_total_price', 0);

        // Hapus ajuan jasa.
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.jasa.requests.destroy', $requestId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_jasa_requests', ['id' => $requestId]);
    }

    public function test_duration_and_qty_approved_validation_respects_same_unit_comparison(): void
    {
        $admin = $this->admin();

        // Durasi disetujui > durasi dengan satuan sama (case-insensitive) wajib ditolak 422.
        $this->actingAs($admin)->postJson(
            route('admin.schedule.jasa.requests.store'),
            $this->validJasaPayload([
                'status' => 'Lanjut',
                'process' => 'Tender',
                'duration' => 10,
                'uom_duration' => 'Hari',
                'duration_approved' => 12,
                'uom_duration_approved' => 'hari',
            ])
        )->assertUnprocessable()->assertJsonValidationErrors('duration_approved');

        // Qty disetujui > qty dengan satuan sama (case-insensitive) wajib ditolak 422.
        $this->actingAs($admin)->postJson(
            route('admin.schedule.jasa.requests.store'),
            $this->validJasaPayload([
                'status' => 'PGO',
                'qty' => 2,
                'uom_qty' => 'LOT',
                'qty_approved' => 3,
                'uom_qty_approved' => 'lot',
            ])
        )->assertUnprocessable()->assertJsonValidationErrors('qty_approved');

        // Satuan berbeda (misal Hari -> Jam, LOT -> UNIT) tetap diperbolehkan.
        $this->actingAs($admin)->postJson(
            route('admin.schedule.jasa.requests.store'),
            $this->validJasaPayload([
                'status' => 'Lanjut',
                'process' => 'Kontrak Area',
                'duration' => 2,
                'uom_duration' => 'Hari',
                'duration_approved' => 16,
                'uom_duration_approved' => 'Jam',
                'qty' => 1,
                'uom_qty' => 'LOT',
                'qty_approved' => 4,
                'uom_qty_approved' => 'UNIT',
            ])
        )->assertCreated();
    }

    public function test_dashboard_formulas_and_overrun_sorting(): void
    {
        $admin = $this->admin();

        // Pagu Unit Overrun = 100jt, Ajuan = 200jt (200% Melebihi), Disetujui Lanjut = 120jt (120% Melebihi)
        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT JASA OVERRUN',
            'amount' => 100000000,
        ])->assertCreated();

        // Pagu Unit Sesuai = 200jt, Ajuan = 100jt (50% Sesuai), Disetujui Lanjut = 80jt (40% Sesuai)
        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT JASA SESUAI',
            'amount' => 200000000,
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.requests.store'), $this->validJasaPayload([
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT JASA OVERRUN',
            'qty' => 2,
            'price' => 100000000,
            'qty_approved' => 1,
            'price_approved' => 120000000,
            'status' => 'Lanjut',
            'process' => 'Tender',
        ]))->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.requests.store'), $this->validJasaPayload([
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT JASA SESUAI',
            'qty' => 1,
            'price' => 100000000,
            'qty_approved' => 1,
            'price_approved' => 80000000,
            'status' => 'Lanjut',
            'process' => 'Kontrak Area',
        ]))->assertCreated();

        // Tambah 1 item internal PGO (tidak masuk approved_total_price, masuk internal_count & internal_total).
        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.requests.store'), $this->validJasaPayload([
            'plant' => 'Tonasa 4',
            'unit' => 'UNIT JASA SESUAI',
            'qty' => 1,
            'price' => 50000000,
            'qty_approved' => 1,
            'price_approved' => 45000000,
            'status' => 'PGO',
        ]))->assertCreated();

        $response = $this->actingAs($admin)
            ->getJson(route('admin.schedule.jasa.data', ['year' => 2026]))
            ->assertOk();

        // Total Rencana = 300jt, Total Disetujui (Lanjut) = 200jt -> 66.7%
        $this->assertSame(66.7, $response->json('data.dashboard.approved_percent'));
        $this->assertSame(1, $response->json('data.dashboard.internal_count'));
        $this->assertEquals(45000000, $response->json('data.dashboard.internal_total'));

        // Ajuan Tiap Pabrik Tonasa 4 = Disetujui Pabrik (200jt) / Ajuan Pabrik (350jt) * 100% = 57.1%
        $tonasa4 = collect($response->json('data.dashboard.plants'))->firstWhere('plant', 'Tonasa 4');
        $this->assertNotNull($tonasa4);
        $this->assertSame(57.1, $tonasa4['percent']);

        // Proses Pengadaan: Tender = 120jt / 200jt = 60%, Kontrak Area = 80jt / 200jt = 40%
        $processes = collect($response->json('data.dashboard.processes'));
        $this->assertEquals(60.0, $processes->firstWhere('process', 'Tender')['percent']);
        $this->assertEquals(40.0, $processes->firstWhere('process', 'Kontrak Area')['percent']);

        // Rekap Ajuan Unit Kerja terurut dari overrun tertinggi (UNIT JASA OVERRUN 200%) ke terendah (UNIT JASA SESUAI 75%).
        $recap = $response->json('data.budgetRecap');
        $this->assertSame('UNIT JASA OVERRUN', $recap[0]['unit']);
        $this->assertSame('Melebihi', $recap[0]['requested_status']);
        $this->assertSame('UNIT JASA SESUAI', $recap[1]['unit']);
        $this->assertSame('Sesuai', $recap[1]['requested_status']);
    }

    public function test_budget_crud_rejects_duplicates_case_and_space_insensitively(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)->postJson(route('admin.schedule.jasa.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Seksi Pemel. Mesin Kiln 5',
            'amount' => 850000000,
        ])->assertCreated();

        $budgetId = (int) $created->json('record.id');

        // Duplikasi beda huruf/spasi wajib ditolak 422.
        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => '  SEKSI PEMEL.   MESIN KILN 5 ',
            'amount' => 900000000,
        ])->assertUnprocessable()->assertJsonValidationErrors('unit');

        // Update pagu sendiri diperbolehkan.
        $this->actingAs($admin)->putJson(route('admin.schedule.jasa.budgets.update', $budgetId), [
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'Seksi Pemel. Mesin Kiln 5',
            'amount' => 950000000,
        ])->assertOk()->assertJsonPath('record.amount', 950000000);

        // Delete pagu berhasil (204).
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.jasa.budgets.destroy', $budgetId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_jasa_budgets', ['id' => $budgetId]);
    }

    public function test_notes_crud_across_scopes_and_enforces_500_char_limit(): void
    {
        $admin = $this->admin();
        $budget = ScheduleJasaBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. FM 4/5',
            'unit_normalized' => ScheduleJasaBudget::normalizeUnit('SEKSI PEMEL. FM 4/5'),
            'amount' => 400000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $jasaRequest = ScheduleJasaRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMEL. FM 4/5',
            'description' => 'Overhaul Separator Finish Mill',
            'qty' => 1,
            'price' => 120000000,
            'total_price' => 120000000,
            'status' => 'Pending',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Batas 500 karakter wajib ditegakkan.
        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.notes.store'), [
            'scope' => ScheduleJasaNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-20',
            'status' => 'Penting',
            'content' => str_repeat('a', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors('content');

        // Referensi tidak ada wajib ditolak.
        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.notes.store'), [
            'scope' => ScheduleJasaNote::SCOPE_REQUEST,
            'reference_id' => 999999,
            'note_date' => '2026-11-20',
            'status' => 'Pending',
            'content' => 'Referensi tidak valid.',
        ])->assertUnprocessable()->assertJsonValidationErrors('reference_id');

        // Scope important, request, budget berhasil dibuat & dibaca.
        $important = $this->actingAs($admin)->postJson(route('admin.schedule.jasa.notes.store'), [
            'scope' => ScheduleJasaNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-20',
            'status' => 'Penting',
            'content' => 'Pastikan KAK dan BOQ lengkap sebelum tender.',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.notes.store'), [
            'scope' => ScheduleJasaNote::SCOPE_REQUEST,
            'reference_id' => $jasaRequest->id,
            'note_date' => '2026-11-21',
            'status' => 'In Progress',
            'content' => 'Menunggu review lingkup kerja.',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('admin.schedule.jasa.notes.store'), [
            'scope' => ScheduleJasaNote::SCOPE_BUDGET,
            'reference_id' => $budget->id,
            'note_date' => '2026-11-22',
            'status' => 'Selesai',
            'content' => 'Pagu jasa terverifikasi.',
        ])->assertCreated();

        $this->actingAs($admin)
            ->getJson(route('admin.schedule.jasa.notes.index', [
                'scope' => ScheduleJasaNote::SCOPE_REQUEST,
                'reference_id' => $jasaRequest->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'notes')
            ->assertJsonPath('notes.0.content', 'Menunggu review lingkup kerja.');

        $noteId = (int) $important->json('record.id');
        $this->actingAs($admin)->putJson(route('admin.schedule.jasa.notes.update', $noteId), [
            'note_date' => '2026-11-25',
            'status' => 'Selesai',
            'content' => 'KAK dan BOQ telah disetujui.',
        ])->assertOk()->assertJsonPath('record.status', 'Selesai');

        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.jasa.notes.destroy', $noteId))
            ->assertNoContent();
        $this->assertDatabaseMissing('schedule_jasa_notes', ['id' => $noteId]);
    }

    public function test_excel_and_pdf_exports_cover_all_tabs_and_26_column_detail(): void
    {
        $admin = $this->admin();

        ScheduleJasaBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI PEMEL. KILN 5',
            'unit_normalized' => ScheduleJasaBudget::normalizeUnit('SEKSI PEMEL. KILN 5'),
            'amount' => 600000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ScheduleJasaRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'area' => 'Kiln',
            'functional_location' => 'ST-4305-KL-541',
            'equipment_name' => 'ROTARY KILN 541',
            'equipment_id' => 'EQ-T5-5410',
            'unit' => 'SEKSI PEMEL. KILN 5',
            'notification' => '10055410',
            'description' => '=HYPERLINK("http://evil.test","REBRICKING KILN")',
            'duration' => 10,
            'uom_duration' => 'Hari',
            'qty' => 1,
            'uom_qty' => 'LOT',
            'price' => 250000000,
            'total_price' => 250000000,
            'duration_approved' => 10,
            'uom_duration_approved' => 'Hari',
            'qty_approved' => 1,
            'uom_qty_approved' => 'LOT',
            'price_approved' => 240000000,
            'evaluated_total_price' => 240000000,
            'approved_total_price' => 240000000,
            'status' => 'Lanjut',
            'process' => 'Kontrak Rebricking',
            'detail' => 'Bongkar pasang batu tahan api zona transisi.',
            'evaluation_note' => 'Sesuai jadwal shutdown.',
            'is_draft' => false,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        ScheduleJasaNote::query()->create([
            'scope' => ScheduleJasaNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-20',
            'status' => 'Penting',
            'content' => 'Catatan ekspor jasa valid.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // 1. Excel mode rincian 26 kolom (A..Z) + aman dari formula injection.
        $excelDetail = $this->actingAs($admin)->get(route('admin.schedule.jasa.export.excel', [
            'tab' => 'rekap',
            'mode' => 'detail',
            'year' => 2026,
        ]));
        $excelDetail->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->loadSpreadsheet($excelDetail)->getActiveSheet();
        $this->assertSame('Z', $sheet->getHighestColumn()); // Kolom ke-26 = Z.
        $this->assertSame('=HYPERLINK("http://evil.test","REBRICKING KILN")', $sheet->getCell('J6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('J6')->getDataType());

        // 2. Excel seluruh tab lain (disetujui, intern, dibatalkan, anggaran, budget-manager, notes).
        foreach (['disetujui', 'intern', 'dibatalkan', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $this->actingAs($admin)->get(route('admin.schedule.jasa.export.excel', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        // 3. Export PDF DomPDF pada seluruh tab.
        foreach (['disetujui', 'intern', 'dibatalkan', 'rekap', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $pdfResponse = $this->actingAs($admin)->get(route('admin.schedule.jasa.export.pdf', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]));
            $pdfResponse->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validJasaPayload(array $overrides = []): array
    {
        return array_merge([
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'area' => 'Kiln',
            'functional_location' => 'ST-4305-KL-541',
            'equipment_name' => 'ROTARY KILN 541',
            'equipment_id' => 'EQ-T5-5410',
            'unit' => 'SEKSI PEMEL. KILN 5',
            'notification' => '10055410',
            'description' => 'Overhaul Bearing & Shell Kiln',
            'duration' => 10,
            'uom_duration' => 'Hari',
            'qty' => 1,
            'uom_qty' => 'LOT',
            'price' => 100000000,
            'status' => 'Pending',
            'process' => '',
        ], $overrides);
    }

    private function admin(): User
    {
        return User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
    }

    private function loadSpreadsheet(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'sj-xlsx-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }
}
