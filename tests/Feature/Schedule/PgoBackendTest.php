<?php

namespace Tests\Feature\Schedule;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\SchedulePgoBudget;
use App\Models\SchedulePgoNote;
use App\Models\SchedulePgoRequest;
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

class PgoBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_enforce_authentication_usertype_and_admin_menu_permissions(): void
    {
        // Guest tidak terautentikasi ditolak 401.
        $this->getJson(route('admin.schedule.pgo.data'))->assertUnauthorized();

        // User non-admin dialihkan ke dashboard user.
        $regularUser = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $this->actingAs($regularUser)
            ->getJson(route('admin.schedule.pgo.data'))
            ->assertRedirect(route($regularUser->dashboardRouteName()));

        // Role approval tanpa menu planning.schedule diblokir 403.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)
            ->postJson(route('admin.schedule.pgo.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'amount' => 500000000,
            ])
            ->assertForbidden();

        // Role approval dengan izin planning.schedule tetap read-only.
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.schedule'],
        ]);

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.pgo.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.pgo.budgets.store'), [
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'amount' => 500000000,
            ])
            ->assertForbidden();
    }

    public function test_bootstrap_data_starts_clean_and_merges_woms_org_and_master_data(): void
    {
        WomsSection::query()->create([
            'woms_id' => 501,
            'name' => 'SEKSI WOMS PGO AKTIF',
            'present_in_source' => true,
        ]);
        OrganizationSection::query()->create([
            'department' => 'Pemeliharaan',
            'unit_kerja' => 'UNIT ORG PGO AKTIF',
            'section' => 'SEKSI ORG PGO AKTIF',
            'status' => 'active',
        ]);
        MasterDataRecord::query()->create([
            'document_category' => MasterDataRecord::CATEGORY_QC,
            'year' => '2026',
            'func_location' => 'ST-4305-PGO-301',
            'equipment_no' => 'EQ-PGO-6100',
            'section_no' => '301PG01',
            'description' => 'PREHEATER CYCLONE 5',
            'plant' => 'Tonasa 5',
            'area' => 'Kiln',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.schedule.pgo.data', ['year' => 2026]));

        $response->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.budgets', [])
            ->assertJsonPath('data.importantNotes', []);

        $units = $response->json('data.units');
        $this->assertContains('SEKSI WOMS PGO AKTIF', $units);
        $this->assertContains('SEKSI ORG PGO AKTIF', $units);
        $this->assertContains('UNIT ORG PGO AKTIF', $units);

        $equipment = $response->json('data.equipmentCatalog.0');
        $this->assertSame('EQ-PGO-6100', $equipment['equipment_id']);
        $this->assertSame('ST-4305-PGO-301', $equipment['functional_location']);
    }

    public function test_draft_vs_final_executors_pgo_ts_scope_readonly_and_qty_validation(): void
    {
        $admin = $this->admin();

        // 1. Draft cukup year, plant, unit — status dipaksa Pending.
        $draft = $this->actingAs($admin)->postJson(route('admin.schedule.pgo.requests.store'), [
            'is_draft' => true,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'status' => 'Lanjut',
            'executor' => 'TS',
            'days' => 5,
            'scope_of_work' => 'Draf lingkup pemasangan firebricks.',
        ]);

        $draft->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.executor', 'TS')
            ->assertJsonPath('record.days', 5);

        $requestId = (int) $draft->json('record.id');

        // 2. Final Lanjut dengan qty_approved > qty ditolak 422.
        $this->actingAs($admin)->putJson(route('admin.schedule.pgo.requests.update', $requestId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'material_no' => '6100024102',
            'short_text' => 'FIREBRICKS BURNING ZONE',
            'qty' => 10,
            'uom' => 'PCS',
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 12,
            'price_approved' => 10000000,
        ])->assertUnprocessable()->assertJsonValidationErrors('qty_approved');

        // 3. Final PGO valid dengan days & scope_of_work.
        $approvedPgo = $this->actingAs($admin)->putJson(route('admin.schedule.pgo.requests.update', $requestId), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'stage' => 'Fire bricks',
            'material_no' => '6100024102',
            'short_text' => 'FIREBRICKS BURNING ZONE',
            'scope_of_work' => 'Bongkar pasang firebricks zona bakar 12 meter.',
            'days' => 7.5,
            'qty' => 10,
            'uom' => 'PCS',
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 8,
            'price_approved' => 10000000,
        ]);

        $approvedPgo->assertOk()
            ->assertJsonPath('record.executor', 'PGO')
            ->assertJsonPath('record.days', 7.5)
            ->assertJsonPath('record.total_price', 100000000)
            ->assertJsonPath('record.approved_total_price', 80000000)
            ->assertJsonPath('record.scope_of_work', 'Bongkar pasang firebricks zona bakar 12 meter.');

        // 4. Proteksi read-only Scope Pekerjaan saat evaluasi ulang (sudah dievaluasi / user_portal).
        $this->actingAs($admin)->putJson(route('admin.schedule.pgo.requests.update', $requestId), [
            'is_draft' => false,
            'evaluation_mode' => true,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'stage' => 'Fire bricks',
            'material_no' => '6100024102',
            'short_text' => 'FIREBRICKS BURNING ZONE',
            'scope_of_work' => 'BERUSAHA MENGUBAH SCOPE ASLI',
            'days' => 7.5,
            'qty' => 10,
            'uom' => 'PCS',
            'price' => 10000000,
            'status' => 'Lanjut',
            'qty_approved' => 8,
            'price_approved' => 10000000,
        ])->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Bongkar pasang firebricks zona bakar 12 meter.');

        // 5. Tambah 1 item TS Disetujui + 1 item Batal (bom_status otomatis NO).
        $this->actingAs($admin)->postJson(route('admin.schedule.pgo.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI PEMELIHARAAN RKC 4/5',
            'executor' => 'TS',
            'stage' => 'Castable',
            'material_no' => '6100024103',
            'short_text' => 'CASTABLE PREHEATER',
            'days' => 4,
            'qty' => 10,
            'uom' => 'BAG',
            'price' => 5000000,
            'status' => 'Lanjut',
            'qty_approved' => 10,
            'price_approved' => 5000000,
        ])->assertCreated();

        $cancelled = $this->actingAs($admin)->postJson(route('admin.schedule.pgo.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI OPERASI RKC 4',
            'executor' => 'PGO',
            'material_no' => '6100024106',
            'short_text' => 'ANCHOR BATAL',
            'qty' => 5,
            'uom' => 'PCS',
            'price' => 2000000,
            'status' => 'Batal',
            'bom_status' => 'OK',
        ]);
        $cancelled->assertCreated()
            ->assertJsonPath('record.bom_status', 'NO')
            ->assertJsonPath('record.approved_total_price', 0);

        // Cek dashboard: PGO approved 80jt (2 item: 1 Lanjut + 1 Batal), TS approved 50jt (1 item).
        // Tanpa pagu -> fallback Disetujui (130jt) / Total Ajuan (160jt) = 81.3%.
        $dash = $this->actingAs($admin)
            ->getJson(route('admin.schedule.pgo.data', ['year' => 2026]))
            ->assertOk();

        $this->assertSame('requested', $dash->json('data.dashboard.percent_source'));
        $this->assertSame(81.3, $dash->json('data.dashboard.approved_percent'));
        $this->assertSame(2, $dash->json('data.dashboard.pgo_count'));
        $this->assertSame(1, $dash->json('data.dashboard.ts_count'));
        $this->assertEquals(80000000, $dash->json('data.dashboard.pgo_approved'));
        $this->assertEquals(50000000, $dash->json('data.dashboard.ts_approved'));
    }

    public function test_location_photo_and_drawing_upload_validation_and_authorized_download(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        // Tolak file bukan gambar sebagai location_photo.
        $fakePhoto = UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;');
        $this->actingAs($admin)->post(route('admin.schedule.pgo.requests.store'), [
            'is_draft' => 1,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'location_photo' => $fakePhoto,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('location_photo');

        // Unggah PNG 1x1 valid untuk location_photo & PDF valid untuk drawing.
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $validPhoto = UploadedFile::fake()->createWithContent('lokasi-kiln.png', $pngBytes);
        $validDrawing = UploadedFile::fake()->createWithContent('sketsa-pgo.pdf', "%PDF-1.4\n%PGO drawing");

        $created = $this->actingAs($admin)->post(route('admin.schedule.pgo.requests.store'), [
            'is_draft' => 0,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'material_no' => '6100024101',
            'short_text' => 'PGO REPLACE LINER FM 5',
            'qty' => 2,
            'uom' => 'SET',
            'price' => 50000000,
            'status' => 'Pending',
            'location_photo' => $validPhoto,
            'drawing' => $validDrawing,
        ], ['Accept' => 'application/json'])->assertCreated();

        $record = SchedulePgoRequest::query()->findOrFail((int) $created->json('record.id'));
        $this->assertStringStartsWith('schedule/pgo/location-photos/2026/', (string) $record->location_photo_path);
        $this->assertStringStartsWith('schedule/pgo/drawings/2026/', (string) $record->drawing_path);
        Storage::disk('local')->assertExists($record->location_photo_path);
        Storage::disk('local')->assertExists($record->drawing_path);

        // Authorized download kedua lampiran berhasil.
        $this->actingAs($admin)
            ->get(route('admin.schedule.pgo.requests.location-photo', $record))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->actingAs($admin)
            ->get(route('admin.schedule.pgo.requests.drawing', $record))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Hapus ajuan membersihkan kedua file dari disk private.
        $photoPath = $record->location_photo_path;
        $drawingPath = $record->drawing_path;
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.pgo.requests.destroy', $record))
            ->assertNoContent();
        Storage::disk('local')->assertMissing($photoPath);
        Storage::disk('local')->assertMissing($drawingPath);
    }

    public function test_budget_crud_anti_duplicate_and_notes_crud_with_500_char_limit(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)->postJson(route('admin.schedule.pgo.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'Seksi Pemeliharaan KCM 4/5',
            'amount' => 5400000000,
        ])->assertCreated();

        $budgetId = (int) $created->json('record.id');

        // Duplikasi beda huruf/spasi wajib ditolak 422.
        $this->actingAs($admin)->postJson(route('admin.schedule.pgo.budgets.store'), [
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => '  SEKSI PEMELIHARAAN   KCM 4/5 ',
            'amount' => 5500000000,
        ])->assertUnprocessable()->assertJsonValidationErrors('unit');

        // Batas 500 karakter catatan wajib ditegakkan.
        $this->actingAs($admin)->postJson(route('admin.schedule.pgo.notes.store'), [
            'scope' => SchedulePgoNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => str_repeat('p', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors('content');

        // CRUD catatan valid.
        $note = $this->actingAs($admin)->postJson(route('admin.schedule.pgo.notes.store'), [
            'scope' => SchedulePgoNote::SCOPE_BUDGET,
            'reference_id' => $budgetId,
            'note_date' => '2026-11-21',
            'status' => 'In Progress',
            'content' => 'Sinkronisasi pagu PGO KCM 4/5.',
        ])->assertCreated();

        $noteId = (int) $note->json('record.id');
        $this->actingAs($admin)->putJson(route('admin.schedule.pgo.notes.update', $noteId), [
            'note_date' => '2026-11-22',
            'status' => 'Selesai',
            'content' => 'Pagu PGO KCM 4/5 final.',
        ])->assertOk()->assertJsonPath('record.status', 'Selesai');

        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.pgo.notes.destroy', $noteId))
            ->assertNoContent();
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.pgo.budgets.destroy', $budgetId))
            ->assertNoContent();
    }

    public function test_excel_and_pdf_exports_cover_all_tabs_and_detail_sheet(): void
    {
        $admin = $this->admin();

        SchedulePgoBudget::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'unit_normalized' => SchedulePgoBudget::normalizeUnit('SEKSI OPERASI KILN 5'),
            'amount' => 4200000000,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        SchedulePgoRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'stage' => 'Fire bricks',
            'material_no' => '6100024102',
            'short_text' => '=HYPERLINK("http://evil.test","FIREBRICKS")',
            'scope_of_work' => 'Pasang batu tahan api Kiln 5.',
            'days' => 10,
            'qty' => 100,
            'uom' => 'PCS',
            'price' => 1000000,
            'total_price' => 100000000,
            'qty_approved' => 100,
            'price_approved' => 1000000,
            'approved_total_price' => 100000000,
            'bom_status' => 'OK',
            'status' => 'Lanjut',
            'is_draft' => false,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        SchedulePgoNote::query()->create([
            'scope' => SchedulePgoNote::SCOPE_IMPORTANT,
            'note_date' => '2026-11-21',
            'status' => 'Penting',
            'content' => 'Catatan ekspor PGO valid.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // 1. Excel mode rincian lengkap (A..AH) + anti formula injection.
        $excelDetail = $this->actingAs($admin)->get(route('admin.schedule.pgo.export.excel', [
            'tab' => 'rekap',
            'mode' => 'detail',
            'year' => 2026,
        ]));
        $excelDetail->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->loadSpreadsheet($excelDetail)->getActiveSheet();
        $this->assertSame('AH', $sheet->getHighestColumn());
        $this->assertSame('=HYPERLINK("http://evil.test","FIREBRICKS")', $sheet->getCell('O6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('O6')->getDataType());

        // 2. Excel seluruh tab lain.
        foreach (['disetujui', 'dibatalkan', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $this->actingAs($admin)->get(route('admin.schedule.pgo.export.excel', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        // 3. Export PDF DomPDF pada seluruh tab.
        foreach (['disetujui', 'dibatalkan', 'rekap', 'anggaran', 'budget-manager', 'notes'] as $tab) {
            $pdfResponse = $this->actingAs($admin)->get(route('admin.schedule.pgo.export.pdf', [
                'tab' => $tab,
                'year' => 2026,
                'scope' => 'important',
            ]));
            $pdfResponse->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
        }
    }

    public function test_admin_can_fix_scope_typo_on_unevaluated_pending_request(): void
    {
        $admin = $this->admin();

        $adminPending = $this->actingAs($admin)->postJson(route('admin.schedule.pgo.requests.store'), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'material_no' => '6100024199',
            'short_text' => 'PEKERJAAN PENDING TYPO',
            'scope_of_work' => 'Typo lingkup awal PGO',
            'qty' => 1,
            'uom' => 'LOT',
            'price' => 5000000,
            'status' => 'Pending',
        ]);

        $adminPending->assertCreated()
            ->assertJsonPath('record.scope_locked', false);

        $this->actingAs($admin)->putJson(route('admin.schedule.pgo.requests.update', (int) $adminPending->json('record.id')), [
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'material_no' => '6100024199',
            'short_text' => 'PEKERJAAN PENDING TYPO',
            'scope_of_work' => 'Lingkup PGO sudah diperbaiki',
            'qty' => 1,
            'uom' => 'LOT',
            'price' => 5000000,
            'status' => 'Pending',
        ])->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Lingkup PGO sudah diperbaiki')
            ->assertJsonPath('record.scope_locked', false);
    }

    private function admin(): User
    {
        return User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
    }

    private function loadSpreadsheet(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'sp-xlsx-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }
}
