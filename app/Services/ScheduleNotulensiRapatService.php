<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\ScheduleMeetingMinute;
use App\Models\ScheduleMeetingTor;
use App\Models\ScheduleMeetingTorComment;
use App\Models\User;
use App\Support\Schedule\NotulensiRapat\Access;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ScheduleNotulensiRapatService
{
    public const STORAGE_DISK = 'local';

    public const ATTACHMENT_PREFIX = 'schedule/notulensi-rapat/attachments';

    public const DEFAULT_PLANTS = [
        'Tonasa 2',
        'Tonasa 3',
        'Tonasa 4',
        'Tonasa 5',
        'Tonasa 2/3',
        'Power Plant',
        'Packing Plant',
    ];

    public const DEFAULT_HSE = [
        'Unit Kerja dan Vendor wajib menaati semua aturan K3 yang berlaku di PT. Semen Tonasa',
        'Sebelum melakukan pekerjaan Unit Kerja & Pihak Vendor wajib membuat izin kerja dan job safety analisis sebelum melaksanakan pekerjaan',
        'Setiap pekerjaan baik Karyawan, Outsourcing dan tenaga kerja pihak ketiga wajib menggunakan APD standar sesuai dengan aturan yang berlaku di PT Semen Tonasa',
    ];

    private const DAYS_ID = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    private const MONTHS_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * State bootstrap & filter untuk UI Notulensi Rapat (Persiapan, Overhaul, & TOR).
     *
     * @return array<string, mixed>
     */
    public function state(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        $tablesReady = Schema::hasTable('schedule_meeting_minutes')
            && Schema::hasTable('schedule_meeting_minute_items')
            && Schema::hasTable('schedule_meeting_tors')
            && Schema::hasTable('schedule_meeting_tor_comments');

        $years = $this->availableYears($tablesReady);
        $selectedYear = $year !== null && $year >= 2020 && $year <= 2100 ? $year : $years[0];
        if (! in_array($selectedYear, $years, true)) {
            array_unshift($years, $selectedYear);
            rsort($years);
        }

        $selectedPlant = is_string($plant) ? trim($plant) : '';
        $plants = $this->availablePlants($tablesReady);
        if ($selectedPlant !== '' && ! in_array($selectedPlant, $plants, true)) {
            $plants[] = $selectedPlant;
        }

        if (! $tablesReady) {
            return [
                'canManage' => Access::canManage($user),
                'updatedAt' => null,
                'selectedYear' => $selectedYear,
                'selectedPlant' => $selectedPlant,
                'years' => $years,
                'plants' => $plants,
                'categories' => ScheduleMeetingMinute::CATEGORIES,
                'commentStatuses' => ScheduleMeetingTorComment::STATUSES,
                'defaultHse' => self::DEFAULT_HSE,
                'meetings' => [],
                'tors' => [],
                'kpis' => [
                    'persiapan' => $this->emptyMeetingKpi(),
                    'overhaul' => $this->emptyMeetingKpi(),
                    'tor' => $this->emptyTorKpi(),
                ],
                'endpoints' => $this->endpoints(),
            ];
        }

        $meetingModels = ScheduleMeetingMinute::query()
            ->with('items')
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($q) => $q->where('plant', $selectedPlant))
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->get();

        $torModels = ScheduleMeetingTor::query()
            ->withCount('comments')
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($q) => $q->where('plant', $selectedPlant))
            ->orderByDesc('tor_date')
            ->orderByDesc('id')
            ->get();

        $latestUpdated = collect([
            $meetingModels->max('updated_at'),
            $torModels->max('updated_at'),
        ])->filter()->max();

        $persiapanModels = $meetingModels->where('category', ScheduleMeetingMinute::CATEGORY_PERSIAPAN)->values();
        $overhaulModels = $meetingModels->where('category', ScheduleMeetingMinute::CATEGORY_OVERHAUL)->values();

        return [
            'canManage' => Access::canManage($user),
            'updatedAt' => $latestUpdated?->format('d/m/Y, H:i'),
            'selectedYear' => $selectedYear,
            'selectedPlant' => $selectedPlant,
            'years' => $years,
            'plants' => $plants,
            'categories' => ScheduleMeetingMinute::CATEGORIES,
            'commentStatuses' => ScheduleMeetingTorComment::STATUSES,
            'defaultHse' => self::DEFAULT_HSE,
            'meetings' => $meetingModels->map(fn (ScheduleMeetingMinute $m) => $this->presentMeeting($m))->values()->all(),
            'tors' => $torModels->map(fn (ScheduleMeetingTor $t) => $this->presentTor($t))->values()->all(),
            'kpis' => [
                'persiapan' => $this->computeMeetingKpi($persiapanModels),
                'overhaul' => $this->computeMeetingKpi($overhaulModels),
                'tor' => $this->computeTorKpi($torModels),
            ],
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function createMeeting(array $data, array $files, User $actor): ScheduleMeetingMinute
    {
        $newlyStored = [];

        try {
            return DB::transaction(function () use ($data, $files, $actor, &$newlyStored): ScheduleMeetingMinute {
                $attributes = $this->prepareMeetingAttributes($data);
                $attributes['created_by'] = $actor->id;
                $attributes['updated_by'] = $actor->id;

                foreach (ScheduleMeetingMinute::ATTACHMENT_SLOTS as $slot) {
                    $file = $files[$slot] ?? null;
                    if ($file instanceof UploadedFile) {
                        [$path, $originalName] = $this->storeAttachment($file, (int) $attributes['year']);
                        $newlyStored[] = $path;
                        $attributes["{$slot}_path"] = $path;
                        $attributes["{$slot}_original_name"] = $originalName;
                    }
                }

                $meeting = ScheduleMeetingMinute::create($attributes);
                $this->syncMeetingItems($meeting, $data['items'] ?? []);

                return $meeting->load('items');
            });
        } catch (Throwable $exception) {
            foreach ($newlyStored as $path) {
                Storage::disk(self::STORAGE_DISK)->delete($path);
            }
            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function updateMeeting(ScheduleMeetingMinute $meeting, array $data, array $files, User $actor): ScheduleMeetingMinute
    {
        $newlyStored = [];
        $filesToDeleteAfterCommit = [];

        try {
            return DB::transaction(function () use ($meeting, $data, $files, $actor, &$newlyStored, &$filesToDeleteAfterCommit): ScheduleMeetingMinute {
                $attributes = $this->prepareMeetingAttributes($data, $meeting);
                $attributes['updated_by'] = $actor->id;

                foreach (ScheduleMeetingMinute::ATTACHMENT_SLOTS as $slot) {
                    $pathCol = "{$slot}_path";
                    $nameCol = "{$slot}_original_name";
                    $removeFlag = (bool) ($data["remove_{$slot}"] ?? false);
                    $file = $files[$slot] ?? null;
                    $oldPath = (string) ($meeting->{$pathCol} ?? '');

                    if ($file instanceof UploadedFile) {
                        [$path, $originalName] = $this->storeAttachment($file, (int) $attributes['year']);
                        $newlyStored[] = $path;
                        $attributes[$pathCol] = $path;
                        $attributes[$nameCol] = $originalName;
                        if ($oldPath !== '') {
                            $filesToDeleteAfterCommit[] = $oldPath;
                        }
                    } elseif ($removeFlag) {
                        $attributes[$pathCol] = null;
                        $attributes[$nameCol] = null;
                        if ($oldPath !== '') {
                            $filesToDeleteAfterCommit[] = $oldPath;
                        }
                    }
                }

                $meeting->fill($attributes);
                $meeting->save();

                if (array_key_exists('items', $data)) {
                    $this->syncMeetingItems($meeting, $data['items'] ?? []);
                }

                if ($filesToDeleteAfterCommit !== []) {
                    $paths = $filesToDeleteAfterCommit;
                    DB::afterCommit(static function () use ($paths): void {
                        foreach ($paths as $path) {
                            Storage::disk(self::STORAGE_DISK)->delete($path);
                        }
                    });
                }

                return $meeting->fresh(['items']);
            });
        } catch (Throwable $exception) {
            foreach ($newlyStored as $path) {
                Storage::disk(self::STORAGE_DISK)->delete($path);
            }
            throw $exception;
        }
    }

    public function deleteMeeting(ScheduleMeetingMinute $meeting): void
    {
        $paths = [];
        foreach (ScheduleMeetingMinute::ATTACHMENT_SLOTS as $slot) {
            $path = (string) ($meeting->{"{$slot}_path"} ?? '');
            if ($path !== '') {
                $paths[] = $path;
            }
        }

        DB::transaction(function () use ($meeting, $paths): void {
            $meeting->delete();

            if ($paths !== []) {
                DB::afterCommit(static function () use ($paths): void {
                    foreach ($paths as $path) {
                        Storage::disk(self::STORAGE_DISK)->delete($path);
                    }
                });
            }
        });
    }

    /**
     * @return array{path: string, filename: string, mime: string}
     */
    public function resolveAttachment(ScheduleMeetingMinute $meeting, string $slot): array
    {
        if (! in_array($slot, ScheduleMeetingMinute::ATTACHMENT_SLOTS, true)) {
            throw new NotFoundHttpException('Slot lampiran tidak valid.');
        }

        $relativePath = (string) ($meeting->{"{$slot}_path"} ?? '');
        $originalName = $meeting->{"{$slot}_original_name"};
        $expectedPrefix = self::ATTACHMENT_PREFIX.'/';

        if ($relativePath === '' || str_contains($relativePath, '..') || ! str_starts_with($relativePath, $expectedPrefix)) {
            throw new NotFoundHttpException('Lampiran foto tidak ditemukan.');
        }

        $disk = Storage::disk(self::STORAGE_DISK);
        if (! $disk->exists($relativePath)) {
            throw new NotFoundHttpException('Berkas lampiran tidak ditemukan di penyimpanan.');
        }

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        return [
            'path' => $relativePath,
            'filename' => $this->sanitizeDownloadFilename($originalName ?: basename($relativePath)),
            'mime' => $mime,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTor(array $data, User $actor): ScheduleMeetingTor
    {
        return DB::transaction(function () use ($data, $actor): ScheduleMeetingTor {
            $attributes = $this->prepareTorAttributes($data);
            $attributes['created_by'] = $actor->id;
            $attributes['updated_by'] = $actor->id;

            $tor = ScheduleMeetingTor::create($attributes);

            return $tor->loadCount('comments');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTor(ScheduleMeetingTor $tor, array $data, User $actor): ScheduleMeetingTor
    {
        return DB::transaction(function () use ($tor, $data, $actor): ScheduleMeetingTor {
            $attributes = $this->prepareTorAttributes($data);
            $attributes['updated_by'] = $actor->id;

            $tor->fill($attributes);
            $tor->save();

            return $tor->fresh()->loadCount('comments');
        });
    }

    public function deleteTor(ScheduleMeetingTor $tor): void
    {
        DB::transaction(static function () use ($tor): void {
            $tor->delete();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listTorComments(ScheduleMeetingTor $tor): array
    {
        return $tor->comments()
            ->get()
            ->map(fn (ScheduleMeetingTorComment $comment) => $this->presentTorComment($comment))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTorComment(ScheduleMeetingTor $tor, array $data, User $actor): ScheduleMeetingTorComment
    {
        return DB::transaction(static function () use ($tor, $data, $actor): ScheduleMeetingTorComment {
            return ScheduleMeetingTorComment::create([
                'tor_id' => $tor->id,
                'comment_date' => $data['comment_date'],
                'author_name' => $data['author_name'],
                'status' => $data['status'] ?? ScheduleMeetingTorComment::STATUS_OPEN,
                'content' => $data['content'],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTorComment(ScheduleMeetingTorComment $comment, array $data, User $actor): ScheduleMeetingTorComment
    {
        return DB::transaction(static function () use ($comment, $data, $actor): ScheduleMeetingTorComment {
            $comment->fill([
                'comment_date' => $data['comment_date'],
                'author_name' => $data['author_name'],
                'status' => $data['status'] ?? $comment->status,
                'content' => $data['content'],
                'updated_by' => $actor->id,
            ]);
            $comment->save();

            return $comment->fresh();
        });
    }

    public function deleteTorComment(ScheduleMeetingTorComment $comment): void
    {
        DB::transaction(static function () use ($comment): void {
            $comment->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function presentMeeting(ScheduleMeetingMinute $meeting): array
    {
        $meeting->loadMissing('items');
        $dateStr = $meeting->meeting_date?->format('Y-m-d') ?? '';
        $signDateStr = $meeting->sign_date?->format('Y-m-d') ?? $dateStr;
        $version = $meeting->updated_at?->timestamp ?? time();

        $attachmentUrl = static function (string $slot) use ($meeting, $version): ?string {
            $path = (string) ($meeting->{"{$slot}_path"} ?? '');
            if ($path === '' || ! Route::has('admin.schedule.notulensi-rapat.meetings.attachment')) {
                return null;
            }

            return route('admin.schedule.notulensi-rapat.meetings.attachment', [
                'meeting' => $meeting->id,
                'slot' => $slot,
            ]).'?v='.$version;
        };

        $pdfUrl = Route::has('admin.schedule.notulensi-rapat.meetings.pdf')
            ? route('admin.schedule.notulensi-rapat.meetings.pdf', ['meeting' => $meeting->id])
            : '';

        return [
            'id' => $meeting->id,
            'category' => $meeting->category,
            'year' => (int) $meeting->year,
            'plant' => $meeting->plant,
            'meeting_date' => $dateStr,
            'date' => $dateStr,
            'time_start' => $meeting->time_start ?: $this->extractTimeStart($meeting->time_label),
            'time_label' => $meeting->time_label,
            'title' => $meeting->title,
            'description' => $meeting->description,
            'location' => $meeting->location,
            'agenda' => is_array($meeting->agenda_json) ? array_values($meeting->agenda_json) : [],
            'leader' => $meeting->leader,
            'secretary' => $meeting->secretary,
            'hse' => is_array($meeting->hse_json) && $meeting->hse_json !== []
                ? array_values($meeting->hse_json)
                : self::DEFAULT_HSE,
            'footer_note' => $meeting->footer_note ?? '',
            'sign_city' => $meeting->sign_city ?: 'Pangkep',
            'sign_date' => $signDateStr,
            'is_draft' => (bool) $meeting->is_draft,
            'items' => $meeting->items->map(static fn ($item) => [
                'id' => $item->id,
                'deskripsi' => (string) ($item->deskripsi ?? ''),
                'masalah' => (string) ($item->masalah ?? ''),
                'tindak_lanjut' => (string) ($item->tindak_lanjut ?? ''),
                'note' => (string) ($item->note ?? ''),
                'pic' => (string) ($item->pic ?? ''),
            ])->values()->all(),
            'attachments' => [
                'foto1' => [
                    'url' => $attachmentUrl('foto1'),
                    'name' => $meeting->foto1_original_name,
                ],
                'foto2' => [
                    'url' => $attachmentUrl('foto2'),
                    'name' => $meeting->foto2_original_name,
                ],
                'daftar_hadir' => [
                    'url' => $attachmentUrl('daftar_hadir'),
                    'name' => $meeting->daftar_hadir_original_name,
                ],
            ],
            'pdf_url' => $pdfUrl,
            'pdf_inline_url' => $pdfUrl !== '' ? $pdfUrl.'?disposition=inline' : '',
            'updated_at' => $meeting->updated_at?->format('d/m/Y, H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentTor(ScheduleMeetingTor $tor): array
    {
        $torDateStr = $tor->tor_date?->format('Y-m-d') ?? '';
        $signDateStr = $tor->sign_date?->format('Y-m-d') ?? $torDateStr;
        $pdfUrl = Route::has('admin.schedule.notulensi-rapat.tors.pdf')
            ? route('admin.schedule.notulensi-rapat.tors.pdf', ['tor' => $tor->id])
            : '';

        return [
            'id' => $tor->id,
            'year' => (int) $tor->year,
            'plant' => $tor->plant,
            'doc_number' => $tor->doc_number ?? '',
            'title' => $tor->title,
            'tor_date' => $torDateStr,
            'background' => $tor->background ?? '',
            'objectives' => $tor->objectives ?? '',
            'schedule_venue' => $tor->schedule_venue ?? '',
            'participants' => $tor->participants ?? '',
            'discussion_agenda' => $tor->discussion_agenda ?? '',
            'rundown' => is_array($tor->rundown_json) ? array_values($tor->rundown_json) : [],
            'expected_output' => $tor->expected_output ?? '',
            'supporting_docs' => $tor->supporting_docs ?? '',
            'closing' => $tor->closing ?? '',
            'sign_city' => $tor->sign_city ?: 'Pangkep',
            'sign_date' => $signDateStr,
            'prepared_by_name' => $tor->prepared_by_name ?? '',
            'prepared_by_title' => $tor->prepared_by_title ?? '',
            'approved_by_name' => $tor->approved_by_name ?? '',
            'approved_by_title' => $tor->approved_by_title ?? '',
            'is_draft' => (bool) $tor->is_draft,
            'comments_count' => (int) ($tor->comments_count ?? $tor->comments()->count()),
            'pdf_url' => $pdfUrl,
            'pdf_inline_url' => $pdfUrl !== '' ? $pdfUrl.'?disposition=inline' : '',
            'updated_at' => $tor->updated_at?->format('d/m/Y, H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentTorComment(ScheduleMeetingTorComment $comment): array
    {
        return [
            'id' => $comment->id,
            'tor_id' => (int) $comment->tor_id,
            'comment_date' => $comment->comment_date?->format('Y-m-d') ?? '',
            'author_name' => $comment->author_name,
            'status' => $comment->status,
            'content' => $comment->content,
            'updated_at' => $comment->updated_at?->format('d/m/Y, H:i'),
        ];
    }

    public static function formatIndonesianDate(?Carbon $date, bool $withDay = false): string
    {
        if (! $date) {
            return '—';
        }
        $dayName = self::DAYS_ID[(int) $date->dayOfWeek] ?? '';
        $monthName = self::MONTHS_ID[(int) $date->month] ?? '';
        $formatted = sprintf('%02d %s %04d', $date->day, $monthName, $date->year);

        return $withDay ? "{$dayName}, {$formatted}" : $formatted;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareMeetingAttributes(array $data, ?ScheduleMeetingMinute $existing = null): array
    {
        $isDraft = (bool) ($data['is_draft'] ?? false);
        $meetingDate = $data['meeting_date'] ?? ($existing?->meeting_date?->format('Y-m-d') ?: now()->format('Y-m-d'));
        $timeLabel = trim((string) ($data['time_label'] ?? ''));
        if ($timeLabel === '' && $isDraft) {
            $timeLabel = '09:00 WITA - Selesai';
        }
        $timeStart = trim((string) ($data['time_start'] ?? ''));
        if ($timeStart === '') {
            $timeStart = $this->extractTimeStart($timeLabel);
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '' && $isDraft) {
            $title = 'Draft Notulen Rapat '.($data['plant'] ?? '');
        }
        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '' && $isDraft) {
            $description = $title;
        }

        $hse = is_array($data['hse'] ?? null) && $data['hse'] !== []
            ? array_values($data['hse'])
            : ($existing?->hse_json ?: self::DEFAULT_HSE);

        $agenda = is_array($data['agenda'] ?? null) ? array_values($data['agenda']) : [];

        return [
            'category' => (string) ($data['category'] ?? ScheduleMeetingMinute::CATEGORY_PERSIAPAN),
            'year' => (int) $data['year'],
            'plant' => (string) $data['plant'],
            'meeting_date' => $meetingDate,
            'time_start' => $timeStart !== '' ? $timeStart : null,
            'time_label' => $timeLabel,
            'title' => trim($title),
            'description' => trim($description),
            'location' => trim((string) ($data['location'] ?? '')),
            'agenda_json' => $agenda,
            'leader' => trim((string) ($data['leader'] ?? '')),
            'secretary' => trim((string) ($data['secretary'] ?? '')),
            'hse_json' => $hse,
            'footer_note' => $data['footer_note'] ?? null,
            'sign_city' => trim((string) ($data['sign_city'] ?? '')) ?: 'Pangkep',
            'sign_date' => $data['sign_date'] ?: $meetingDate,
            'is_draft' => $isDraft,
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $items
     */
    private function syncMeetingItems(ScheduleMeetingMinute $meeting, array $items): void
    {
        $meeting->items()->delete();

        $rows = [];
        $order = 1;
        foreach ($items as $item) {
            $rows[] = [
                'deskripsi' => $item['deskripsi'] ?? '',
                'masalah' => $item['masalah'] ?? '',
                'tindak_lanjut' => $item['tindak_lanjut'] ?? '',
                'note' => $item['note'] ?? '',
                'pic' => $item['pic'] ?? '',
                'sort_order' => $order++,
            ];
        }

        if ($rows !== []) {
            $meeting->items()->createMany($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareTorAttributes(array $data): array
    {
        $torDate = (string) $data['tor_date'];

        return [
            'year' => (int) $data['year'],
            'plant' => (string) $data['plant'],
            'doc_number' => $data['doc_number'] ?? null,
            'title' => (string) $data['title'],
            'tor_date' => $torDate,
            'background' => $data['background'] ?? null,
            'objectives' => $data['objectives'] ?? null,
            'schedule_venue' => $data['schedule_venue'] ?? null,
            'participants' => $data['participants'] ?? null,
            'discussion_agenda' => $data['discussion_agenda'] ?? null,
            'rundown_json' => is_array($data['rundown'] ?? null) ? array_values($data['rundown']) : [],
            'expected_output' => $data['expected_output'] ?? null,
            'supporting_docs' => $data['supporting_docs'] ?? null,
            'closing' => $data['closing'] ?? null,
            'sign_city' => trim((string) ($data['sign_city'] ?? '')) ?: 'Pangkep',
            'sign_date' => $data['sign_date'] ?: $torDate,
            'prepared_by_name' => $data['prepared_by_name'] ?? null,
            'prepared_by_title' => $data['prepared_by_title'] ?? null,
            'approved_by_name' => $data['approved_by_name'] ?? null,
            'approved_by_title' => $data['approved_by_title'] ?? null,
            'is_draft' => (bool) ($data['is_draft'] ?? false),
        ];
    }

    /**
     * @param  Collection<int, ScheduleMeetingMinute>  $meetings
     * @return array<string, mixed>
     */
    private function computeMeetingKpi(Collection $meetings): array
    {
        $total = $meetings->count();
        $draftCount = $meetings->where('is_draft', true)->count();
        $finalCount = $total - $draftCount;
        /** @var ScheduleMeetingMinute|null $latest */
        $latest = $meetings->first();

        return [
            'total' => $total,
            'finalCount' => $finalCount,
            'draftCount' => $draftCount,
            'pdfCount' => $total,
            'latestDate' => $latest?->meeting_date?->format('d/m/Y') ?? '—',
            'latestMeta' => $latest && $latest->meeting_date
                ? (self::DAYS_ID[(int) $latest->meeting_date->dayOfWeek] ?? '').', '.($latest->time_start ?: $this->extractTimeStart($latest->time_label))
                : 'Belum ada rapat',
        ];
    }

    /**
     * @param  Collection<int, ScheduleMeetingTor>  $tors
     * @return array<string, mixed>
     */
    private function computeTorKpi(Collection $tors): array
    {
        $total = $tors->count();
        $draftCount = $tors->where('is_draft', true)->count();
        $finalCount = $total - $draftCount;
        $commentsCount = (int) $tors->sum(static fn (ScheduleMeetingTor $t) => (int) ($t->comments_count ?? 0));
        /** @var ScheduleMeetingTor|null $latest */
        $latest = $tors->first();

        return [
            'total' => $total,
            'finalCount' => $finalCount,
            'draftCount' => $draftCount,
            'pdfCount' => $total,
            'commentsCount' => $commentsCount,
            'latestDate' => $latest?->tor_date?->format('d/m/Y') ?? '—',
            'latestMeta' => $latest ? ($latest->doc_number ?: $latest->plant) : 'Belum ada dokumen',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyMeetingKpi(): array
    {
        return [
            'total' => 0,
            'finalCount' => 0,
            'draftCount' => 0,
            'pdfCount' => 0,
            'latestDate' => '—',
            'latestMeta' => 'Belum ada rapat',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyTorKpi(): array
    {
        return [
            'total' => 0,
            'finalCount' => 0,
            'draftCount' => 0,
            'pdfCount' => 0,
            'commentsCount' => 0,
            'latestDate' => '—',
            'latestMeta' => 'Belum ada dokumen',
        ];
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(bool $tablesReady): array
    {
        $currentYear = (int) now()->year;
        $years = [$currentYear, $currentYear + 1, $currentYear - 1];

        if ($tablesReady) {
            $meetingYears = ScheduleMeetingMinute::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all();
            $torYears = ScheduleMeetingTor::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all();
            $years = array_merge($years, $meetingYears, $torYears);
        }

        $years = array_values(array_unique(array_filter($years, static fn (int $y) => $y >= 2020 && $y <= 2100)));
        $others = array_values(array_filter($years, static fn (int $y) => $y !== $currentYear));
        rsort($others);

        return array_values(array_unique([$currentYear, ...$others]));
    }

    /**
     * @return array<int, string>
     */
    private function availablePlants(bool $tablesReady): array
    {
        $plants = self::DEFAULT_PLANTS;

        if (Schema::hasTable('master_data_records')) {
            try {
                $masterPlants = MasterDataRecord::query()
                    ->whereNotNull('plant')
                    ->where('plant', '!=', '')
                    ->distinct()
                    ->orderBy('plant')
                    ->pluck('plant')
                    ->map(static fn ($p) => trim((string) $p))
                    ->filter()
                    ->all();
                $plants = array_merge($plants, $masterPlants);
            } catch (Throwable) {
                // Abaikan jika skema master_data_records berbeda
            }
        }

        if ($tablesReady) {
            $meetingPlants = ScheduleMeetingMinute::query()->distinct()->pluck('plant')->map(static fn ($p) => trim((string) $p))->filter()->all();
            $torPlants = ScheduleMeetingTor::query()->distinct()->pluck('plant')->map(static fn ($p) => trim((string) $p))->filter()->all();
            $plants = array_merge($plants, $meetingPlants, $torPlants);
        }

        $seen = [];
        $unique = [];
        foreach ($plants as $plant) {
            $key = mb_strtolower($plant, 'UTF-8');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $plant;
        }

        return $unique;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function storeAttachment(UploadedFile $file, int $year): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        $originalName = $this->sanitizeDownloadFilename($file->getClientOriginalName() ?: "lampiran.{$extension}");
        $directory = sprintf('%s/%d', self::ATTACHMENT_PREFIX, $year);
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $filename, self::STORAGE_DISK);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Gagal menyimpan lampiran foto ke penyimpanan.');
        }

        return [$storedPath, $originalName];
    }

    private function extractTimeStart(?string $timeLabel): string
    {
        if (! is_string($timeLabel) || trim($timeLabel) === '') {
            return '09:00';
        }

        if (preg_match('/(\d{1,2}[:.]\d{2})/', $timeLabel, $matches) === 1) {
            return str_replace('.', ':', $matches[1]);
        }

        return trim($timeLabel);
    }

    private function sanitizeDownloadFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $cleaned = preg_replace('/[^\w.\-\s()]+/u', '_', $base) ?? 'lampiran';
        $cleaned = trim($cleaned);

        return $cleaned !== '' ? Str::limit($cleaned, 180, '') : 'lampiran';
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        $url = static fn (string $name, array $params = []): string => Route::has($name) ? route($name, $params) : '';

        return [
            'data' => $url('admin.schedule.notulensi-rapat.data'),
            'meetingsStore' => $url('admin.schedule.notulensi-rapat.meetings.store'),
            'meetingsBase' => rtrim($url('admin.schedule.notulensi-rapat.meetings.store'), '/'),
            'torsStore' => $url('admin.schedule.notulensi-rapat.tors.store'),
            'torsBase' => rtrim($url('admin.schedule.notulensi-rapat.tors.store'), '/'),
            'torCommentsBase' => rtrim(
                preg_replace('#/\d+$#', '', $url('admin.schedule.notulensi-rapat.tor-comments.update', ['comment' => 0])) ?? '',
                '/'
            ),
        ];
    }
}
