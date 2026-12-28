<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\SchedulePgoBudget;
use App\Models\SchedulePgoNote;
use App\Models\SchedulePgoRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\Schedule\Pgo\Access;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class SchedulePgoService
{
    public const STORAGE_DISK = 'local';

    public const DEFAULT_PLANTS = [
        'Tonasa 2',
        'Tonasa 3',
        'Tonasa 4',
        'Tonasa 5',
        'Tonasa 2/3',
        'Power Plant',
        'Packing Plant',
    ];

    /**
     * State bootstrap & filter untuk UI Rencana Kerja PGO & TS (bersih tanpa data dummy).
     *
     * @return array<string, mixed>
     */
    public function state(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        $tablesReady = Schema::hasTable('schedule_pgo_requests')
            && Schema::hasTable('schedule_pgo_budgets')
            && Schema::hasTable('schedule_pgo_notes');

        $years = $this->availableYears($tablesReady);
        $selectedYear = $year !== null && $year >= 2020 && $year <= 2100 ? $year : $years[0];
        if (! in_array($selectedYear, $years, true)) {
            array_unshift($years, $selectedYear);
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
                'executors' => SchedulePgoRequest::EXECUTORS,
                'stages' => SchedulePgoRequest::STAGES,
                'units' => $this->availableUnits(false),
                'equipmentCatalog' => $this->equipmentCatalog(),
                'materialCatalog' => [],
                'rows' => [],
                'budgets' => [],
                'importantNotes' => [],
                'dashboard' => $this->computeDashboard(collect(), collect(), $plants, $selectedPlant),
                'budgetRecap' => [],
                'endpoints' => $this->endpoints(),
            ];
        }

        $requestModels = SchedulePgoRequest::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $budgetModels = SchedulePgoBudget::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderBy('plant')
            ->orderBy('unit')
            ->get();

        $importantNotes = SchedulePgoNote::query()
            ->where('scope', SchedulePgoNote::SCOPE_IMPORTANT)
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->get();

        $noteCounts = $this->noteCounts(
            $requestModels->pluck('id')->all(),
            $budgetModels->pluck('id')->all(),
        );

        $latestUpdated = collect([
            $requestModels->max('updated_at'),
            $budgetModels->max('updated_at'),
            $importantNotes->max('updated_at'),
        ])->filter()->max();

        return [
            'canManage' => Access::canManage($user),
            'updatedAt' => $latestUpdated?->format('d/m/Y, H:i'),
            'selectedYear' => $selectedYear,
            'selectedPlant' => $selectedPlant,
            'years' => $years,
            'plants' => $plants,
            'executors' => SchedulePgoRequest::EXECUTORS,
            'stages' => SchedulePgoRequest::STAGES,
            'units' => $this->availableUnits(true),
            'equipmentCatalog' => $this->equipmentCatalog(),
            'materialCatalog' => $this->materialCatalog(),
            'rows' => $requestModels->map(
                fn (SchedulePgoRequest $row) => $this->presentRequest($row, (int) ($noteCounts['request'][$row->id] ?? 0))
            )->values()->all(),
            'budgets' => $budgetModels->map(
                fn (SchedulePgoBudget $budget) => $this->presentBudget($budget, (int) ($noteCounts['budget'][$budget->id] ?? 0))
            )->values()->all(),
            'importantNotes' => $importantNotes->map(
                fn (SchedulePgoNote $note) => $this->presentNote($note)
            )->values()->all(),
            'dashboard' => $this->computeDashboard($requestModels, $budgetModels, $plants, $selectedPlant),
            'budgetRecap' => $this->computeBudgetRecap($requestModels, $budgetModels),
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * Daftar ajuan PGO & TS terfilter untuk ekspor Excel/PDF.
     *
     * @return Collection<int, SchedulePgoRequest>
     */
    public function filteredRequests(string $tab, int $year, ?string $plant = null, ?string $search = null): Collection
    {
        $query = SchedulePgoRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)));

        if ($tab === 'disetujui') {
            $query->where('is_draft', false)->where('status', SchedulePgoRequest::STATUS_APPROVED);
        } elseif ($tab === 'dibatalkan') {
            $query->where('is_draft', false)->where('status', SchedulePgoRequest::STATUS_CANCELLED);
        }

        $query->when(filled($search), function ($q) use ($search): void {
            $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
            $q->where(function ($sub) use ($term): void {
                $sub->where('unit', 'like', $term)
                    ->orWhere('plant', 'like', $term)
                    ->orWhere('notification', 'like', $term)
                    ->orWhere('material_no', 'like', $term)
                    ->orWhere('short_text', 'like', $term)
                    ->orWhere('executor', 'like', $term)
                    ->orWhere('stage', 'like', $term)
                    ->orWhere('status', 'like', $term);
            });
        });

        return $query->orderByDesc('updated_at')->orderByDesc('id')->get();
    }

    /**
     * Daftar pagu anggaran mentah untuk ekspor kelola anggaran.
     *
     * @return Collection<int, SchedulePgoBudget>
     */
    public function filteredBudgets(int $year, ?string $plant = null, ?string $search = null): Collection
    {
        return SchedulePgoBudget::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->when(filled($search), function ($q) use ($search): void {
                $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('unit', 'like', $term)
                        ->orWhere('plant', 'like', $term);
                });
            })
            ->orderBy('plant')
            ->orderBy('unit')
            ->get();
    }

    /**
     * Rekap anggaran unit kerja terurut dari overrun tertinggi ke terendah.
     *
     * @return array<int, array<string, mixed>>
     */
    public function filteredBudgetRecap(int $year, ?string $plant = null, ?string $search = null): array
    {
        $requests = SchedulePgoRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->get();

        $budgets = SchedulePgoBudget::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->get();

        $recap = $this->computeBudgetRecap($requests, $budgets);

        if (filled($search)) {
            $needle = mb_strtolower(trim((string) $search), 'UTF-8');
            $recap = array_values(array_filter(
                $recap,
                static fn (array $item) => str_contains(
                    mb_strtolower($item['unit'].' '.$item['plant'], 'UTF-8'),
                    $needle
                )
            ));
        }

        return $recap;
    }

    public function createRequest(
        User $user,
        array $data,
        ?UploadedFile $locationPhoto = null,
        ?UploadedFile $drawing = null,
    ): SchedulePgoRequest {
        $photoPath = null;
        $photoOriginalName = null;
        $drawingPath = null;
        $drawingOriginalName = null;

        try {
            if ($locationPhoto !== null) {
                [$photoPath, $photoOriginalName] = $this->storePrivateFile($locationPhoto, 'schedule/pgo/location-photos', (int) $data['year']);
            }
            if ($drawing !== null) {
                [$drawingPath, $drawingOriginalName] = $this->storePrivateFile($drawing, 'schedule/pgo/drawings', (int) $data['year']);
            }

            return DB::transaction(function () use (
                $user,
                $data,
                $photoPath,
                $photoOriginalName,
                $drawingPath,
                $drawingOriginalName,
            ): SchedulePgoRequest {
                $attributes = $this->buildRequestAttributes($data, $user, null);
                $attributes['source'] = $data['source'] ?? SchedulePgoRequest::SOURCE_ADMIN;
                $attributes['created_by'] = $user->id;
                $attributes['updated_by'] = $user->id;

                if ($photoPath !== null) {
                    $attributes['location_photo_path'] = $photoPath;
                    $attributes['location_photo_original_name'] = $photoOriginalName;
                }
                if ($drawingPath !== null) {
                    $attributes['drawing_path'] = $drawingPath;
                    $attributes['drawing_original_name'] = $drawingOriginalName;
                }

                return SchedulePgoRequest::query()->create($attributes);
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk(self::STORAGE_DISK)->delete($photoPath);
            }
            if ($drawingPath !== null) {
                Storage::disk(self::STORAGE_DISK)->delete($drawingPath);
            }

            throw $exception;
        }
    }

    public function updateRequest(
        User $user,
        SchedulePgoRequest $request,
        array $data,
        ?UploadedFile $locationPhoto = null,
        ?UploadedFile $drawing = null,
    ): SchedulePgoRequest {
        $photoPath = null;
        $photoOriginalName = null;
        $drawingPath = null;
        $drawingOriginalName = null;

        $oldPhotoPath = $request->location_photo_path;
        $oldDrawingPath = $request->drawing_path;
        $removePhoto = (bool) ($data['remove_location_photo'] ?? false);
        $removeDrawing = (bool) ($data['remove_drawing'] ?? false);

        try {
            if ($locationPhoto !== null) {
                [$photoPath, $photoOriginalName] = $this->storePrivateFile($locationPhoto, 'schedule/pgo/location-photos', (int) $data['year']);
            }
            if ($drawing !== null) {
                [$drawingPath, $drawingOriginalName] = $this->storePrivateFile($drawing, 'schedule/pgo/drawings', (int) $data['year']);
            }

            return DB::transaction(function () use (
                $user,
                $request,
                $data,
                $photoPath,
                $photoOriginalName,
                $drawingPath,
                $drawingOriginalName,
                $oldPhotoPath,
                $oldDrawingPath,
                $removePhoto,
                $removeDrawing,
            ): SchedulePgoRequest {
                $attributes = $this->buildRequestAttributes($data, $user, $request);
                $attributes['updated_by'] = $user->id;

                if ($photoPath !== null) {
                    $attributes['location_photo_path'] = $photoPath;
                    $attributes['location_photo_original_name'] = $photoOriginalName;
                } elseif ($removePhoto) {
                    $attributes['location_photo_path'] = null;
                    $attributes['location_photo_original_name'] = null;
                }

                if ($drawingPath !== null) {
                    $attributes['drawing_path'] = $drawingPath;
                    $attributes['drawing_original_name'] = $drawingOriginalName;
                } elseif ($removeDrawing) {
                    $attributes['drawing_path'] = null;
                    $attributes['drawing_original_name'] = null;
                }

                $request->fill($attributes);
                $request->save();

                $pathsToDelete = [];
                if ($oldPhotoPath && ($photoPath !== null || $removePhoto) && $oldPhotoPath !== $photoPath) {
                    $pathsToDelete[] = $oldPhotoPath;
                }
                if ($oldDrawingPath && ($drawingPath !== null || $removeDrawing) && $oldDrawingPath !== $drawingPath) {
                    $pathsToDelete[] = $oldDrawingPath;
                }

                if ($pathsToDelete !== []) {
                    DB::afterCommit(static function () use ($pathsToDelete): void {
                        Storage::disk(self::STORAGE_DISK)->delete($pathsToDelete);
                    });
                }

                return $request->fresh();
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk(self::STORAGE_DISK)->delete($photoPath);
            }
            if ($drawingPath !== null) {
                Storage::disk(self::STORAGE_DISK)->delete($drawingPath);
            }

            throw $exception;
        }
    }

    public function deleteRequest(SchedulePgoRequest $request): void
    {
        $pathsToDelete = array_values(array_filter([
            $request->location_photo_path,
            $request->drawing_path,
        ]));

        DB::transaction(function () use ($request, $pathsToDelete): void {
            SchedulePgoNote::query()
                ->where('scope', SchedulePgoNote::SCOPE_REQUEST)
                ->where('reference_id', $request->id)
                ->delete();

            $request->delete();

            if ($pathsToDelete !== []) {
                DB::afterCommit(static function () use ($pathsToDelete): void {
                    Storage::disk(self::STORAGE_DISK)->delete($pathsToDelete);
                });
            }
        });
    }

    /**
     * @return array{path: string, filename: string, mime: string}
     */
    public function resolveLocationPhoto(SchedulePgoRequest $request): array
    {
        return $this->resolvePrivateFile(
            (string) $request->location_photo_path,
            $request->location_photo_original_name,
            'schedule/pgo/location-photos/',
            'Foto lokasi pekerjaan tidak ditemukan.'
        );
    }

    /**
     * @return array{path: string, filename: string, mime: string}
     */
    public function resolveDrawing(SchedulePgoRequest $request): array
    {
        return $this->resolvePrivateFile(
            (string) $request->drawing_path,
            $request->drawing_original_name,
            'schedule/pgo/drawings/',
            'File drawing tidak ditemukan.'
        );
    }

    public function createBudget(User $user, array $data): SchedulePgoBudget
    {
        return DB::transaction(function () use ($user, $data): SchedulePgoBudget {
            return SchedulePgoBudget::query()->create([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => SchedulePgoBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateBudget(User $user, SchedulePgoBudget $budget, array $data): SchedulePgoBudget
    {
        return DB::transaction(function () use ($user, $budget, $data): SchedulePgoBudget {
            $budget->fill([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => SchedulePgoBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'updated_by' => $user->id,
            ]);
            $budget->save();

            return $budget->fresh();
        });
    }

    public function deleteBudget(SchedulePgoBudget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            SchedulePgoNote::query()
                ->where('scope', SchedulePgoNote::SCOPE_BUDGET)
                ->where('reference_id', $budget->id)
                ->delete();

            $budget->delete();
        });
    }

    /**
     * @return Collection<int, SchedulePgoNote>
     */
    public function queryNotes(string $scope, ?int $referenceId = null, ?string $search = null): Collection
    {
        return SchedulePgoNote::query()
            ->where('scope', $scope)
            ->when(
                $scope === SchedulePgoNote::SCOPE_IMPORTANT,
                fn ($q) => $q->whereNull('reference_id'),
                fn ($q) => $q->where('reference_id', $referenceId)
            )
            ->when(filled($search), function ($q) use ($search): void {
                $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
                $q->where('content', 'like', $term);
            })
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listNotes(string $scope, ?int $referenceId = null, ?string $search = null): array
    {
        return $this->queryNotes($scope, $referenceId, $search)
            ->map(fn (SchedulePgoNote $note) => $this->presentNote($note))
            ->values()
            ->all();
    }

    public function createNote(User $user, array $data): SchedulePgoNote
    {
        return DB::transaction(function () use ($user, $data): SchedulePgoNote {
            $scope = (string) $data['scope'];

            return SchedulePgoNote::query()->create([
                'scope' => $scope,
                'reference_id' => $scope === SchedulePgoNote::SCOPE_IMPORTANT ? null : (int) $data['reference_id'],
                'note_date' => $data['note_date'],
                'status' => $data['status'],
                'content' => trim((string) $data['content']),
                'is_draft' => (bool) ($data['is_draft'] ?? false),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateNote(User $user, SchedulePgoNote $note, array $data): SchedulePgoNote
    {
        return DB::transaction(function () use ($user, $note, $data): SchedulePgoNote {
            $note->fill([
                'note_date' => $data['note_date'],
                'status' => $data['status'],
                'content' => trim((string) $data['content']),
                'is_draft' => (bool) ($data['is_draft'] ?? $note->is_draft),
                'updated_by' => $user->id,
            ]);
            $note->save();

            return $note->fresh();
        });
    }

    public function deleteNote(SchedulePgoNote $note): void
    {
        DB::transaction(static function () use ($note): void {
            $note->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function presentRequest(SchedulePgoRequest $row, ?int $notesCount = null): array
    {
        $hasPhoto = filled($row->location_photo_path);
        $hasDrawing = filled($row->drawing_path);

        $scopeLocked = $row->source === SchedulePgoRequest::SOURCE_USER_PORTAL
            || $row->evaluated_at !== null;

        return [
            'id' => $row->id,
            'year' => $row->year,
            'plant' => $row->plant,
            'plant_section' => $row->plant_section ?? '',
            'unit' => $row->unit,
            'functional_location' => $row->functional_location ?? '',
            'equipment_id' => $row->equipment_id ?? '',
            'program' => $row->program ?? '',
            'executor' => $row->executor ?: SchedulePgoRequest::EXECUTOR_PGO,
            'stage' => $row->stage ?? '',
            'notification' => $row->notification ?? '',
            'order' => $row->order_no ?? '',
            'order_no' => $row->order_no ?? '',
            'reservation' => $row->reservation ?? '',
            'material_no' => $row->material_no ?? '',
            'short_text' => $row->short_text ?? '',
            'long_text' => $row->long_text ?? '',
            'scope_of_work' => $row->scope_of_work ?? '',
            'scope_locked' => $scopeLocked,
            'mrp_type' => $row->mrp_type ?? '',
            'po_ref' => $row->po_ref ?? '',
            'po_date' => $row->po_date?->format('Y-m-d') ?? '',
            'usage_plan' => $row->usage_plan ?? '',
            'days' => $row->days,
            'qty' => $row->qty,
            'uom' => $row->uom ?? '',
            'price' => $row->price,
            'total_price' => $row->total_price,
            'location_photo' => $hasPhoto ? ($row->location_photo_original_name ?: basename((string) $row->location_photo_path)) : '',
            'location_photo_url' => $hasPhoto && Route::has('admin.schedule.pgo.requests.location-photo')
                ? route('admin.schedule.pgo.requests.location-photo', $row->id)
                : null,
            'drawing' => $hasDrawing ? ($row->drawing_original_name ?: basename((string) $row->drawing_path)) : '',
            'drawing_url' => $hasDrawing && Route::has('admin.schedule.pgo.requests.drawing')
                ? route('admin.schedule.pgo.requests.drawing', $row->id)
                : null,
            'bom_status' => $row->bom_status,
            'qty_approved' => $row->qty_approved,
            'price_approved' => $row->price_approved,
            'approved_total_price' => $row->approved_total_price,
            'status' => $row->status,
            'pic' => $row->pic ?? '',
            'evaluation_note' => $row->evaluation_note ?? '',
            'draft' => (bool) $row->is_draft,
            'is_draft' => (bool) $row->is_draft,
            'source' => $row->source,
            'submitted_by_name' => $row->submitted_by_name ?? '',
            'evaluated_at' => $row->evaluated_at?->toIso8601String(),
            'notes_count' => $notesCount ?? $row->notes()->count(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentBudget(SchedulePgoBudget $budget, ?int $notesCount = null): array
    {
        return [
            'id' => $budget->id,
            'year' => $budget->year,
            'plant' => $budget->plant,
            'unit' => $budget->unit,
            'amount' => $budget->amount,
            'notes_count' => $notesCount ?? $budget->notes()->count(),
            'updated_at' => $budget->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentNote(SchedulePgoNote $note): array
    {
        return [
            'id' => $note->id,
            'scope' => $note->scope,
            'reference_id' => $note->reference_id,
            'date' => $note->note_date?->format('Y-m-d') ?? '',
            'note_date' => $note->note_date?->format('Y-m-d') ?? '',
            'status' => $note->status,
            'text' => $note->content,
            'content' => $note->content,
            'is_draft' => (bool) $note->is_draft,
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRequestAttributes(array $data, User $user, ?SchedulePgoRequest $existing): array
    {
        $isDraft = (bool) ($data['is_draft'] ?? false);
        $status = $isDraft
            ? SchedulePgoRequest::STATUS_PENDING
            : (string) ($data['status'] ?: SchedulePgoRequest::STATUS_PENDING);

        $isApproved = ! $isDraft && $status === SchedulePgoRequest::STATUS_APPROVED;
        $isCancelled = ! $isDraft && $status === SchedulePgoRequest::STATUS_CANCELLED;

        $qty = array_key_exists('qty', $data) && $data['qty'] !== null ? (float) $data['qty'] : null;
        $price = array_key_exists('price', $data) && $data['price'] !== null ? (float) $data['price'] : 0.0;
        $totalPrice = $qty !== null ? round($qty * $price, 2) : 0.0;

        if ($isApproved) {
            $qtyApproved = array_key_exists('qty_approved', $data) && $data['qty_approved'] !== null
                ? (float) $data['qty_approved']
                : ($qty ?? 0.0);
            $priceApproved = array_key_exists('price_approved', $data) && $data['price_approved'] !== null
                ? round((float) $data['price_approved'], 2)
                : round($price, 2);
            $approvedTotalPrice = round($qtyApproved * $priceApproved, 2);
        } else {
            $qtyApproved = null;
            $priceApproved = null;
            $approvedTotalPrice = 0.0;
        }

        $bomStatus = $isCancelled
            ? SchedulePgoRequest::BOM_NO
            : (($data['bom_status'] ?? null) === SchedulePgoRequest::BOM_NO ? SchedulePgoRequest::BOM_NO : SchedulePgoRequest::BOM_OK);

        // Proteksi read-only Scope Pekerjaan (PDF hal. 132 & 134):
        $allowOwnerScopeEdit = (bool) ($data['_portal_owner_edit'] ?? false) && $existing?->evaluated_at === null;
        $lockScope = $existing !== null && ! $allowOwnerScopeEdit && (
            $existing->source === SchedulePgoRequest::SOURCE_USER_PORTAL
            || (bool) ($data['evaluation_mode'] ?? false)
            || $existing->evaluated_at !== null
        );
        $scopeOfWork = $lockScope
            ? $existing->scope_of_work
            : $this->nullableTrim($data['scope_of_work'] ?? null);

        $wasEvaluated = ! $isDraft && ($isApproved || $isCancelled);

        return [
            'year' => (int) $data['year'],
            'plant' => trim((string) $data['plant']),
            'plant_section' => $this->nullableTrim($data['plant_section'] ?? null),
            'unit' => trim((string) $data['unit']),
            'functional_location' => $this->nullableTrim($data['functional_location'] ?? null),
            'equipment_id' => $this->nullableTrim($data['equipment_id'] ?? null),
            'program' => $this->nullableTrim($data['program'] ?? null),
            'executor' => trim((string) ($data['executor'] ?: SchedulePgoRequest::EXECUTOR_PGO)),
            'stage' => $this->nullableTrim($data['stage'] ?? null),
            'notification' => $this->nullableTrim($data['notification'] ?? null),
            'order_no' => $this->nullableTrim($data['order_no'] ?? null),
            'reservation' => $this->nullableTrim($data['reservation'] ?? null),
            'material_no' => $this->nullableTrim($data['material_no'] ?? null),
            'short_text' => $this->nullableTrim($data['short_text'] ?? null),
            'long_text' => $this->nullableTrim($data['long_text'] ?? null),
            'scope_of_work' => $scopeOfWork,
            'mrp_type' => $this->nullableTrim($data['mrp_type'] ?? null),
            'po_ref' => $this->nullableTrim($data['po_ref'] ?? null),
            'po_date' => $this->nullableTrim($data['po_date'] ?? null),
            'usage_plan' => $this->nullableTrim($data['usage_plan'] ?? null),
            'days' => array_key_exists('days', $data) && $data['days'] !== null ? round((float) $data['days'], 2) : null,
            'qty' => $qty,
            'uom' => $this->nullableTrim($data['uom'] ?? null),
            'price' => round($price, 2),
            'total_price' => $totalPrice,
            'bom_status' => $bomStatus,
            'qty_approved' => $qtyApproved,
            'price_approved' => $priceApproved,
            'approved_total_price' => $approvedTotalPrice,
            'status' => $status,
            'pic' => $this->nullableTrim($data['pic'] ?? null),
            'evaluation_note' => $this->nullableTrim($data['evaluation_note'] ?? null),
            'is_draft' => $isDraft,
            'submitted_by_name' => $this->nullableTrim($data['submitted_by_name'] ?? ($existing?->submitted_by_name)),
            'evaluated_by' => $wasEvaluated ? $user->id : $existing?->evaluated_by,
            'evaluated_at' => $wasEvaluated ? now() : $existing?->evaluated_at,
        ];
    }

    /**
     * @param  Collection<int, SchedulePgoRequest>  $requests
     * @param  Collection<int, SchedulePgoBudget>  $budgets
     * @param  array<int, string>  $allPlants
     * @return array<string, mixed>
     */
    private function computeDashboard(
        Collection $requests,
        Collection $budgets,
        array $allPlants,
        string $selectedPlant,
    ): array {
        $activeRequests = $requests->filter(static fn (SchedulePgoRequest $row) => ! $row->is_draft)->values();

        $planned = round((float) $budgets->sum('amount'), 2);
        $requested = round((float) $activeRequests->sum('total_price'), 2);
        $approved = round((float) $activeRequests->sum('approved_total_price'), 2);
        $cancelled = round((float) $activeRequests
            ->where('status', SchedulePgoRequest::STATUS_CANCELLED)
            ->sum('total_price'), 2);

        if ($planned > 0) {
            $approvedPercent = round(($approved / $planned) * 100, 1);
            $percentSource = 'budget';
            $percentLabel = 'Disetujui dari total rencana anggaran';
        } else {
            $approvedPercent = $requested > 0 ? round(($approved / $requested) * 100, 1) : null;
            $percentSource = 'requested';
            $percentLabel = 'Disetujui dari total ajuan (belum ada pagu anggaran)';
        }

        // Ajuan Tiap Pabrik = (Disetujui Pabrik / Ajuan Pabrik) * 100%.
        $targetPlants = $selectedPlant !== '' ? [$selectedPlant] : $allPlants;
        $plantBreakdown = [];
        foreach ($targetPlants as $plantName) {
            $plantRows = $activeRequests->where('plant', $plantName);
            $plantRequested = round((float) $plantRows->sum('total_price'), 2);
            $plantApproved = round((float) $plantRows->sum('approved_total_price'), 2);
            $plantBreakdown[] = [
                'plant' => $plantName,
                'requested' => $plantRequested,
                'approved' => $plantApproved,
                'percent' => $plantRequested > 0 ? round(($plantApproved / $plantRequested) * 100, 1) : null,
            ];
        }

        // Ringkasan eksekutor PGO vs TS (PDF hal. 116 & 123).
        $pgoRows = $activeRequests->where('executor', SchedulePgoRequest::EXECUTOR_PGO);
        $tsRows = $activeRequests->where('executor', SchedulePgoRequest::EXECUTOR_TS);
        $executors = [
            'PGO' => [
                'count' => $pgoRows->count(),
                'approved_count' => $pgoRows->where('status', SchedulePgoRequest::STATUS_APPROVED)->count(),
                'requested' => round((float) $pgoRows->sum('total_price'), 2),
                'approved' => round((float) $pgoRows->sum('approved_total_price'), 2),
            ],
            'TS' => [
                'count' => $tsRows->count(),
                'approved_count' => $tsRows->where('status', SchedulePgoRequest::STATUS_APPROVED)->count(),
                'requested' => round((float) $tsRows->sum('total_price'), 2),
                'approved' => round((float) $tsRows->sum('approved_total_price'), 2),
            ],
        ];

        // Grafik Tahap Ajuan (5 tahap).
        $nonCancelled = $activeRequests->where('status', '!=', SchedulePgoRequest::STATUS_CANCELLED);
        $stageValues = [];
        $stageTotal = 0.0;
        foreach (SchedulePgoRequest::STAGES as $stageLabel) {
            $value = round((float) $nonCancelled->where('stage', $stageLabel)->sum('total_price'), 2);
            $stageValues[$stageLabel] = $value;
            $stageTotal += $value;
        }
        $stages = [];
        foreach (SchedulePgoRequest::STAGES as $stageLabel) {
            $value = $stageValues[$stageLabel];
            $stages[] = [
                'stage' => $stageLabel,
                'value' => $value,
                'percent' => $stageTotal > 0 ? round(($value / $stageTotal) * 100, 1) : 0.0,
            ];
        }

        return [
            'planned' => $planned,
            'requested' => $requested,
            'approved' => $approved,
            'cancelled' => $cancelled,
            'approved_percent' => $approvedPercent,
            'percent_source' => $percentSource,
            'percent_label' => $percentLabel,
            'items_count' => $activeRequests->count(),
            'approved_count' => $activeRequests->where('status', SchedulePgoRequest::STATUS_APPROVED)->count(),
            'cancelled_count' => $activeRequests->where('status', SchedulePgoRequest::STATUS_CANCELLED)->count(),
            'pending_count' => $activeRequests->where('status', SchedulePgoRequest::STATUS_PENDING)->count(),
            'pgo_count' => $executors['PGO']['count'],
            'ts_count' => $executors['TS']['count'],
            'pgo_approved' => $executors['PGO']['approved'],
            'ts_approved' => $executors['TS']['approved'],
            'executors' => $executors,
            'plants' => $plantBreakdown,
            'stages' => $stages,
        ];
    }

    /**
     * Rekap Ajuan Unit Kerja diurutkan dari persentase overrun tertinggi ke terendah.
     *
     * @param  Collection<int, SchedulePgoRequest>  $requests
     * @param  Collection<int, SchedulePgoBudget>  $budgets
     * @return array<int, array<string, mixed>>
     */
    private function computeBudgetRecap(Collection $requests, Collection $budgets): array
    {
        $units = [];

        $getEntry = static function (string $plant, string $unit) use (&$units): string {
            $key = $plant.'|'.SchedulePgoBudget::normalizeUnit($unit);
            if (! isset($units[$key])) {
                $units[$key] = [
                    'unit' => $unit,
                    'plant' => $plant,
                    'planned' => 0.0,
                    'requested' => 0.0,
                    'approved' => 0.0,
                ];
            }

            return $key;
        };

        foreach ($budgets as $budget) {
            $key = $getEntry($budget->plant, $budget->unit);
            $units[$key]['planned'] = round($units[$key]['planned'] + (float) $budget->amount, 2);
        }

        foreach ($requests as $request) {
            if ($request->is_draft) {
                continue;
            }
            $key = $getEntry($request->plant, $request->unit);
            $units[$key]['requested'] = round($units[$key]['requested'] + (float) $request->total_price, 2);
            $units[$key]['approved'] = round($units[$key]['approved'] + (float) $request->approved_total_price, 2);
        }

        $recap = array_map(function (array $entry): array {
            $planned = $entry['planned'];
            $requested = $entry['requested'];
            $approved = $entry['approved'];

            return [
                'unit' => $entry['unit'],
                'plant' => $entry['plant'],
                'planned' => $planned,
                'requested' => $requested,
                'requested_percent' => $planned > 0 ? round(($requested / $planned) * 100, 1) : null,
                'requested_status' => $this->budgetStatus($planned, $requested),
                'approved' => $approved,
                'approved_percent' => $planned > 0 ? round(($approved / $planned) * 100, 1) : null,
                'approved_status' => $this->budgetStatus($planned, $approved),
            ];
        }, array_values($units));

        usort($recap, static function (array $first, array $second): int {
            $score = static function (array $item): float {
                if ($item['planned'] > 0) {
                    return ($item['requested'] / $item['planned']) * 100;
                }

                return $item['requested'] > 0 ? INF : -1.0;
            };

            $cmp = $score($second) <=> $score($first);
            if ($cmp !== 0) {
                return $cmp;
            }

            $cmp = $second['requested'] <=> $first['requested'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcasecmp($first['unit'], $second['unit']);
        });

        return $recap;
    }

    private function budgetStatus(float $planned, float $amount): string
    {
        if ($planned <= 0 && $amount <= 0) {
            return '—';
        }
        if ($planned <= 0) {
            return 'Belum Dianggarkan';
        }

        return $amount > $planned ? 'Melebihi' : 'Sesuai';
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(bool $tablesReady): array
    {
        $currentYear = (int) now()->year;
        $years = [$currentYear, $currentYear + 1, $currentYear - 1];

        if ($tablesReady) {
            $dbYears = array_merge(
                SchedulePgoRequest::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
                SchedulePgoBudget::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
            );
            $years = array_values(array_unique(array_merge($years, $dbYears)));
        }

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
            $masterPlants = MasterDataRecord::query()
                ->whereNotNull('plant')
                ->where('plant', '!=', '')
                ->distinct()
                ->pluck('plant')
                ->map(static fn ($value) => trim((string) $value))
                ->filter()
                ->all();
            $plants = array_merge($plants, $masterPlants);
        }

        if ($tablesReady) {
            $dbPlants = array_merge(
                SchedulePgoRequest::query()->distinct()->pluck('plant')->all(),
                SchedulePgoBudget::query()->distinct()->pluck('plant')->all(),
            );
            $plants = array_merge($plants, array_map(static fn ($v) => trim((string) $v), $dbPlants));
        }

        return array_values(array_unique(array_filter($plants)));
    }

    /**
     * @return array<int, string>
     */
    private function availableUnits(bool $tablesReady): array
    {
        $units = [];

        if (Schema::hasTable('woms_sections')) {
            $units = array_merge(
                $units,
                WomsSection::query()->present()->orderBy('name')->pluck('name')->all()
            );
        }

        if (Schema::hasTable('organization_sections')) {
            $orgSections = OrganizationSection::query()->active()->get(['section', 'unit_kerja']);
            foreach ($orgSections as $section) {
                if (filled($section->section)) {
                    $units[] = $section->section;
                }
                if (filled($section->unit_kerja)) {
                    $units[] = $section->unit_kerja;
                }
            }
        }

        if ($tablesReady) {
            $units = array_merge(
                $units,
                SchedulePgoBudget::query()->distinct()->pluck('unit')->all(),
                SchedulePgoRequest::query()->distinct()->pluck('unit')->all(),
            );
        }

        $deduped = [];
        foreach ($units as $unit) {
            $trimmed = trim((string) $unit);
            if ($trimmed === '') {
                continue;
            }
            $key = SchedulePgoBudget::normalizeUnit($trimmed);
            if (! isset($deduped[$key])) {
                $deduped[$key] = $trimmed;
            }
        }

        $list = array_values($deduped);
        natcasesort($list);

        return array_values($list);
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
            ->limit(500)
            ->get(['equipment_no', 'func_location', 'description', 'plant']);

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
            ];
        }

        return $catalog;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function materialCatalog(): array
    {
        $rows = SchedulePgoRequest::query()
            ->whereNotNull('material_no')
            ->where('material_no', '!=', '')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(400)
            ->get(['material_no', 'short_text', 'long_text', 'uom', 'mrp_type']);

        $seen = [];
        $catalog = [];
        foreach ($rows as $row) {
            $code = trim((string) $row->material_no);
            $key = mb_strtolower($code, 'UTF-8');
            if ($code === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $catalog[] = [
                'material_no' => $code,
                'short_text' => (string) ($row->short_text ?? ''),
                'long_text' => (string) ($row->long_text ?? ''),
                'uom' => (string) ($row->uom ?? ''),
                'mrp_type' => (string) ($row->mrp_type ?? ''),
            ];
        }

        return $catalog;
    }

    /**
     * @param  array<int, int>  $requestIds
     * @param  array<int, int>  $budgetIds
     * @return array{request: array<int, int>, budget: array<int, int>}
     */
    private function noteCounts(array $requestIds, array $budgetIds): array
    {
        $counts = ['request' => [], 'budget' => []];

        if ($requestIds !== []) {
            $counts['request'] = SchedulePgoNote::query()
                ->selectRaw('reference_id, COUNT(*) as total')
                ->where('scope', SchedulePgoNote::SCOPE_REQUEST)
                ->whereIn('reference_id', $requestIds)
                ->groupBy('reference_id')
                ->pluck('total', 'reference_id')
                ->map(static fn ($total) => (int) $total)
                ->all();
        }

        if ($budgetIds !== []) {
            $counts['budget'] = SchedulePgoNote::query()
                ->selectRaw('reference_id, COUNT(*) as total')
                ->where('scope', SchedulePgoNote::SCOPE_BUDGET)
                ->whereIn('reference_id', $budgetIds)
                ->groupBy('reference_id')
                ->pluck('total', 'reference_id')
                ->map(static fn ($total) => (int) $total)
                ->all();
        }

        return $counts;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function storePrivateFile(UploadedFile $file, string $baseDir, int $year): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $originalName = $this->sanitizeDownloadFilename($file->getClientOriginalName() ?: "file.{$extension}");
        $directory = sprintf('%s/%d', rtrim($baseDir, '/'), $year);
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $filename, self::STORAGE_DISK);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Gagal menyimpan file lampiran ke penyimpanan.');
        }

        return [$storedPath, $originalName];
    }

    /**
     * @return array{path: string, filename: string, mime: string}
     */
    private function resolvePrivateFile(string $relativePath, ?string $originalName, string $expectedPrefix, string $notFoundMessage): array
    {
        if ($relativePath === '' || str_contains($relativePath, '..') || ! str_starts_with($relativePath, $expectedPrefix)) {
            throw new NotFoundHttpException($notFoundMessage);
        }

        $disk = Storage::disk(self::STORAGE_DISK);
        if (! $disk->exists($relativePath)) {
            throw new NotFoundHttpException($notFoundMessage);
        }

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'dwg' => 'application/acad',
            default => 'application/octet-stream',
        };

        return [
            'path' => $relativePath,
            'filename' => $this->sanitizeDownloadFilename($originalName ?: basename($relativePath)),
            'mime' => $mime,
        ];
    }

    private function sanitizeDownloadFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $cleaned = preg_replace('/[^\w.\-\s()]+/u', '_', $base) ?? 'lampiran';
        $cleaned = trim($cleaned);

        return $cleaned !== '' ? Str::limit($cleaned, 180, '') : 'lampiran';
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        $url = static fn (string $name, array $params = []): string => Route::has($name) ? route($name, $params) : '';

        return [
            'data' => $url('admin.schedule.pgo.data'),
            'requestsStore' => $url('admin.schedule.pgo.requests.store'),
            'requestsBase' => rtrim($url('admin.schedule.pgo.requests.store'), '/'),
            'budgetsStore' => $url('admin.schedule.pgo.budgets.store'),
            'budgetsBase' => rtrim($url('admin.schedule.pgo.budgets.store'), '/'),
            'notesIndex' => $url('admin.schedule.pgo.notes.index'),
            'notesStore' => $url('admin.schedule.pgo.notes.store'),
            'notesBase' => rtrim($url('admin.schedule.pgo.notes.store'), '/'),
            'exportExcel' => $url('admin.schedule.pgo.export.excel'),
            'exportPdf' => $url('admin.schedule.pgo.export.pdf'),
        ];
    }
}
