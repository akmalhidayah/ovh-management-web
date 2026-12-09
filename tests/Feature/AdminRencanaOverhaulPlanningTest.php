<?php

namespace Tests\Feature;

use App\Models\MasterDataRecord;
use App\Models\OverhaulNote;
use App\Models\OverhaulPlanningActivity;
use App\Models\OverhaulScheduleItem;
use App\Models\OverhaulScheduleRevision;
use App\Models\OverhaulWorkProgram;
use App\Models\User;
use App\Services\OverhaulPlanningService;
use App\Support\AdminMenuPermissions;
use Database\Seeders\OverhaulPlanningSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;
use Tests\TestCase;

class AdminRencanaOverhaulPlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tangkap log modul agar bisa diperiksa tanpa menulis file.
        config(['logging.channels.overhaul_planning' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
    }

    public function test_data_endpoint_starts_clean_without_dummy_data_and_loads_master_data_suggestions(): void
    {
        $this->seed(OverhaulPlanningSeeder::class);
        MasterDataRecord::create([
            'document_category' => MasterDataRecord::CATEGORY_QC,
            'year' => '2027',
            'func_location' => 'ST-5301-PK-501',
            'equipment_no' => '20009999',
            'section_no' => '501PK01',
            'description' => 'PACKER UNIT 5',
            'plant' => 'Tonasa Unit Baru',
            'area' => 'Packer 5',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())->getJson(route('admin.kalender-overhaul.data'));

        $response->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.programs', [])
            ->assertJsonPath('data.notes.overhaul', [])
            ->assertJsonPath('data.notes.barang', [])
            ->assertJsonPath('data.notes.jasa', [])
            ->assertJsonPath('data.updated', null)
            ->assertJsonStructure([
                'data' => [
                    'schedules',
                    'locks',
                    'latest',
                    'revisionInfo',
                    'areas',
                    'notes' => ['overhaul', 'barang', 'jasa'],
                    'programs',
                    'programAreas',
                    'plantOptions',
                    'areaOptions',
                    'updated',
                ],
            ]);

        $this->assertSame([], $response->json('data.schedules'));
        $this->assertContains('Tonasa Unit Baru', $response->json('data.plantOptions'));
        $this->assertContains('Packer 5', $response->json('data.areaOptions'));
    }

    public function test_purge_migration_removes_only_unowned_dummy_rows_and_preserves_user_records(): void
    {
        $admin = $this->admin();

        $dummyRevision = OverhaulScheduleRevision::create(['kind' => 'overhaul', 'year' => 2027, 'revision_no' => 0, 'lock_version' => 0]);
        OverhaulScheduleItem::create(['revision_id' => $dummyRevision->id, 'position' => 0, 'plant' => 'Tonasa 5', 'area' => 'Kiln', 'plan_days' => 18]);
        OverhaulNote::create(['context' => 'overhaul', 'note_date' => '2026-10-27', 'body' => 'Catatan dummy lama']);
        OverhaulWorkProgram::create(['year' => 2027, 'plant' => 'Tonasa 5', 'area' => 'Kiln', 'description' => 'Program dummy lama', 'status' => 'menunggu']);

        $userRevision = OverhaulScheduleRevision::create([
            'kind' => 'overhaul',
            'year' => 2026,
            'revision_no' => 0,
            'lock_version' => 0,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        OverhaulScheduleItem::create(['revision_id' => $userRevision->id, 'position' => 0, 'plant' => 'Tonasa 4', 'area' => 'Kiln', 'plan_days' => 20]);
        $userNote = OverhaulNote::create([
            'context' => 'overhaul',
            'note_date' => '2026-12-08',
            'body' => 'Catatan produksi asli',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $userProgram = OverhaulWorkProgram::create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'area' => 'Kiln',
            'description' => 'Program produksi asli',
            'status' => 'menunggu',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $migration = require database_path('migrations/2026_12_08_000003_purge_seeded_dummy_overhaul_planning_data.php');
        $migration->up();

        $this->assertDatabaseMissing('overhaul_schedule_revisions', ['id' => $dummyRevision->id]);
        $this->assertDatabaseMissing('overhaul_notes', ['body' => 'Catatan dummy lama']);
        $this->assertDatabaseMissing('overhaul_work_programs', ['description' => 'Program dummy lama']);

        $this->assertDatabaseHas('overhaul_schedule_revisions', ['id' => $userRevision->id]);
        $this->assertDatabaseHas('overhaul_notes', ['id' => $userNote->id]);
        $this->assertDatabaseHas('overhaul_work_programs', ['id' => $userProgram->id]);
    }

    public function test_plan_creates_revision_zero_then_only_the_next_revision(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.schedules.save'), $this->barangPayload(2028, 0, null))
            ->assertOk()
            ->assertJsonPath('message', 'Jadwal rencana tersimpan.')
            ->assertJsonPath('data.latest.barang:2028', 0)
            ->assertJsonPath('data.locks.barang:2028:0', 0)
            ->assertJsonPath('data.schedules.barang:2028:0.0.name', 'Perencanaan anggaran');

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.schedules.save'), $this->barangPayload(2028, 2, null))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('changes.0.revision');

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.schedules.save'), $this->barangPayload(2028, 1, null, 'Perencanaan anggaran revisi'))
            ->assertOk()
            ->assertJsonPath('data.latest.barang:2028', 1)
            ->assertJsonPath('data.schedules.barang:2028:0.0.name', 'Perencanaan anggaran')
            ->assertJsonPath('data.schedules.barang:2028:1.0.name', 'Perencanaan anggaran revisi');

        // Revisi lama terkunci walaupun lock_version-nya benar.
        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.schedules.save'), $this->barangPayload(2028, 0, 0))
            ->assertConflict()
            ->assertJsonPath('reason', 'revision_locked');

        $this->assertSame(2, OverhaulPlanningActivity::query()->where('action', 'schedule.plan')->count());
        $this->assertNotNull(OverhaulPlanningActivity::query()->value('ip_address'));
    }

    public function test_stale_lock_version_returns_conflict_and_is_logged(): void
    {
        $admin = $this->admin();
        $route = route('admin.kalender-overhaul.schedules.save');

        $this->actingAs($admin)->postJson($route, $this->barangPayload(2028, 0, null))->assertOk();
        $this->actingAs($admin)->postJson($route, $this->barangPayload(2028, 0, 0, 'Perubahan pertama'))->assertOk();

        // Pengguna lain masih memegang lock_version lama (0).
        $this->actingAs($admin)->postJson($route, $this->barangPayload(2028, 0, 0, 'Perubahan basi'))
            ->assertConflict()
            ->assertJsonPath('reason', 'stale_data');

        $this->assertDatabaseHas('overhaul_schedule_items', ['name' => 'Perubahan pertama']);
        $this->assertDatabaseMissing('overhaul_schedule_items', ['name' => 'Perubahan basi']);
        $this->assertTrue($this->logHandler()->hasWarningThatContains('stale_data'));
    }

    public function test_actual_mode_only_updates_realisation_and_keeps_procurement_plan_locked(): void
    {
        $admin = $this->admin();
        $revision = $this->createBarangFixture($admin);
        $item = $revision->items()->where('name', 'Kirim list ajuan disetujui ke PSC')->firstOrFail();

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.schedules.save'), [
                'kind' => 'barang',
                'mode' => 'actual',
                'changes' => [[
                    'year' => 2027,
                    'revision' => 0,
                    'lock_version' => 0,
                    'rows' => [[
                        'id' => (string) $item->id,
                        'name' => 'Nama diganti lewat realisasi',
                        'pic' => 'HACK',
                        'plan' => ['start' => '2020-01-01', 'end' => '2020-01-02', 'days' => null],
                        'actual' => ['start' => '2026-12-02', 'end' => '2026-12-20', 'days' => null],
                    ]],
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Realisasi jadwal tersimpan.');

        $updated = OverhaulScheduleItem::query()
            ->where('revision_id', $revision->id)
            ->where('name', 'Kirim list ajuan disetujui ke PSC')
            ->firstOrFail();

        $this->assertSame('2026-12-01', $updated->plan_start->format('Y-m-d'));
        $this->assertSame('2026-12-15', $updated->plan_end->format('Y-m-d'));
        $this->assertSame('OVH', $updated->pic);
        $this->assertSame('2026-12-02', $updated->actual_start->format('Y-m-d'));
        $this->assertSame('2026-12-20', $updated->actual_end->format('Y-m-d'));
        // Baris lain tidak ikut terhapus walaupun tidak dikirim.
        $this->assertSame(2, OverhaulScheduleItem::query()->where('revision_id', $revision->id)->count());
        $this->assertSame(1, $revision->fresh()->lock_version);
    }

    public function test_plan_mode_cannot_remove_activities_that_already_have_realisation(): void
    {
        $admin = $this->admin();
        $this->createBarangFixture($admin);

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.schedules.save'), [
                'kind' => 'barang',
                'mode' => 'plan',
                'changes' => [['year' => 2027, 'revision' => 0, 'lock_version' => 0, 'rows' => []]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('changes.0.rows');

        $this->assertSame(2, OverhaulScheduleItem::query()->whereHas('revision', fn ($q) => $q->where('kind', 'barang'))->count());
    }

    public function test_plan_mode_automatically_derives_and_locks_end_date_from_start_and_days(): void
    {
        $admin = $this->admin();
        $route = route('admin.kalender-overhaul.schedules.save');

        // Overhaul + Kalender: mulai + hari menghitung tanggal selesai otomatis, dan estimasi hari tanpa tanggal tetap tersimpan.
        $this->actingAs($admin)
            ->postJson($route, [
                'kind' => 'overhaul',
                'mode' => 'plan',
                'changes' => [
                    [
                        'year' => 2027,
                        'revision' => 0,
                        'lock_version' => null,
                        'rows' => [
                            [
                                'id' => null,
                                'plant' => 'Tonasa 5',
                                'area' => 'Kiln',
                                'plan' => ['start' => '2027-03-01', 'end' => '2027-01-01', 'days' => 28],
                                'actual' => ['start' => null, 'end' => null, 'days' => null],
                            ],
                            [
                                'id' => null,
                                'plant' => 'Tonasa 4',
                                'area' => 'Finish Mill 419',
                                'plan' => ['start' => '2027-03-01', 'end' => null, 'days' => 22.5],
                                'actual' => ['start' => null, 'end' => null, 'days' => null],
                            ],
                        ],
                    ],
                    [
                        'year' => 2030,
                        'revision' => 0,
                        'lock_version' => null,
                        'rows' => [[
                            'id' => null,
                            'plant' => 'Tonasa 5',
                            'area' => 'Kiln',
                            'plan' => ['start' => null, 'end' => null, 'days' => 22.5],
                            'actual' => ['start' => null, 'end' => null, 'days' => null],
                        ]],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.schedules.overhaul:2027:0.0.plan.start', '2027-03-01')
            ->assertJsonPath('data.schedules.overhaul:2027:0.0.plan.end', '2027-03-28')
            ->assertJsonPath('data.schedules.overhaul:2027:0.0.plan.days', null)
            ->assertJsonPath('data.schedules.overhaul:2027:0.1.plan.end', '2027-03-23')
            ->assertJsonPath('data.schedules.overhaul:2030:0.0.plan.start', '')
            ->assertJsonPath('data.schedules.overhaul:2030:0.0.plan.end', '')
            ->assertJsonPath('data.schedules.overhaul:2030:0.0.plan.days', 22.5);

        // Barang/Jasa: mulai + hari menghitung tanggal selesai otomatis.
        $this->actingAs($admin)
            ->postJson($route, [
                'kind' => 'barang',
                'mode' => 'plan',
                'changes' => [[
                    'year' => 2027,
                    'revision' => 0,
                    'lock_version' => null,
                    'rows' => [[
                        'id' => null,
                        'name' => 'Proses pengadaan tender',
                        'pic' => 'PENGADAAN',
                        'plan' => ['start' => '2027-06-01', 'end' => null, 'days' => 10],
                        'actual' => ['start' => null, 'end' => null, 'days' => null],
                    ]],
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.schedules.barang:2027:0.0.plan.end', '2027-06-10');

        // Hari < 1 ditolak bila tanggal mulai diisi.
        $this->actingAs($admin)
            ->postJson($route, [
                'kind' => 'overhaul',
                'mode' => 'plan',
                'changes' => [[
                    'year' => 2028,
                    'revision' => 0,
                    'lock_version' => null,
                    'rows' => [[
                        'id' => null,
                        'plant' => 'Tonasa 5',
                        'area' => 'Kiln',
                        'plan' => ['start' => '2028-03-01', 'end' => null, 'days' => 0],
                        'actual' => ['start' => null, 'end' => null, 'days' => null],
                    ]],
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('changes.0.rows');
    }

    public function test_overhaul_rows_are_validated_for_duplicates_dates_and_year(): void
    {
        $row = fn (string $area, string $start, string $end) => [
            'id' => null,
            'plant' => 'Tonasa 5',
            'area' => $area,
            'plan' => ['start' => $start, 'end' => $end, 'days' => null],
            'actual' => ['start' => null, 'end' => null, 'days' => null],
        ];

        $response = $this->actingAs($this->admin())
            ->postJson(route('admin.kalender-overhaul.schedules.save'), [
                'kind' => 'overhaul',
                'mode' => 'plan',
                'changes' => [['year' => 2029, 'revision' => 0, 'lock_version' => null, 'rows' => [
                    $row('Kiln', '2029-03-01', '2029-03-20'),
                    $row('kiln', '2029-04-01', '2029-04-20'),
                    $row('Finish Mill 552', '2029-05-10', '2029-05-01'),
                    $row('Raw Mill', '2030-01-01', '2030-01-05'),
                ]]],
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('changes.0.rows');
        $messages = implode(' ', $response->json('errors')['changes.0.rows']);
        $this->assertStringContainsString('sudah ada pada jadwal', $messages);
        $this->assertStringContainsString('tidak boleh sebelum tanggal mulai', $messages);
        $this->assertStringContainsString('harus berada pada tahun 2029', $messages);
        $this->assertSame(0, OverhaulScheduleRevision::query()->count());
    }

    public function test_request_validation_rejects_malformed_payloads(): void
    {
        $route = route('admin.kalender-overhaul.schedules.save');
        $admin = $this->admin();

        $this->actingAs($admin)->postJson($route, ['kind' => 'capex', 'mode' => 'plan', 'changes' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kind', 'changes']);

        $payload = $this->barangPayload(2028, 0, null);
        $payload['changes'][0]['rows'][0]['plan']['start'] = '01-02-2028';
        $payload['changes'][0]['rows'][0]['name'] = str_repeat('x', 161);

        $this->actingAs($admin)->postJson($route, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['changes.0.rows.0.plan.start', 'changes.0.rows.0.name']);
    }

    public function test_notes_crud_uses_expected_status_codes_and_soft_deletes(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.notes.store'), [
                'context' => 'jasa',
                'note_date' => '2026-12-08',
                'body' => '<script>alert(1)</script> Jadwal vendor mundur',
            ])
            ->assertCreated()
            ->assertJsonPath('record.text', '<script>alert(1)</script> Jadwal vendor mundur')
            ->assertJsonPath('data.notes.jasa.0.date', '2026-12-08');

        $id = (int) $created->json('record.id');

        $this->actingAs($admin)
            ->putJson(route('admin.kalender-overhaul.notes.update', $id), ['note_date' => '2026-12-09', 'body' => 'Diperbarui'])
            ->assertOk()
            ->assertJsonPath('record.text', 'Diperbarui');

        $this->actingAs($admin)
            ->putJson(route('admin.kalender-overhaul.notes.update', $id), ['note_date' => '2026-12-09', 'body' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->actingAs($admin)->deleteJson(route('admin.kalender-overhaul.notes.destroy', $id))->assertNoContent();
        $this->actingAs($admin)->deleteJson(route('admin.kalender-overhaul.notes.destroy', $id))->assertNotFound();

        $this->assertSoftDeleted('overhaul_notes', ['id' => $id]);
        $this->assertSame(
            ['note.created', 'note.updated', 'note.deleted'],
            OverhaulPlanningActivity::query()->orderBy('id')->pluck('action')->all()
        );
    }

    public function test_work_programs_crud_and_confirmation_flow(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.programs.store'), [
                'year' => 2027,
                'plant' => 'Tonasa 4',
                'area' => 'Kiln',
                'description' => 'Format lama tunggal ditolak pada POST',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['descriptions', 'description']);

        $created = $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.programs.store'), [
                'year' => 2027,
                'plant' => 'Tonasa 4',
                'area' => 'Kiln',
                'descriptions' => ['Penggantian shell kiln', 'Penggantian tyre kiln'],
            ])
            ->assertCreated()
            ->assertJsonCount(2, 'records')
            ->assertJsonPath('records.0.year', 2027)
            ->assertJsonPath('records.0.plant', 'Tonasa 4')
            ->assertJsonPath('records.0.status', OverhaulWorkProgram::STATUS_PENDING);

        $id = (int) $created->json('records.0.id');

        $this->actingAs($admin)
            ->patchJson(route('admin.kalender-overhaul.programs.confirm', $id))
            ->assertOk()
            ->assertJsonPath('record.status', OverhaulWorkProgram::STATUS_CONFIRMED)
            ->assertJsonPath('record.confirmedBy', $admin->name);

        // Konfirmasi berulang bersifat idempotent (tidak menggandakan log aktivitas).
        $this->actingAs($admin)
            ->patchJson(route('admin.kalender-overhaul.programs.confirm', $id))
            ->assertOk()
            ->assertJsonPath('record.status', OverhaulWorkProgram::STATUS_CONFIRMED);
        $this->assertSame(1, OverhaulPlanningActivity::query()->where('action', 'program.confirmed')->count());

        // Perubahan isi program yang sudah dikonfirmasi mengembalikan status ke Menunggu.
        $this->actingAs($admin)
            ->putJson(route('admin.kalender-overhaul.programs.update', $id), [
                'year' => 2028,
                'plant' => 'Tonasa 4',
                'area' => 'Coal Mill',
                'description' => 'Penggantian bag filter',
            ])
            ->assertOk()
            ->assertJsonPath('record.year', 2028)
            ->assertJsonPath('record.area', 'Coal Mill')
            ->assertJsonPath('record.status', OverhaulWorkProgram::STATUS_PENDING)
            ->assertJsonPath('record.confirmedBy', null);

        $this->actingAs($admin)->deleteJson(route('admin.kalender-overhaul.programs.destroy', $id))->assertNoContent();
        $this->assertSoftDeleted('overhaul_work_programs', ['id' => $id]);
    }

    public function test_notes_excel_export_streams_filtered_xlsx_safely(): void
    {
        $admin = $this->admin();

        OverhaulNote::create([
            'context' => 'overhaul',
            'note_date' => '2026-12-08',
            'body' => '=HYPERLINK("http://evil.test","klik") Jadwal kiln maju',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        OverhaulNote::create([
            'context' => 'overhaul',
            'note_date' => '2026-12-07',
            'body' => 'Catatan lain yang tersaring keluar',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        OverhaulNote::create([
            'context' => 'barang',
            'note_date' => '2026-12-08',
            'body' => 'Catatan tab barang',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.kalender-overhaul.notes.export', ['context' => 'tidak-valid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('context');

        $response = $this->actingAs($admin)
            ->get(route('admin.kalender-overhaul.notes.export', ['context' => 'overhaul', 'search' => 'kiln']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->spreadsheet($response)->getActiveSheet();
        $this->assertSame('Catatan', $sheet->getTitle());
        $this->assertSame('Informasi / Catatan Penting – Overhaul', $sheet->getCell('A1')->getValue());
        $this->assertSame('=HYPERLINK("http://evil.test","klik") Jadwal kiln maju', $sheet->getCell('C5')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C5')->getDataType());
        $this->assertNull($sheet->getCell('C6')->getValue());
    }

    public function test_approval_role_with_menu_access_is_read_only(): void
    {
        $admin = $this->admin();
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.kalender-overhaul'],
        ]);
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $note = OverhaulNote::create([
            'context' => 'overhaul',
            'note_date' => '2026-12-08',
            'body' => 'Catatan awal admin',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $program = OverhaulWorkProgram::create([
            'year' => 2027,
            'plant' => 'Tonasa 5',
            'area' => 'Kiln',
            'description' => 'Program awal admin',
            'status' => OverhaulWorkProgram::STATUS_PENDING,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($approval)->get(route('admin.kalender-overhaul'))
            ->assertOk()
            ->assertSee('Lihat Semua')
            ->assertSee('Lihat Program Kerja')
            ->assertDontSee('Update Gantt Chart')
            ->assertDontSee('Buat Jadwal')
            ->assertDontSee('Kelola Informasi')
            ->assertDontSee('Kelola Catatan')
            ->assertDontSee('Kelola Program Kerja');

        $this->actingAs($approval)->getJson(route('admin.kalender-overhaul.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->get(route('admin.kalender-overhaul.notes.export', ['context' => 'overhaul']))
            ->assertOk();

        $this->actingAs($approval)->postJson(route('admin.kalender-overhaul.schedules.save'), $this->barangPayload(2028, 0, null))
            ->assertForbidden();
        $this->actingAs($approval)->postJson(route('admin.kalender-overhaul.notes.store'), [
            'context' => 'overhaul', 'note_date' => '2026-12-08', 'body' => 'Tidak boleh',
        ])->assertForbidden();
        $this->actingAs($approval)->deleteJson(route('admin.kalender-overhaul.notes.destroy', $note))->assertForbidden();
        $this->actingAs($approval)->postJson(route('admin.kalender-overhaul.programs.store'), [
            'year' => 2027, 'plant' => 'Tonasa 5', 'area' => 'Kiln', 'descriptions' => ['Tidak boleh'],
        ])->assertForbidden();
        $this->actingAs($approval)->patchJson(route('admin.kalender-overhaul.programs.confirm', $program))->assertForbidden();
        $this->actingAs($approval)->deleteJson(route('admin.kalender-overhaul.programs.destroy', $program))->assertForbidden();

        $this->assertNotSoftDeleted('overhaul_notes', ['id' => $note->id]);
        $this->assertNotSoftDeleted('overhaul_work_programs', ['id' => $program->id]);
        $this->assertSame(OverhaulWorkProgram::STATUS_PENDING, $program->fresh()->status);
        $this->assertSame(0, OverhaulPlanningActivity::query()->count());
    }

    public function test_users_without_the_menu_are_blocked(): void
    {
        $this->getJson(route('admin.kalender-overhaul.data'))->assertUnauthorized();

        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)->postJson(route('admin.kalender-overhaul.notes.store'), [
            'context' => 'overhaul', 'note_date' => '2026-12-08', 'body' => 'Tanpa menu',
        ])->assertForbidden();

        $user = User::factory()->create();
        $this->actingAs($user)->getJson(route('admin.kalender-overhaul.data'))
            ->assertRedirect(route($user->dashboardRouteName()));
    }

    public function test_unexpected_errors_return_500_without_leaking_details_and_are_logged(): void
    {
        $this->mock(OverhaulPlanningService::class, function ($mock): void {
            $mock->shouldReceive('state')->andThrow(new RuntimeException('SQLSTATE rahasia'));
        });

        $response = $this->actingAs($this->admin())->getJson(route('admin.kalender-overhaul.data'));

        $response->assertStatus(500)
            ->assertJsonPath('message', 'Terjadi kesalahan pada server. Perubahan tidak disimpan, silakan coba lagi.');
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertTrue($this->logHandler()->hasErrorThatContains('permintaan gagal diproses'));
    }

    private function admin(): User
    {
        return User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);
    }

    private function createBarangFixture(User $admin): OverhaulScheduleRevision
    {
        $revision = OverhaulScheduleRevision::create([
            'kind' => 'barang',
            'year' => 2027,
            'revision_no' => 0,
            'lock_version' => 0,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        OverhaulScheduleItem::create([
            'revision_id' => $revision->id,
            'position' => 0,
            'name' => 'Perencanaan & persetujuan anggaran',
            'pic' => 'OVH',
            'plan_start' => '2026-10-19',
            'plan_end' => '2026-10-25',
            'actual_start' => '2026-10-19',
            'actual_end' => '2026-11-04',
        ]);

        OverhaulScheduleItem::create([
            'revision_id' => $revision->id,
            'position' => 1,
            'name' => 'Kirim list ajuan disetujui ke PSC',
            'pic' => 'OVH',
            'plan_start' => '2026-12-01',
            'plan_end' => '2026-12-15',
        ]);

        return $revision;
    }

    private function barangPayload(int $year, int $revision, ?int $lockVersion, string $name = 'Perencanaan anggaran'): array
    {
        return [
            'kind' => 'barang',
            'mode' => 'plan',
            'changes' => [[
                'year' => $year,
                'revision' => $revision,
                'lock_version' => $lockVersion,
                'rows' => [[
                    'id' => null,
                    'name' => $name,
                    'pic' => 'OVH',
                    'plan' => ['start' => "{$year}-01-10", 'end' => "{$year}-02-10", 'days' => null],
                    'actual' => ['start' => null, 'end' => null, 'days' => null],
                ]],
            ]],
        ];
    }

    private function logHandler(): TestHandler
    {
        return Log::channel('overhaul_planning')->getLogger()->getHandlers()[0];
    }

    private function spreadsheet(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'rop-notes-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }
}
