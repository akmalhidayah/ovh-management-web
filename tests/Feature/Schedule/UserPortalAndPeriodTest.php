<?php

namespace Tests\Feature\Schedule;

use App\Models\ScheduleJasaRequest;
use App\Models\ScheduleMeetingMinute;
use App\Models\ScheduleMeetingTor;
use App\Models\SchedulePgoRequest;
use App\Models\ScheduleSubmissionPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserPortalAndPeriodTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_userpanel_supports_three_simultaneous_user_access_modes_and_mode_switching(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create([
            'name' => 'PIC Tiga Akses',
            'email' => 'tiga.akses@ovh.test',
            'usertype' => 'user',
            'role' => 'commissioning',
            'secondary_role' => 'qc',
            'can_submit_schedule' => false,
        ]);

        // Sebelum diaktifkan, user hanya punya 2 akses (commissioning + qc) dan dialihkan jika buka portal rencana-kerja.
        $this->assertSame(['user:commissioning', 'user:qc'], $user->availableAccessModes());
        $this->actingAs($user)
            ->withSession(['active_access_mode' => 'user', 'active_user_role' => 'commissioning'])
            ->get(route('user.rencana-kerja.dashboard'))
            ->assertRedirect(route('user.commissioning.dashboard'));

        // Admin mengaktifkan can_submit_schedule lewat Userpanel.
        $this->actingAs($admin)
            ->put(route('admin.user-panel.update', $user), [
                'name' => 'PIC Tiga Akses',
                'email' => 'tiga.akses@ovh.test',
                'phone' => '081234567800',
                'usertype' => 'user',
                'role' => 'commissioning',
                'secondary_role' => 'qc',
                'can_submit_schedule' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->canSubmitSchedule());
        $this->assertSame(
            ['user:commissioning', 'user:qc', 'user:rencana_kerja'],
            $user->availableAccessModes()
        );

        // Userpanel menampilkan badge Rencana Kerja di kolom Akses Tambahan.
        $this->actingAs($admin)
            ->get(route('admin.user-panel'))
            ->assertOk()
            ->assertSee('PIC Tiga Akses')
            ->assertSee('Rencana Kerja');

        // Halaman pilih akses menampilkan ke-3 opsi akses user.
        $this->actingAs($user)
            ->get(route('access.choose'))
            ->assertOk()
            ->assertSee('User Commissioning')
            ->assertSee('User Quality Control')
            ->assertSee('User Rencana Kerja');

        // Switch 1 klik antar ke-3 mode berjalan mulus.
        $this->actingAs($user)
            ->post(route('access.switch'), ['mode' => 'user:rencana_kerja'])
            ->assertRedirect(route('user.rencana-kerja.dashboard'))
            ->assertSessionHas('active_user_role', 'rencana_kerja');

        $this->actingAs($user)
            ->withSession(['active_access_mode' => 'user', 'active_user_role' => 'rencana_kerja'])
            ->get(route('user.rencana-kerja.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Rencana Kerja')
            ->assertSee('Pindah ke Commissioning')
            ->assertSee('Pindah ke Quality Control');

        $this->actingAs($user)
            ->withSession(['active_access_mode' => 'user', 'active_user_role' => 'rencana_kerja'])
            ->get(route('user.rencana-kerja.profile'))
            ->assertOk()
            ->assertSee('Profil Rencana Kerja');

        // Admin juga dapat mematikan kembali can_submit_schedule tanpa merusak role & secondary_role.
        $this->actingAs($admin)
            ->put(route('admin.user-panel.update', $user), [
                'name' => 'PIC Tiga Akses',
                'email' => 'tiga.akses@ovh.test',
                'phone' => '081234567800',
                'usertype' => 'user',
                'role' => 'commissioning',
                'secondary_role' => 'qc',
                'can_submit_schedule' => '0',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertFalse($user->canSubmitSchedule());
        $this->assertSame(['user:commissioning', 'user:qc'], $user->availableAccessModes());
    }

    public function test_submission_periods_admin_control_approval_rejection_and_closed_period_guard(): void
    {
        $admin = $this->admin();
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => User::ROLE_APPROVAL]);
        $portalUser = $this->portalUser();

        // Approval ditolak 403 saat mengakses/mengubah konfigurasi periode pengajuan.
        $this->actingAs($approval)
            ->getJson(route('admin.schedule.submission-periods.index', ['year' => 2026]))
            ->assertForbidden();

        $this->actingAs($approval)
            ->putJson(route('admin.schedule.submission-periods.update'), [
                'year' => 2026,
                'periods' => [['module' => 'barang', 'is_open' => true]],
            ])
            ->assertForbidden();

        // Default tertutup -> user ditolak 422 saat mencoba membuat ajuan Barang.
        $this->actingAs($portalUser)
            ->postJson(route('user.rencana-kerja.requests.store', ['module' => 'barang']), [
                'is_draft' => true,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['period']);

        // Admin membuka periode Barang 2026.
        $this->actingAs($admin)
            ->putJson(route('admin.schedule.submission-periods.update'), [
                'year' => 2026,
                'periods' => [
                    [
                        'module' => 'barang',
                        'is_open' => true,
                        'announcement' => 'Silakan input usulan Barang sebelum batas waktu.',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('year', 2026);

        // User kini berhasil menyimpan ajuan.
        $created = $this->actingAs($portalUser)
            ->postJson(route('user.rencana-kerja.requests.store', ['module' => 'barang']), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'short_text' => 'BEARING ROLLER KILN 5',
                'qty' => 2,
                'uom' => 'EA',
                'price' => 15000000,
            ])
            ->assertCreated();

        $recordId = (int) $created->json('record.id');

        // Admin menutup kembali periode Barang 2026.
        $this->actingAs($admin)
            ->putJson(route('admin.schedule.submission-periods.update'), [
                'year' => 2026,
                'periods' => [
                    ['module' => 'barang', 'is_open' => false],
                ],
            ])
            ->assertOk();

        // Saat periode ditutup, user ditolak 422 untuk edit maupun hapus, tetapi tetap bisa melihat riwayatnya.
        $this->actingAs($portalUser)
            ->putJson(route('user.rencana-kerja.requests.update', ['module' => 'barang', 'id' => $recordId]), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'short_text' => 'COBA UBAH SAAT TUTUP',
                'qty' => 2,
                'uom' => 'EA',
                'price' => 15000000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['period']);

        $this->actingAs($portalUser)
            ->deleteJson(route('user.rencana-kerja.requests.destroy', ['module' => 'barang', 'id' => $recordId]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['period']);

        $this->actingAs($portalUser)
            ->getJson(route('user.rencana-kerja.data', ['year' => 2026, 'module' => 'barang']))
            ->assertOk()
            ->assertJsonCount(1, 'data.rowsByModule.barang')
            ->assertJsonPath('data.rowsByModule.barang.0.can_mutate', false);
    }

    public function test_user_can_submit_draft_and_final_across_all_five_modules_with_anti_tampering(): void
    {
        Storage::fake('local');
        $user = $this->portalUser('Budi Unit Kiln');
        $this->openAllPeriods(2026);

        // 1. BARANG (Draft + Final + Drawing + Anti-Tampering field evaluasi)
        $this->actingAs($user)
            ->postJson(route('user.rencana-kerja.requests.store', ['module' => 'barang']), [
                'is_draft' => true,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
            ])
            ->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.source', 'user_portal');

        $barangFinal = $this->actingAs($user)
            ->post(route('user.rencana-kerja.requests.store', ['module' => 'barang']), [
                'is_draft' => '0',
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'material_no' => '5100099111',
                'short_text' => 'GEARBOX DRIVE KILN',
                'qty' => 2,
                'uom' => 'UNIT',
                'price' => 25000000,
                'drawing' => $this->validPngUpload('drawing-barang.png'),
                // Percobaan injeksi field evaluasi oleh user:
                'status' => 'Lanjut',
                'qty_approved' => 2,
                'price_approved' => 25000000,
                'approved_total_price' => 50000000,
                'evaluation_note' => 'Disetujui sendiri oleh user',
                'order_no' => 'ORD-HACK',
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $barangFinal->assertJsonPath('record.source', 'user_portal')
            ->assertJsonPath('record.submitted_by_name', 'Budi Unit Kiln')
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.total_price', 50000000)
            ->assertJsonPath('record.approved_total_price', 0)
            ->assertJsonPath('record.qty_approved', null)
            ->assertJsonPath('record.evaluation_note', '')
            ->assertJsonPath('record.order_no', '');

        // 2. JASA (Final + Anti-Tampering)
        $this->actingAs($user)
            ->postJson(route('user.rencana-kerja.requests.store', ['module' => 'jasa']), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 4',
                'area' => 'Raw Mill',
                'unit' => 'SEKSI PEMEL. RKC 4',
                'description' => 'Jasa Overhaul Gearbox Raw Mill 4',
                'duration' => 10,
                'uom_duration' => 'Hari',
                'qty' => 1,
                'uom_qty' => 'LOT',
                'price' => 120000000,
                'status' => 'Lanjut',
                'process' => 'Tender',
            ])
            ->assertCreated()
            ->assertJsonPath('record.source', 'user_portal')
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.process', '')
            ->assertJsonPath('record.total_price', 120000000)
            ->assertJsonPath('record.approved_total_price', 0);

        // 3. CAPEX (Final + Drawing)
        $this->actingAs($user)
            ->post(route('user.rencana-kerja.requests.store', ['module' => 'capex']), [
                'is_draft' => '0',
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI LISTRIK T5',
                'project' => 'Upgrade VFD ID Fan Tonasa 5',
                'items' => json_encode([
                    ['material_no' => 'CAP-01', 'short_text' => 'PANEL VFD MV', 'qty' => 1, 'uom' => 'SET', 'price' => 450000000],
                ]),
                'drawing' => $this->validPngUpload('capex-panel.png'),
                'pic' => 'Evaluator Palsu',
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('record.source', 'user_portal')
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.pic', '')
            ->assertJsonPath('record.total_price', 450000000);

        // 4. FABRIKASI (Final + Nested Materials Auto-Sum + Drawing)
        $fab = $this->actingAs($user)
            ->post(route('user.rencana-kerja.requests.store', ['module' => 'fabrikasi']), [
                'is_draft' => '0',
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'EP/DC',
                'work_type' => 'Fabrikasi',
                'executor' => 'BMS',
                'pic_user' => 'Budi Unit Kiln',
                'pic_phone' => '0811445566',
                'short_text' => 'Fabrikasi Hopper EP 5',
                'scope_of_work' => 'Fabrikasi hopper lengkap sesuai drawing SAP.',
                'qty' => 1,
                'uom' => 'LOT',
                'price' => 1000,
                'materials' => json_encode([
                    ['material_no' => '510001', 'description' => 'PLATE SS400 10MM', 'qty' => 4, 'uom' => 'EA', 'unit_price' => 5000000],
                    ['material_no' => '510002', 'description' => 'CNP 150', 'qty' => 5, 'uom' => 'BTG', 'unit_price' => 2000000],
                ]),
                'drawing' => $this->validPngUpload('fab-hopper.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $fab->assertJsonPath('record.source', 'user_portal')
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.materials_count', 2)
            ->assertJsonPath('record.total_price', 30000000)
            ->assertJsonPath('record.drawing_status', 'Sudah Diunggah');

        // 5. PGO & TS (Final + Location Photo + Drawing + Days + Scope)
        $pgo = $this->actingAs($user)
            ->post(route('user.rencana-kerja.requests.store', ['module' => 'pgo']), [
                'is_draft' => '0',
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'executor' => 'TS',
                'short_text' => 'Perbaikan Castable Burner Pipe',
                'scope_of_work' => 'Bongkar castable lama dan cor ulang burner pipe.',
                'days' => 5,
                'qty' => 1,
                'uom' => 'LOT',
                'price' => 35000000,
                'location_photo' => $this->validPngUpload('foto-lokasi-pgo.png'),
                'drawing' => $this->validPngUpload('drawing-pgo.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $pgo->assertJsonPath('record.source', 'user_portal')
            ->assertJsonPath('record.executor', 'TS')
            ->assertJsonPath('record.status', 'Pending')
            ->assertJsonPath('record.total_price', 35000000);
        $this->assertNotEmpty($pgo->json('record.location_photo_url'));
        $this->assertNotEmpty($pgo->json('record.drawing_url'));
    }

    public function test_ownership_isolation_and_evaluation_lock_between_users_and_admin(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $userA = $this->portalUser('User A');
        $userB = $this->portalUser('User B');
        $this->openAllPeriods(2026);

        // User A membuat ajuan PGO dengan foto lokasi.
        $created = $this->actingAs($userA)
            ->post(route('user.rencana-kerja.requests.store', ['module' => 'pgo']), [
                'is_draft' => '0',
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'executor' => 'PGO',
                'short_text' => 'Pekerjaan Milik User A',
                'scope_of_work' => 'Scope asli User A v1',
                'qty' => 2,
                'uom' => 'LOT',
                'price' => 10000000,
                'location_photo' => $this->validPngUpload('lokasi-a.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $pgoId = (int) $created->json('record.id');

        // User B tidak dapat melihat data User A di GET /data.
        $this->actingAs($userB)
            ->getJson(route('user.rencana-kerja.data', ['year' => 2026, 'module' => 'pgo']))
            ->assertOk()
            ->assertJsonCount(0, 'data.rowsByModule.pgo');

        // User B ditolak 403 saat mencoba edit, hapus, atau mengunduh foto lokasi milik User A.
        $this->actingAs($userB)
            ->putJson(route('user.rencana-kerja.requests.update', ['module' => 'pgo', 'id' => $pgoId]), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'executor' => 'PGO',
                'short_text' => 'Dibajak User B',
                'scope_of_work' => 'Scope bajakan',
                'qty' => 2,
                'uom' => 'LOT',
                'price' => 10000000,
            ])
            ->assertForbidden();

        $this->actingAs($userB)
            ->deleteJson(route('user.rencana-kerja.requests.destroy', ['module' => 'pgo', 'id' => $pgoId]))
            ->assertForbidden();

        $this->actingAs($userB)
            ->get(route('user.rencana-kerja.requests.attachment', [
                'module' => 'pgo',
                'id' => $pgoId,
                'type' => 'location_photo',
            ]))
            ->assertForbidden();

        // User A sendiri masih bisa mengunduh lampiran dan merevisi scope_of_work selama belum dievaluasi Admin.
        $this->actingAs($userA)
            ->get(route('user.rencana-kerja.requests.attachment', [
                'module' => 'pgo',
                'id' => $pgoId,
                'type' => 'location_photo',
            ]))
            ->assertOk();

        $this->actingAs($userA)
            ->putJson(route('user.rencana-kerja.requests.update', ['module' => 'pgo', 'id' => $pgoId]), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'executor' => 'PGO',
                'short_text' => 'Pekerjaan Milik User A',
                'scope_of_work' => 'Scope asli User A final',
                'qty' => 2,
                'uom' => 'LOT',
                'price' => 10000000,
            ])
            ->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Scope asli User A final');

        // Admin mengevaluasi ajuan User A di Admin Panel -> scope_of_work User A tetap terkunci read-only bagi Admin!
        $this->actingAs($admin)
            ->putJson(route('admin.schedule.pgo.requests.update', $pgoId), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'executor' => 'PGO',
                'short_text' => 'Pekerjaan Milik User A',
                'scope_of_work' => 'Admin mencoba menimpa scope user_portal',
                'qty' => 2,
                'uom' => 'LOT',
                'price' => 10000000,
                'status' => 'Lanjut',
                'qty_approved' => 1,
                'price_approved' => 10000000,
                'evaluation_note' => 'Disetujui 1 lot dulu.',
            ])
            ->assertOk()
            ->assertJsonPath('record.scope_of_work', 'Scope asli User A final')
            ->assertJsonPath('record.scope_locked', true)
            ->assertJsonPath('record.approved_total_price', 10000000);

        // Setelah dievaluasi Admin, User A tidak boleh lagi mengubah atau menghapus ajuan tersebut (422), namun dapat melihat hasil evaluasinya.
        $this->actingAs($userA)
            ->putJson(route('user.rencana-kerja.requests.update', ['module' => 'pgo', 'id' => $pgoId]), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'unit' => 'SEKSI OPERASI KILN 5',
                'executor' => 'PGO',
                'short_text' => 'Coba ubah setelah disetujui',
                'scope_of_work' => 'Scope baru',
                'qty' => 2,
                'uom' => 'LOT',
                'price' => 10000000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evaluation']);

        $this->actingAs($userA)
            ->deleteJson(route('user.rencana-kerja.requests.destroy', ['module' => 'pgo', 'id' => $pgoId]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evaluation']);

        $this->actingAs($userA)
            ->getJson(route('user.rencana-kerja.data', ['year' => 2026, 'module' => 'pgo']))
            ->assertOk()
            ->assertJsonPath('data.rowsByModule.pgo.0.status_display', 'Disetujui')
            ->assertJsonPath('data.rowsByModule.pgo.0.approved_total_price', 10000000)
            ->assertJsonPath('data.rowsByModule.pgo.0.evaluation_note', 'Disetujui 1 lot dulu.')
            ->assertJsonPath('data.rowsByModule.pgo.0.can_mutate', false);
    }

    public function test_approval_role_has_default_read_only_access_to_all_six_admin_schedule_modules(): void
    {
        $admin = $this->admin();
        $approval = User::factory()->create([
            'usertype' => 'admin',
            'role' => User::ROLE_APPROVAL,
        ]);

        $meeting = ScheduleMeetingMinute::query()->create([
            'category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'meeting_date' => '2026-10-10',
            'time_start' => '09:00',
            'time_label' => '09:00 WITA - Selesai',
            'title' => 'Rapat Persiapan',
            'description' => 'Koordinasi',
            'location' => 'CCR',
            'agenda_json' => ['Agenda 1'],
            'leader' => 'Pimpinan',
            'secretary' => 'Notulis',
            'hse_json' => ['Wajib APD'],
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $tor = ScheduleMeetingTor::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'title' => 'TOR Overhaul',
            'tor_date' => '2026-10-01',
            'background' => 'Latar belakang',
            'objectives' => 'Tujuan',
            'schedule_venue' => 'CCR',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Tanpa konfigurasi manual tambahan, role Approval langsung bisa membuka ke-6 halaman Rencana Kerja (read-only).
        foreach (['barang', 'jasa', 'capex', 'fabrikasi', 'pgo', 'notulensi-rapat'] as $workType) {
            $this->actingAs($approval)
                ->get(route('admin.schedule', ['work_type' => $workType]))
                ->assertOk()
                ->assertDontSee('data-ssp-root', false);
        }

        // Seluruh endpoint data mengembalikan canManage = false.
        foreach ([
            'admin.schedule.barang.data',
            'admin.schedule.jasa.data',
            'admin.schedule.capex.data',
            'admin.schedule.fabrikasi.data',
            'admin.schedule.pgo.data',
            'admin.schedule.notulensi-rapat.data',
        ] as $dataRoute) {
            $this->actingAs($approval)
                ->getJson(route($dataRoute, ['year' => 2026]))
                ->assertOk()
                ->assertJsonPath('data.canManage', false);
        }

        // Export Excel & PDF diizinkan untuk Approval.
        $this->actingAs($approval)
            ->get(route('admin.schedule.barang.export.excel', ['tab' => 'rekap', 'year' => 2026]))
            ->assertOk();
        $this->actingAs($approval)
            ->get(route('admin.schedule.pgo.export.pdf', ['tab' => 'rekap', 'year' => 2026]))
            ->assertOk();
        $this->actingAs($approval)
            ->get(route('admin.schedule.notulensi-rapat.meetings.pdf', $meeting))
            ->assertOk();
        $this->actingAs($approval)
            ->get(route('admin.schedule.notulensi-rapat.tors.pdf', $tor))
            ->assertOk();

        // Seluruh aksi write tetap ditolak 403.
        foreach ([
            route('admin.schedule.barang.requests.store'),
            route('admin.schedule.jasa.requests.store'),
            route('admin.schedule.capex.requests.store'),
            route('admin.schedule.fabrikasi.requests.store'),
            route('admin.schedule.pgo.requests.store'),
            route('admin.schedule.notulensi-rapat.meetings.store'),
            route('admin.schedule.notulensi-rapat.tors.store'),
        ] as $writeUrl) {
            $this->actingAs($approval)
                ->postJson($writeUrl, ['year' => 2026, 'plant' => 'Tonasa 5', 'unit' => 'EP/DC'])
                ->assertForbidden();
        }
    }

    public function test_pgo_user_workspace_has_zero_dummy_data_and_displays_real_pgo_and_delegated_jasa_items(): void
    {
        Storage::fake('local');

        $pgoUser = User::factory()->create([
            'name' => 'Operator PGO Lapangan',
            'usertype' => 'user',
            'role' => 'pgo',
        ]);

        // 1. Saat database kosong, seluruh halaman PGO merender state kosong bersih tanpa satu pun data dummy lama.
        $pgoRoutes = [
            'user.pgo.dashboard',
            'user.pgo.tasks.index',
            'user.pgo.monitoring.index',
            'user.pgo.documents.index',
            'user.pgo.history.index',
            'user.pgo.profile',
        ];

        foreach ($pgoRoutes as $routeName) {
            $this->actingAs($pgoUser)
                ->get(route($routeName))
                ->assertOk()
                ->assertDontSee('PGO Andi')
                ->assertDontSee('Cement Plant 1')
                ->assertDontSee('Filter dummy')
                ->assertDontSee('pekerjaan dummy')
                ->assertDontSee('dummy-inspection-report.pdf');
        }

        // 2. Simpan data riil SchedulePgoRequest (+ lampiran) & pelimpahan ScheduleJasaRequest (status = PGO).
        $photoPath = 'schedule/pgo/location-photos/2026/lokasi-kiln-5.png';
        Storage::disk('local')->put($photoPath, base64_decode(self::TINY_PNG_BASE64, true) ?: '');

        $pgoRecord = SchedulePgoRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'unit' => 'SEKSI OPERASI KILN 5',
            'executor' => 'PGO',
            'short_text' => 'Rekondisi Ducting Cooler T5',
            'scope_of_work' => 'Pengelasan ulang pelat aus ducting cooler',
            'days' => 5,
            'qty' => 1,
            'uom' => 'LOT',
            'price' => 12000000,
            'total_price' => 12000000,
            'qty_approved' => 1,
            'price_approved' => 12000000,
            'approved_total_price' => 12000000,
            'status' => 'Lanjut',
            'stage' => 'Tahap 1',
            'location_photo_path' => $photoPath,
            'location_photo_original_name' => 'lokasi-kiln-5.png',
            'is_draft' => false,
        ]);

        ScheduleJasaRequest::query()->create([
            'year' => 2026,
            'plant' => 'Tonasa 4',
            'unit' => 'SEKSI PEMELIHARAAN KILN 4',
            'description' => 'Perbaikan Isolasi Preheater T4',
            'duration' => 3,
            'uom_duration' => 'HARI',
            'qty' => 1,
            'uom_qty' => 'LOT',
            'price' => 8000000,
            'total_price' => 8000000,
            'status' => 'PGO',
            'is_draft' => false,
        ]);

        $this->actingAs($pgoUser)
            ->get(route('user.pgo.dashboard'))
            ->assertOk()
            ->assertSee('Rekondisi Ducting Cooler T5')
            ->assertSee('Perbaikan Isolasi Preheater T4');

        $this->actingAs($pgoUser)
            ->get(route('user.pgo.tasks.index', ['plant' => 'Tonasa 5']))
            ->assertOk()
            ->assertSee('Rekondisi Ducting Cooler T5')
            ->assertDontSee('Perbaikan Isolasi Preheater T4');

        $this->actingAs($pgoUser)
            ->get(route('user.pgo.documents.index'))
            ->assertOk()
            ->assertSee('lokasi-kiln-5.png');

        $this->actingAs($pgoUser)
            ->get(route('user.pgo.attachments.show', ['pgoRequest' => $pgoRecord->id, 'type' => 'location_photo']))
            ->assertOk();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'usertype' => 'admin',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function portalUser(string $name = 'User Unit Kerja'): User
    {
        return User::factory()->create([
            'name' => $name,
            'usertype' => 'user',
            'role' => 'qc',
            'can_submit_schedule' => true,
        ]);
    }

    private function openAllPeriods(int $year): void
    {
        foreach (ScheduleSubmissionPeriod::MODULES as $module) {
            ScheduleSubmissionPeriod::query()->updateOrCreate(
                ['year' => $year, 'module' => $module],
                ['is_open' => true]
            );
        }
    }

    private function validPngUpload(string $filename): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $filename,
            base64_decode(self::TINY_PNG_BASE64, true) ?: ''
        );
    }
}
