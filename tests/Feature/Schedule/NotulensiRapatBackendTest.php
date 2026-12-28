<?php

namespace Tests\Feature\Schedule;

use App\Models\ScheduleMeetingMinute;
use App\Models\ScheduleMeetingMinuteItem;
use App\Models\ScheduleMeetingTor;
use App\Models\ScheduleMeetingTorComment;
use App\Models\User;
use App\Support\AdminMenuPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotulensiRapatBackendTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_routes_enforce_authentication_usertype_and_read_only_approval_guard(): void
    {
        // Guest tidak terautentikasi ditolak 401.
        $this->getJson(route('admin.schedule.notulensi-rapat.data'))->assertUnauthorized();

        // User non-admin dialihkan ke dashboard user.
        $regularUser = User::factory()->create(['usertype' => 'user', 'role' => 'qc']);
        $this->actingAs($regularUser)
            ->getJson(route('admin.schedule.notulensi-rapat.data'))
            ->assertRedirect(route($regularUser->dashboardRouteName()));

        $admin = $this->admin();
        $meeting = $this->seedMeeting($admin);
        $tor = $this->seedTor($admin);
        $comment = ScheduleMeetingTorComment::query()->create([
            'tor_id' => $tor->id,
            'comment_date' => '2026-10-12',
            'author_name' => 'Reviewer Awal',
            'status' => ScheduleMeetingTorComment::STATUS_OPEN,
            'content' => 'Catatan awal TOR',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Role approval tanpa izin planning.schedule diblokir 403.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => User::ROLE_APPROVAL]);
        $this->actingAs($approval)
            ->postJson(route('admin.schedule.notulensi-rapat.meetings.store'), $this->meetingPayload())
            ->assertForbidden();

        // Role approval dengan izin planning.schedule boleh membaca & unduh PDF, tetapi semua write ditolak 403.
        AdminMenuPermissions::setPermissions([
            AdminMenuPermissions::ROLE_ADMIN => AdminMenuPermissions::defaultPermissions()[AdminMenuPermissions::ROLE_ADMIN],
            AdminMenuPermissions::ROLE_APPROVAL => ['planning.schedule'],
        ]);

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.notulensi-rapat.data'))
            ->assertOk()
            ->assertJsonPath('data.canManage', false);

        $this->actingAs($approval)
            ->get(route('admin.schedule.notulensi-rapat.meetings.pdf', $meeting))
            ->assertOk();

        $this->actingAs($approval)
            ->get(route('admin.schedule.notulensi-rapat.tors.pdf', $tor))
            ->assertOk();

        $this->actingAs($approval)
            ->getJson(route('admin.schedule.notulensi-rapat.tors.comments.index', $tor))
            ->assertOk();

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.notulensi-rapat.meetings.store'), $this->meetingPayload())
            ->assertForbidden();

        $this->actingAs($approval)
            ->putJson(route('admin.schedule.notulensi-rapat.meetings.update', $meeting), $this->meetingPayload())
            ->assertForbidden();

        $this->actingAs($approval)
            ->deleteJson(route('admin.schedule.notulensi-rapat.meetings.destroy', $meeting))
            ->assertForbidden();

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.store'), $this->torPayload())
            ->assertForbidden();

        $this->actingAs($approval)
            ->putJson(route('admin.schedule.notulensi-rapat.tors.update', $tor), $this->torPayload())
            ->assertForbidden();

        $this->actingAs($approval)
            ->deleteJson(route('admin.schedule.notulensi-rapat.tors.destroy', $tor))
            ->assertForbidden();

        $this->actingAs($approval)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.comments.store', $tor), [
                'comment_date' => '2026-10-13',
                'author_name' => 'Approval',
                'status' => ScheduleMeetingTorComment::STATUS_OPEN,
                'content' => 'Tidak diizinkan menulis',
            ])
            ->assertForbidden();

        $this->actingAs($approval)
            ->putJson(route('admin.schedule.notulensi-rapat.tor-comments.update', $comment), [
                'comment_date' => '2026-10-13',
                'author_name' => 'Approval',
                'status' => ScheduleMeetingTorComment::STATUS_DONE,
                'content' => 'Ubah',
            ])
            ->assertForbidden();

        $this->actingAs($approval)
            ->deleteJson(route('admin.schedule.notulensi-rapat.tor-comments.destroy', $comment))
            ->assertForbidden();
    }

    public function test_bootstrap_data_starts_clean_filters_by_year_and_plant_and_computes_kpis(): void
    {
        $admin = $this->admin();

        $currentYear = (int) now()->year;
        $bootstrap = $this->actingAs($admin)
            ->getJson(route('admin.schedule.notulensi-rapat.data', ['year' => $currentYear]))
            ->assertOk()
            ->assertJsonPath('data.canManage', true)
            ->assertJsonPath('data.meetings', [])
            ->assertJsonPath('data.tors', [])
            ->assertJsonPath('data.kpis.persiapan.total', 0)
            ->assertJsonPath('data.kpis.overhaul.total', 0)
            ->assertJsonPath('data.kpis.tor.total', 0);

        $years = $bootstrap->json('data.years');
        $this->assertSame($currentYear, $years[0]);
        $this->assertContains($currentYear - 1, $years);
        $this->assertContains($currentYear + 1, $years);
        $this->assertContains('Tonasa 2/3', $bootstrap->json('data.plants'));
        $this->assertContains('Packing Plant', $bootstrap->json('data.plants'));

        $this->seedMeeting($admin, ['category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN, 'year' => 2026, 'plant' => 'Tonasa 5', 'is_draft' => false]);
        $this->seedMeeting($admin, ['category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN, 'year' => 2026, 'plant' => 'Tonasa 5', 'is_draft' => true]);
        $this->seedMeeting($admin, ['category' => ScheduleMeetingMinute::CATEGORY_OVERHAUL, 'year' => 2026, 'plant' => 'Tonasa 5', 'is_draft' => false]);
        $this->seedMeeting($admin, ['category' => ScheduleMeetingMinute::CATEGORY_OVERHAUL, 'year' => 2026, 'plant' => 'Tonasa 4', 'is_draft' => false]);
        $this->seedMeeting($admin, ['category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN, 'year' => 2025, 'plant' => 'Tonasa 5', 'is_draft' => false]);

        $torT5 = $this->seedTor($admin, ['year' => 2026, 'plant' => 'Tonasa 5']);
        ScheduleMeetingTorComment::query()->create([
            'tor_id' => $torT5->id,
            'comment_date' => '2026-10-15',
            'author_name' => 'Tim OVH',
            'status' => ScheduleMeetingTorComment::STATUS_OPEN,
            'content' => 'Perlu tambahkan peserta dari unit MPE.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $filtered = $this->actingAs($admin)
            ->getJson(route('admin.schedule.notulensi-rapat.data', ['year' => 2026, 'plant' => 'Tonasa 5']))
            ->assertOk();

        $filtered->assertJsonCount(3, 'data.meetings')
            ->assertJsonCount(1, 'data.tors')
            ->assertJsonPath('data.kpis.persiapan.total', 2)
            ->assertJsonPath('data.kpis.persiapan.finalCount', 1)
            ->assertJsonPath('data.kpis.persiapan.draftCount', 1)
            ->assertJsonPath('data.kpis.overhaul.total', 1)
            ->assertJsonPath('data.kpis.tor.total', 1)
            ->assertJsonPath('data.kpis.tor.commentsCount', 1);
    }

    public function test_meeting_crud_draft_vs_final_categories_and_nested_items_cascade(): void
    {
        $admin = $this->admin();

        // 1. Draft longgar (cukup category, year, plant).
        $draftResp = $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.meetings.store'), [
                'is_draft' => true,
                'category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'title' => 'Draf Rapat Persiapan Kiln 5',
            ])
            ->assertCreated()
            ->assertJsonPath('record.is_draft', true)
            ->assertJsonPath('record.category', ScheduleMeetingMinute::CATEGORY_PERSIAPAN);

        $draftId = (int) $draftResp->json('record.id');

        // 2. Final ketat — gagal 422 bila field wajib kosong.
        $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.meetings.store'), [
                'is_draft' => false,
                'category' => ScheduleMeetingMinute::CATEGORY_OVERHAUL,
                'year' => 2026,
                'plant' => 'Tonasa 5',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['meeting_date', 'time_label', 'title', 'description', 'location', 'agenda', 'leader', 'secretary']);

        // 3. Final lengkap untuk kategori overhaul + 3 nested items.
        $finalResp = $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.meetings.store'), $this->meetingPayload([
                'category' => ScheduleMeetingMinute::CATEGORY_OVERHAUL,
                'items' => [
                    ['deskripsi' => 'Pekerjaan Kiln', 'masalah' => 'Crane belum siap', 'tindak_lanjut' => 'Percepat mobilisasi', 'note' => 'Target H-2', 'pic' => 'PGO'],
                    ['deskripsi' => 'Bearing ID Fan', 'masalah' => 'Stock kosong', 'tindak_lanjut' => 'Order urgent', 'note' => 'Konfirmasi SPO', 'pic' => 'SPO'],
                    ['deskripsi' => 'Refractory', 'masalah' => 'Area basah', 'tindak_lanjut' => 'Pasang terpal', 'note' => 'Cek K3', 'pic' => 'Tim OVH'],
                ],
            ]))
            ->assertCreated()
            ->assertJsonPath('record.is_draft', false)
            ->assertJsonPath('record.category', ScheduleMeetingMinute::CATEGORY_OVERHAUL)
            ->assertJsonCount(3, 'record.items');

        $finalId = (int) $finalResp->json('record.id');
        $this->assertSame(3, ScheduleMeetingMinuteItem::query()->where('meeting_minute_id', $finalId)->count());

        // 4. Update mengganti nested items dengan bersih.
        $this->actingAs($admin)
            ->putJson(route('admin.schedule.notulensi-rapat.meetings.update', $finalId), $this->meetingPayload([
                'category' => ScheduleMeetingMinute::CATEGORY_OVERHAUL,
                'title' => 'RAPAT KOORDINASI OVERHAUL TONASA 5 (REVISI)',
                'items' => [
                    ['deskripsi' => 'Finalisasi Jadwal', 'masalah' => 'Sinkronisasi shift', 'tindak_lanjut' => 'Terbitkan shift baru', 'note' => 'Disepakati', 'pic' => 'OVH'],
                ],
            ]))
            ->assertOk()
            ->assertJsonPath('record.title', 'RAPAT KOORDINASI OVERHAUL TONASA 5 (REVISI)')
            ->assertJsonCount(1, 'record.items');

        $this->assertSame(1, ScheduleMeetingMinuteItem::query()->where('meeting_minute_id', $finalId)->count());

        // 5. Hapus meeting + cascade items.
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.notulensi-rapat.meetings.destroy', $finalId))
            ->assertOk();

        $this->assertDatabaseMissing('schedule_meeting_minutes', ['id' => $finalId]);
        $this->assertSame(0, ScheduleMeetingMinuteItem::query()->where('meeting_minute_id', $finalId)->count());
        $this->assertDatabaseHas('schedule_meeting_minutes', ['id' => $draftId]);
    }

    public function test_meeting_photo_attachments_upload_validation_stream_and_cleanup(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        // 1. Tolak berkas palsu (teks berekstensi .jpg) & ukuran > 5 MB.
        $fakeImage = UploadedFile::fake()->createWithContent('fake.jpg', 'bukan-gambar-asli');
        $oversized = UploadedFile::fake()->create('terlalu-besar.png', 5200, 'image/png');

        $this->actingAs($admin)
            ->post(route('admin.schedule.notulensi-rapat.meetings.store'), array_merge($this->meetingPayload(), [
                'foto1' => $fakeImage,
                'foto2' => $oversized,
            ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto1', 'foto2']);

        // 2. Unggah 3 foto PNG asli ke disk privat local.
        $foto1 = $this->validPngUpload('doc-1.png');
        $foto2 = $this->validPngUpload('doc-2.png');
        $daftarHadir = $this->validPngUpload('absensi.png');

        $createResp = $this->actingAs($admin)
            ->post(route('admin.schedule.notulensi-rapat.meetings.store'), array_merge($this->meetingPayload(), [
                'foto1' => $foto1,
                'foto2' => $foto2,
                'daftar_hadir' => $daftarHadir,
            ]), ['Accept' => 'application/json'])
            ->assertCreated();

        $meeting = ScheduleMeetingMinute::query()->findOrFail((int) $createResp->json('record.id'));
        $this->assertNotNull($meeting->foto1_path);
        $this->assertNotNull($meeting->foto2_path);
        $this->assertNotNull($meeting->daftar_hadir_path);
        Storage::disk('local')->assertExists($meeting->foto1_path);
        Storage::disk('local')->assertExists($meeting->foto2_path);
        Storage::disk('local')->assertExists($meeting->daftar_hadir_path);

        // 3. Stream lampiran terautentikasi.
        $stream = $this->actingAs($admin)
            ->get(route('admin.schedule.notulensi-rapat.meetings.attachment', ['meeting' => $meeting->id, 'slot' => 'foto1']));
        $stream->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 4. Hapus foto2 saat update (remove_foto2=1) -> file lama terhapus dari disk.
        $oldFoto2Path = $meeting->foto2_path;
        $this->actingAs($admin)
            ->post(route('admin.schedule.notulensi-rapat.meetings.update', $meeting->id), array_merge($this->meetingPayload(), [
                '_method' => 'PUT',
                'remove_foto2' => '1',
            ]), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('record.attachments.foto2.url', null);

        Storage::disk('local')->assertMissing($oldFoto2Path);
        Storage::disk('local')->assertExists($meeting->foto1_path);

        // 5. Hapus meeting -> seluruh sisa foto terhapus dari disk.
        $foto1Path = $meeting->foto1_path;
        $daftarHadirPath = $meeting->daftar_hadir_path;

        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.notulensi-rapat.meetings.destroy', $meeting->id))
            ->assertOk();

        Storage::disk('local')->assertMissing($foto1Path);
        Storage::disk('local')->assertMissing($daftarHadirPath);
    }

    public function test_mom_and_tor_server_side_pdf_export_inline_and_attachment(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $createResp = $this->actingAs($admin)
            ->post(route('admin.schedule.notulensi-rapat.meetings.store'), array_merge($this->meetingPayload(), [
                'foto1' => $this->validPngUpload('lampiran-1.png'),
            ]), ['Accept' => 'application/json'])
            ->assertCreated();

        $meetingId = (int) $createResp->json('record.id');
        $tor = $this->seedTor($admin);

        // MOM PDF attachment (default)
        $momAttachment = $this->actingAs($admin)
            ->get(route('admin.schedule.notulensi-rapat.meetings.pdf', $meetingId));
        $momAttachment->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment;', (string) $momAttachment->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $momAttachment->getContent());

        // MOM PDF inline (?disposition=inline)
        $momInline = $this->actingAs($admin)
            ->get(route('admin.schedule.notulensi-rapat.meetings.pdf', ['meeting' => $meetingId, 'disposition' => 'inline']));
        $momInline->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline;', (string) $momInline->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $momInline->getContent());

        // TOR PDF attachment & inline
        $torAttachment = $this->actingAs($admin)
            ->get(route('admin.schedule.notulensi-rapat.tors.pdf', $tor->id));
        $torAttachment->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment;', (string) $torAttachment->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $torAttachment->getContent());

        $torInline = $this->actingAs($admin)
            ->get(route('admin.schedule.notulensi-rapat.tors.pdf', ['tor' => $tor->id, 'disposition' => 'inline']));
        $torInline->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline;', (string) $torInline->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $torInline->getContent());
    }

    public function test_tor_crud_draft_vs_final_and_review_comments_lifecycle(): void
    {
        $admin = $this->admin();

        // 1. Draft TOR longgar berhasil.
        $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.store'), [
                'is_draft' => true,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'title' => 'Draf TOR Kick-Off Overhaul',
                'tor_date' => '2026-10-05',
            ])
            ->assertCreated()
            ->assertJsonPath('record.is_draft', true);

        // 2. Final TOR gagal 422 bila background/objectives/schedule_venue kosong.
        $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.store'), [
                'is_draft' => false,
                'year' => 2026,
                'plant' => 'Tonasa 5',
                'title' => 'TOR Tanpa Isi',
                'tor_date' => '2026-10-06',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['background', 'objectives', 'schedule_venue']);

        // 3. Final TOR lengkap dengan rundown_json & 2 penandatangan.
        $torResp = $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.store'), $this->torPayload())
            ->assertCreated()
            ->assertJsonPath('record.is_draft', false)
            ->assertJsonPath('record.prepared_by_name', 'Sonal Pilo, S.ST')
            ->assertJsonPath('record.approved_by_name', 'Kepala Departemen Pemeliharaan')
            ->assertJsonCount(2, 'record.rundown');

        $torId = (int) $torResp->json('record.id');

        // 4. Update TOR.
        $this->actingAs($admin)
            ->putJson(route('admin.schedule.notulensi-rapat.tors.update', $torId), $this->torPayload([
                'doc_number' => 'TOR/OVH/T5/2026/001-REV1',
            ]))
            ->assertOk()
            ->assertJsonPath('record.doc_number', 'TOR/OVH/T5/2026/001-REV1');

        // 5. Komentar review > 1000 karakter ditolak 422.
        $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.comments.store', $torId), [
                'comment_date' => '2026-10-10',
                'author_name' => 'Reviewer',
                'status' => ScheduleMeetingTorComment::STATUS_OPEN,
                'content' => str_repeat('a', 1001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content']);

        // 6. Tambah 2 komentar review -> comments_count akurat = 2.
        $c1 = $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.comments.store', $torId), [
                'comment_date' => '2026-10-10',
                'author_name' => 'Tim Perencanaan',
                'status' => ScheduleMeetingTorComment::STATUS_OPEN,
                'content' => 'Mohon tambahkan agenda kesiapan crane.',
            ])
            ->assertCreated()
            ->assertJsonPath('comments_count', 1);

        $commentId = (int) $c1->json('record.id');

        $this->actingAs($admin)
            ->postJson(route('admin.schedule.notulensi-rapat.tors.comments.store', $torId), [
                'comment_date' => '2026-10-11',
                'author_name' => 'Tim K3',
                'status' => ScheduleMeetingTorComment::STATUS_FOLLOWED_UP,
                'content' => 'Pastikan sesi safety briefing masuk susunan acara.',
            ])
            ->assertCreated()
            ->assertJsonPath('comments_count', 2);

        // 7. Update komentar menjadi Selesai.
        $this->actingAs($admin)
            ->putJson(route('admin.schedule.notulensi-rapat.tor-comments.update', $commentId), [
                'comment_date' => '2026-10-12',
                'author_name' => 'Tim Perencanaan',
                'status' => ScheduleMeetingTorComment::STATUS_DONE,
                'content' => 'Agenda kesiapan crane sudah ditambahkan.',
            ])
            ->assertOk()
            ->assertJsonPath('record.status', ScheduleMeetingTorComment::STATUS_DONE)
            ->assertJsonPath('comments_count', 2);

        // 8. Hapus 1 komentar -> comments_count menjadi 1.
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.notulensi-rapat.tor-comments.destroy', $commentId))
            ->assertOk()
            ->assertJsonPath('comments_count', 1);

        // 9. Hapus TOR -> cascade sisa komentar.
        $this->actingAs($admin)
            ->deleteJson(route('admin.schedule.notulensi-rapat.tors.destroy', $torId))
            ->assertOk();

        $this->assertDatabaseMissing('schedule_meeting_tors', ['id' => $torId]);
        $this->assertSame(0, ScheduleMeetingTorComment::query()->where('tor_id', $torId)->count());
    }

    private function admin(): User
    {
        return User::factory()->create([
            'usertype' => 'admin',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function validPngUpload(string $filename): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $filename,
            base64_decode(self::TINY_PNG_BASE64, true) ?: ''
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function meetingPayload(array $overrides = []): array
    {
        return array_merge([
            'is_draft' => false,
            'category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'meeting_date' => '2026-10-09',
            'time_label' => '16:00 WITA - Selesai',
            'title' => 'RAPAT KOORDINASI OVERHAUL TONASA 5',
            'description' => 'Rapat Koordinasi Persiapan Overhaul',
            'location' => 'Ruang Rapat CCR Lantai 2',
            'agenda' => ['Progres Overhaul Tonasa 5', 'Hal-hal urgent lainnya'],
            'leader' => 'Sonal Pilo, S.ST',
            'secretary' => 'Suaib',
            'footer_note' => 'Seluruh unit wajib memperbarui progres harian.',
            'sign_city' => 'Pangkep',
            'sign_date' => '2026-10-19',
            'items' => [
                [
                    'deskripsi' => 'Kendala Pekerjaan',
                    'masalah' => 'Crane 80 Ton belum ready',
                    'tindak_lanjut' => 'Percepatan kedatangan crane',
                    'note' => 'Target H-3',
                    'pic' => 'PGO',
                ],
            ],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function torPayload(array $overrides = []): array
    {
        return array_merge([
            'is_draft' => false,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'doc_number' => 'TOR/OVH/T5/2026/001',
            'title' => 'Rapat Persiapan Overhaul Kiln Tonasa 5',
            'tor_date' => '2026-10-01',
            'background' => 'Diperlukan penyelarasan rencana kerja seluruh unit sebelum pelaksanaan overhaul.',
            'objectives' => 'Menetapkan jadwal, sumber daya, dan mitigasi risiko overhaul.',
            'schedule_venue' => 'Kamis, 08 Oktober 2026 · 09:00 WITA · Ruang Rapat CCR Lantai 2',
            'participants' => 'Tim OVH, PGO, TS, MPE, SPO, Unit Kerja Pemeliharaan',
            'discussion_agenda' => 'Evaluasi readiness material, jasa, fabrikasi, dan kesiapan K3.',
            'rundown' => [
                ['waktu' => '09:00 - 09:15', 'kegiatan' => 'Pembukaan & Safety Briefing', 'pic' => 'Tim K3'],
                ['waktu' => '09:15 - 10:30', 'kegiatan' => 'Paparan Readiness Overhaul', 'pic' => 'Tim OVH'],
            ],
            'expected_output' => 'Daftar tindakan prioritas dan jadwal eksekusi tervalidasi.',
            'supporting_docs' => 'Master Schedule Overhaul 2026, Rekap Pengadaan Barang & Jasa',
            'closing' => 'Demikian Term of Reference ini disusun sebagai acuan pelaksanaan rapat.',
            'sign_city' => 'Pangkep',
            'sign_date' => '2026-10-01',
            'prepared_by_name' => 'Sonal Pilo, S.ST',
            'prepared_by_title' => 'Koordinator Perencanaan Overhaul',
            'approved_by_name' => 'Kepala Departemen Pemeliharaan',
            'approved_by_title' => 'Manager Pemeliharaan Tonasa 5',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function seedMeeting(User $actor, array $overrides = []): ScheduleMeetingMinute
    {
        $meeting = ScheduleMeetingMinute::query()->create(array_merge([
            'category' => ScheduleMeetingMinute::CATEGORY_PERSIAPAN,
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'meeting_date' => '2026-10-09',
            'time_start' => '16:00',
            'time_label' => '16:00 WITA - Selesai',
            'title' => 'RAPAT KOORDINASI OVERHAUL TONASA 5',
            'description' => 'Rapat Koordinasi Overhaul',
            'location' => 'Ruang Rapat CCR Lantai 2',
            'agenda_json' => ['Progres Overhaul', 'Hal urgent'],
            'leader' => 'Sonal Pilo, S.ST',
            'secretary' => 'Suaib',
            'hse_json' => ['Wajib APD lengkap'],
            'footer_note' => 'Catatan rapat',
            'sign_city' => 'Pangkep',
            'sign_date' => '2026-10-19',
            'is_draft' => false,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ], $overrides));

        $meeting->items()->create([
            'deskripsi' => 'Kendala Pekerjaan',
            'masalah' => 'Material belum datang',
            'tindak_lanjut' => 'Follow up vendor',
            'note' => 'Segera',
            'pic' => 'SPO',
            'sort_order' => 1,
        ]);

        return $meeting;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function seedTor(User $actor, array $overrides = []): ScheduleMeetingTor
    {
        return ScheduleMeetingTor::query()->create(array_merge([
            'year' => 2026,
            'plant' => 'Tonasa 5',
            'doc_number' => 'TOR/OVH/T5/2026/001',
            'title' => 'TOR Rapat Persiapan Overhaul',
            'tor_date' => '2026-10-01',
            'background' => 'Latar belakang persiapan overhaul.',
            'objectives' => 'Tujuan koordinasi lintas unit.',
            'schedule_venue' => 'Ruang Rapat CCR Lantai 2',
            'participants' => 'Tim OVH, PGO, SPO',
            'discussion_agenda' => 'Readiness material dan jasa',
            'rundown_json' => [
                ['waktu' => '09:00 - 09:30', 'kegiatan' => 'Pembukaan', 'pic' => 'OVH'],
            ],
            'expected_output' => 'Rencana aksi final.',
            'supporting_docs' => 'Jadwal Overhaul',
            'closing' => 'Penutup TOR.',
            'sign_city' => 'Pangkep',
            'sign_date' => '2026-10-01',
            'prepared_by_name' => 'Sonal Pilo, S.ST',
            'prepared_by_title' => 'Koordinator OVH',
            'approved_by_name' => 'Kepala Departemen',
            'approved_by_title' => 'Approver',
            'is_draft' => false,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ], $overrides));
    }
}
