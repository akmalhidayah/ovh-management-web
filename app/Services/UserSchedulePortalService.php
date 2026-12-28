<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleBarangRequest;
use App\Models\ScheduleCapexRequest;
use App\Models\ScheduleFabrikasiRequest;
use App\Models\ScheduleJasaRequest;
use App\Models\SchedulePgoRequest;
use App\Models\ScheduleSubmissionPeriod;
use App\Models\User;
use App\Models\WomsSection;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class UserSchedulePortalService
{
    public function __construct(
        private readonly ScheduleSubmissionPeriodService $periodService,
        private readonly ScheduleBarangService $barangService,
        private readonly ScheduleJasaService $jasaService,
        private readonly ScheduleCapexService $capexService,
        private readonly ScheduleFabrikasiService $fabrikasiService,
        private readonly SchedulePgoService $pgoService,
    ) {}

    /**
     * State lengkap Portal Rencana Kerja User — hanya memuat ajuan milik $user->id.
     *
     * @return array<string, mixed>
     */
    public function state(
        User $user,
        ?int $year = null,
        ?string $plant = null,
        ?string $module = null,
    ): array {
        $years = $this->availableYears($user);
        $selectedYear = $year !== null && $year >= 2020 && $year <= 2100 ? $year : $years[0];
        if (! in_array($selectedYear, $years, true)) {
            array_unshift($years, $selectedYear);
        }

        $selectedPlant = is_string($plant) ? trim($plant) : '';
        $activeModule = in_array($module, ScheduleSubmissionPeriod::MODULES, true)
            ? (string) $module
            : ScheduleSubmissionPeriod::MODULE_BARANG;

        $periodStatus = $this->periodService->statusMatrix($selectedYear);
        $plants = $this->availablePlants();

        $rowsByModule = [];
        $summaryByModule = [];
        $overall = [
            'total' => 0,
            'draft_count' => 0,
            'pending_count' => 0,
            'approved_count' => 0,
            'cancelled_count' => 0,
            'requested_total' => 0.0,
            'approved_total' => 0.0,
        ];

        foreach (ScheduleSubmissionPeriod::MODULES as $modKey) {
            $models = $this->queryOwnedModels($user, $modKey, $selectedYear, $selectedPlant);
            $periodOpen = (bool) ($periodStatus[$modKey]['effective_open'] ?? false);

            $presented = $models->map(
                fn (Model $model) => $this->presentUserRow($modKey, $model, $periodOpen)
            )->values()->all();

            $rowsByModule[$modKey] = $presented;

            $draftCount = 0;
            $pendingCount = 0;
            $approvedCount = 0;
            $cancelledCount = 0;
            $requestedTotal = 0.0;
            $approvedTotal = 0.0;

            foreach ($presented as $row) {
                if ($row['is_draft']) {
                    $draftCount++;
                } elseif ($row['status'] === 'Batal') {
                    $cancelledCount++;
                    $requestedTotal += (float) ($row['total_price'] ?? 0);
                } elseif ($row['status'] === 'Pending') {
                    $pendingCount++;
                    $requestedTotal += (float) ($row['total_price'] ?? 0);
                } else {
                    // Lanjut, atau PGO/TS/BMS pada modul Jasa
                    $approvedCount++;
                    $requestedTotal += (float) ($row['total_price'] ?? 0);
                    $approvedTotal += (float) ($row['evaluated_total_price'] ?? $row['approved_total_price'] ?? 0);
                }
            }

            $summaryByModule[$modKey] = [
                'total' => count($presented),
                'draft_count' => $draftCount,
                'pending_count' => $pendingCount,
                'approved_count' => $approvedCount,
                'cancelled_count' => $cancelledCount,
                'requested_total' => round($requestedTotal, 2),
                'approved_total' => round($approvedTotal, 2),
            ];

            $overall['total'] += count($presented);
            $overall['draft_count'] += $draftCount;
            $overall['pending_count'] += $pendingCount;
            $overall['approved_count'] += $approvedCount;
            $overall['cancelled_count'] += $cancelledCount;
            $overall['requested_total'] = round($overall['requested_total'] + $requestedTotal, 2);
            $overall['approved_total'] = round($overall['approved_total'] + $approvedTotal, 2);
        }

        return [
            'selectedYear' => $selectedYear,
            'selectedPlant' => $selectedPlant,
            'activeModule' => $activeModule,
            'years' => $years,
            'plants' => $plants,
            'units' => $this->availableUnits(),
            'equipmentCatalog' => $this->equipmentCatalog(),
            'modules' => ScheduleSubmissionPeriod::MODULE_LABELS,
            'periodStatus' => $periodStatus,
            'rowsByModule' => $rowsByModule,
            'summaryByModule' => $summaryByModule,
            'overall' => $overall,
            'options' => [
                'brandPolicies' => ScheduleBarangRequest::BRAND_POLICIES,
                'fabrikasiWorkTypes' => ScheduleFabrikasiRequest::WORK_TYPES,
                'fabrikasiExecutors' => ScheduleFabrikasiRequest::EXECUTORS,
                'pgoExecutors' => SchedulePgoRequest::EXECUTORS,
            ],
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * Buat ajuan baru dari portal user setelah melewati Period Guard dan sanitasi anti-tamper.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function createUserRequest(
        User $user,
        string $module,
        array $validated,
        ?UploadedFile $drawing = null,
        ?UploadedFile $locationPhoto = null,
    ): array {
        $this->assertValidModule($module);
        $year = (int) $validated['year'];
        $this->assertPeriodOpen($year, $module);

        $clean = $this->sanitizeUserPayload($user, $module, $validated, false);

        $createdModel = match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => $this->barangService->createRequest($user, $clean, $drawing),
            ScheduleSubmissionPeriod::MODULE_JASA => $this->jasaService->createRequest($user, $clean),
            ScheduleSubmissionPeriod::MODULE_CAPEX => $this->capexService->createRequests($user, $clean, $drawing)->first(),
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => $this->fabrikasiService->createRequest($user, $clean, $drawing),
            ScheduleSubmissionPeriod::MODULE_PGO => $this->pgoService->createRequest($user, $clean, $locationPhoto, $drawing),
        };

        return $this->presentUserRow($module, $createdModel, true);
    }

    /**
     * Perbarui ajuan milik user sendiri (selama periode terbuka & belum dievaluasi Admin).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function updateUserRequest(
        User $user,
        string $module,
        int $id,
        array $validated,
        ?UploadedFile $drawing = null,
        ?UploadedFile $locationPhoto = null,
    ): array {
        $this->assertValidModule($module);
        $record = $this->findOwnedRecord($user, $module, $id);

        $this->assertNotEvaluated($record);
        $this->assertPeriodOpen((int) $record->year, $module);

        $targetYear = (int) $validated['year'];
        if ($targetYear !== (int) $record->year) {
            $this->assertPeriodOpen($targetYear, $module);
        }

        $clean = $this->sanitizeUserPayload($user, $module, $validated, true);

        $updatedModel = match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => $this->barangService->updateRequest($user, $record, $clean, $drawing),
            ScheduleSubmissionPeriod::MODULE_JASA => $this->jasaService->updateRequest($user, $record, $clean),
            ScheduleSubmissionPeriod::MODULE_CAPEX => $this->capexService->updateRequest($user, $record, $clean, $drawing)->first(),
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => $this->fabrikasiService->updateRequest($user, $record, $clean, $drawing),
            ScheduleSubmissionPeriod::MODULE_PGO => $this->pgoService->updateRequest($user, $record, $clean, $locationPhoto, $drawing),
        };

        return $this->presentUserRow($module, $updatedModel, true);
    }

    public function deleteUserRequest(User $user, string $module, int $id): int
    {
        $this->assertValidModule($module);
        $record = $this->findOwnedRecord($user, $module, $id);

        $this->assertNotEvaluated($record);
        $year = (int) $record->year;
        $this->assertPeriodOpen($year, $module);

        match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => $this->barangService->deleteRequest($record),
            ScheduleSubmissionPeriod::MODULE_JASA => $this->jasaService->deleteRequest($record),
            ScheduleSubmissionPeriod::MODULE_CAPEX => $this->capexService->deleteRequest($record),
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => $this->fabrikasiService->deleteRequest($record),
            ScheduleSubmissionPeriod::MODULE_PGO => $this->pgoService->deleteRequest($record),
        };

        return $year;
    }

    /**
     * @return array{disk: string, path: string, filename: string, mime: string}
     */
    public function resolveUserAttachment(User $user, string $module, int $id, string $type): array
    {
        $this->assertValidModule($module);
        $record = $this->findOwnedRecord($user, $module, $id);

        if ($type === 'location_photo') {
            if ($module !== ScheduleSubmissionPeriod::MODULE_PGO) {
                throw new NotFoundHttpException('Lampiran foto lokasi tidak tersedia pada kategori ini.');
            }
            $resolved = $this->pgoService->resolveLocationPhoto($record);

            return ['disk' => SchedulePgoService::STORAGE_DISK] + $resolved;
        }

        if ($type !== 'drawing') {
            throw new NotFoundHttpException('Jenis lampiran tidak dikenali.');
        }

        $resolved = match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => $this->barangService->resolveDrawing($record),
            ScheduleSubmissionPeriod::MODULE_CAPEX => $this->capexService->resolveDrawing($record),
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => $this->fabrikasiService->resolveDrawing($record),
            ScheduleSubmissionPeriod::MODULE_PGO => $this->pgoService->resolveDrawing($record),
            default => throw new NotFoundHttpException('Lampiran drawing tidak tersedia pada kategori ini.'),
        };

        return ['disk' => 'local'] + $resolved;
    }

    /**
     * Anti-Tampering: paksa seluruh atribut evaluasi dan metadata sumber di sisi server.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function sanitizeUserPayload(User $user, string $module, array $validated, bool $isOwnerUpdate): array
    {
        $clean = $validated;

        // Metadata sumber & status wajib dikontrol server (bukan client).
        $clean['source'] = 'user_portal';
        $clean['submitted_by_name'] = $user->name;
        $clean['status'] = 'Pending';

        // Kosongkan seluruh kolom yang merupakan wewenang evaluasi Tim Overhaul.
        $blockedKeys = [
            'qty_approved',
            'price_approved',
            'approved_total_price',
            'duration_approved',
            'uom_duration_approved',
            'uom_qty_approved',
            'evaluated_total_price',
            'pic',
            'process',
            'stage',
            'category',
            'material_category',
            'rif',
            'evaluation_note',
            'evaluated_by',
            'evaluated_at',
            'order_no',
            'order',
            'reservation',
            'evaluation_mode',
        ];

        foreach ($blockedKeys as $blocked) {
            unset($clean[$blocked]);
        }

        $clean['bom_status'] = 'OK';

        if ($module === ScheduleSubmissionPeriod::MODULE_CAPEX && isset($clean['items']) && is_array($clean['items'])) {
            foreach ($clean['items'] as $idx => $item) {
                if (is_array($item)) {
                    unset($clean['items'][$idx]['qty_approved'], $clean['items'][$idx]['price_approved']);
                }
            }
        }

        if ($isOwnerUpdate) {
            $clean['_portal_owner_edit'] = true;
        }

        return $clean;
    }

    private function assertValidModule(string $module): void
    {
        if (! in_array($module, ScheduleSubmissionPeriod::MODULES, true)) {
            throw new NotFoundHttpException('Kategori Rencana Kerja tidak ditemukan.');
        }
    }

    private function assertPeriodOpen(int $year, string $module): void
    {
        $status = $this->periodService->isOpenFor($year, $module);
        if (! ($status['effective_open'] ?? false)) {
            throw ValidationException::withMessages([
                'period' => (string) ($status['message'] ?? 'Periode pengajuan untuk kategori ini sedang ditutup oleh Admin.'),
            ]);
        }
    }

    private function assertNotEvaluated(Model $record): void
    {
        if ($record->evaluated_at !== null || (string) $record->status !== 'Pending') {
            throw ValidationException::withMessages([
                'evaluation' => 'Ajuan ini telah dievaluasi oleh Tim Overhaul dan dikunci agar data evaluasi tetap utuh.',
            ]);
        }
    }

    private function findOwnedRecord(User $user, string $module, int $id): Model
    {
        $modelClass = $this->modelClassFor($module);
        /** @var Model|null $record */
        $record = $modelClass::query()->find($id);

        if (! $record) {
            throw new NotFoundHttpException('Data ajuan tidak ditemukan.');
        }

        if ((int) $record->created_by !== (int) $user->id) {
            throw new AuthorizationException('Anda tidak berhak mengakses atau mengubah ajuan milik pengguna lain.');
        }

        return $record;
    }

    /**
     * @return class-string<Model>
     */
    private function modelClassFor(string $module): string
    {
        return match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => ScheduleBarangRequest::class,
            ScheduleSubmissionPeriod::MODULE_JASA => ScheduleJasaRequest::class,
            ScheduleSubmissionPeriod::MODULE_CAPEX => ScheduleCapexRequest::class,
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => ScheduleFabrikasiRequest::class,
            ScheduleSubmissionPeriod::MODULE_PGO => SchedulePgoRequest::class,
        };
    }

    private function queryOwnedModels(User $user, string $module, int $year, string $plant)
    {
        $tableName = match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => 'schedule_barang_requests',
            ScheduleSubmissionPeriod::MODULE_JASA => 'schedule_jasa_requests',
            ScheduleSubmissionPeriod::MODULE_CAPEX => 'schedule_capex_requests',
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => 'schedule_fabrikasi_requests',
            ScheduleSubmissionPeriod::MODULE_PGO => 'schedule_pgo_requests',
        };

        if (! Schema::hasTable($tableName)) {
            return collect();
        }

        $modelClass = $this->modelClassFor($module);
        $query = $modelClass::query()
            ->where('created_by', $user->id)
            ->where('year', $year)
            ->when($plant !== '', fn ($q) => $q->where('plant', $plant));

        if ($module === ScheduleSubmissionPeriod::MODULE_FABRIKASI) {
            $query->with('materials');
        }

        return $query->orderByDesc('updated_at')->orderByDesc('id')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function presentUserRow(string $module, Model $row, bool $periodOpen): array
    {
        $base = match ($module) {
            ScheduleSubmissionPeriod::MODULE_BARANG => $this->barangService->presentRequest($row, 0),
            ScheduleSubmissionPeriod::MODULE_JASA => $this->jasaService->presentRequest($row, 0),
            ScheduleSubmissionPeriod::MODULE_CAPEX => $this->capexService->presentRequest($row, 0),
            ScheduleSubmissionPeriod::MODULE_FABRIKASI => $this->fabrikasiService->presentRequest($row, 0),
            ScheduleSubmissionPeriod::MODULE_PGO => $this->pgoService->presentRequest($row, 0),
        };

        $hasAttachmentRoute = Route::has('user.rencana-kerja.requests.attachment');

        if (! empty($row->drawing_path)) {
            $base['drawing_url'] = $hasAttachmentRoute
                ? route('user.rencana-kerja.requests.attachment', [
                    'module' => $module,
                    'id' => $row->id,
                    'type' => 'drawing',
                ])
                : null;
        } else {
            $base['drawing_url'] = null;
        }

        if ($module === ScheduleSubmissionPeriod::MODULE_PGO) {
            if (! empty($row->location_photo_path)) {
                $base['location_photo_url'] = $hasAttachmentRoute
                    ? route('user.rencana-kerja.requests.attachment', [
                        'module' => $module,
                        'id' => $row->id,
                        'type' => 'location_photo',
                    ])
                    : null;
            } else {
                $base['location_photo_url'] = null;
            }
        }

        $isLockedByEval = $row->evaluated_at !== null || (string) $row->status !== 'Pending';
        $canMutate = $periodOpen && ! $isLockedByEval;

        $statusDisplay = match (true) {
            (bool) $row->is_draft => 'Draf',
            $row->status === 'Lanjut' => 'Disetujui',
            $row->status === 'Batal' => 'Dibatalkan',
            in_array($row->status, ['PGO', 'TS', 'BMS'], true) => "Dialihkan ({$row->status})",
            default => 'Menunggu Evaluasi',
        };

        $base['module'] = $module;
        $base['is_locked_by_evaluation'] = $isLockedByEval;
        $base['can_mutate'] = $canMutate;
        $base['status_display'] = $statusDisplay;

        return $base;
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(User $user): array
    {
        $currentYear = (int) now()->year;
        $years = [$currentYear, $currentYear + 1, $currentYear - 1];

        foreach (ScheduleSubmissionPeriod::MODULES as $module) {
            $modelClass = $this->modelClassFor($module);
            $table = (new $modelClass)->getTable();
            if (Schema::hasTable($table)) {
                $ownedYears = $modelClass::query()
                    ->where('created_by', $user->id)
                    ->distinct()
                    ->pluck('year')
                    ->map(static fn ($y) => (int) $y)
                    ->all();
                $years = array_merge($years, $ownedYears);
            }
        }

        $years = array_values(array_unique(array_filter($years, static fn (int $y) => $y >= 2020 && $y <= 2100)));
        $others = array_values(array_filter($years, static fn (int $y) => $y !== $currentYear));
        rsort($others);

        return array_values(array_unique([$currentYear, ...$others]));
    }

    /**
     * @return array<int, string>
     */
    private function availablePlants(): array
    {
        $plants = ScheduleBarangService::DEFAULT_PLANTS;

        if (Schema::hasTable('master_data_records')) {
            try {
                $masterPlants = MasterDataRecord::query()
                    ->whereNotNull('plant')
                    ->where('plant', '!=', '')
                    ->distinct()
                    ->orderBy('plant')
                    ->pluck('plant')
                    ->map(static fn ($v) => trim((string) $v))
                    ->filter()
                    ->all();
                $plants = array_merge($plants, $masterPlants);
            } catch (Throwable) {
                // Abaikan bila skema master_data_records berbeda
            }
        }

        $seen = [];
        $unique = [];
        foreach ($plants as $p) {
            $key = mb_strtolower($p, 'UTF-8');
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $p;
            }
        }

        return $unique;
    }

    /**
     * @return array<int, string>
     */
    private function availableUnits(): array
    {
        $candidates = [];

        if (Schema::hasTable('woms_sections')) {
            $candidates = array_merge(
                $candidates,
                WomsSection::query()->present()->orderBy('name')->pluck('name')->all()
            );
        }

        if (Schema::hasTable('organization_sections')) {
            $orgSections = OrganizationSection::query()->active()->get(['section', 'unit_kerja']);
            foreach ($orgSections as $org) {
                if (filled($org->section)) {
                    $candidates[] = (string) $org->section;
                }
                if (filled($org->unit_kerja)) {
                    $candidates[] = (string) $org->unit_kerja;
                }
            }
        }

        $seen = [];
        $units = [];
        foreach ($candidates as $raw) {
            $trimmed = trim((string) $raw);
            if ($trimmed === '') {
                continue;
            }
            $key = mb_strtolower($trimmed, 'UTF-8');
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $units[] = $trimmed;
            }
        }

        sort($units, SORT_NATURAL | SORT_FLAG_CASE);

        return $units;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function equipmentCatalog(): array
    {
        if (! Schema::hasTable('master_data_records')) {
            return [];
        }

        $records = MasterDataRecord::query()
            ->where('status', 'active')
            ->whereNotNull('equipment_no')
            ->where('equipment_no', '!=', '')
            ->orderBy('equipment_no')
            ->limit(600)
            ->get(['equipment_no', 'func_location', 'description', 'plant', 'area']);

        $seen = [];
        $catalog = [];
        foreach ($records as $record) {
            $code = trim((string) $record->equipment_no);
            $key = mb_strtolower($code, 'UTF-8');
            if ($code === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $catalog[] = [
                'equipment_id' => $code,
                'functional_location' => trim((string) ($record->func_location ?? '')),
                'equipment_description' => trim((string) ($record->description ?? '')),
                'plant' => trim((string) ($record->plant ?? '')),
                'area' => trim((string) ($record->area ?? '')),
            ];
        }

        return $catalog;
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        $url = static fn (string $name, array $params = []): string => Route::has($name) ? route($name, $params) : '';
        $storeTemplate = $url('user.rencana-kerja.requests.store', ['module' => '__MODULE__']);

        return [
            'data' => $url('user.rencana-kerja.data'),
            'requestsBase' => str_replace('/__MODULE__', '', $storeTemplate),
        ];
    }
}
