<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleFabrikasiBudget;
use App\Models\ScheduleFabrikasiMaterial;
use App\Models\ScheduleFabrikasiNote;
use App\Models\ScheduleFabrikasiRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\Schedule\Fabrikasi\Access;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ScheduleFabrikasiService
{
    public const DRAWING_DISK = 'local';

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
     * State bootstrap & filter untuk UI Rencana Kerja Fabrikasi (bersih tanpa data dummy).
     *
     * @return array<string, mixed>
     */
    public function state(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        $tablesReady = Schema::hasTable('schedule_fabrikasi_requests')
            && Schema::hasTable('schedule_fabrikasi_materials')
            && Schema::hasTable('schedule_fabrikasi_budgets')
            && Schema::hasTable('schedule_fabrikasi_notes');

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
                'workTypes' => ScheduleFabrikasiRequest::WORK_TYPES,
                'executors' => ScheduleFabrikasiRequest::EXECUTORS,
                'stages' => ScheduleFabrikasiRequest::STAGES,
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

        $requestModels = ScheduleFabrikasiRequest::query()
            ->with('materials')
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $budgetModels = ScheduleFabrikasiBudget::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderBy('plant')
            ->orderBy('unit')
            ->get();

        $importantNotes = ScheduleFabrikasiNote::query()
            ->where('scope', ScheduleFabrikasiNote::SCOPE_IMPORTANT)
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
            'workTypes' => ScheduleFabrikasiRequest::WORK_TYPES,
            'executors' => ScheduleFabrikasiRequest::EXECUTORS,
            'stages' => ScheduleFabrikasiRequest::STAGES,
            'units' => $this->availableUnits(true),
            'equipmentCatalog' => $this->equipmentCatalog(),
            'materialCatalog' => $this->materialCatalog(),
            'rows' => $requestModels->map(
                fn (ScheduleFabrikasiRequest $row) => $this->presentRequest($row, (int) ($noteCounts['request'][$row->id] ?? 0))
            )->values()->all(),
            'budgets' => $budgetModels->map(
                fn (ScheduleFabrikasiBudget $budget) => $this->presentBudget($budget, (int) ($noteCounts['budget'][$budget->id] ?? 0))
            )->values()->all(),
            'importantNotes' => $importantNotes->map(
                fn (ScheduleFabrikasiNote $note) => $this->presentNote($note)
            )->values()->all(),
            'dashboard' => $this->computeDashboard($requestModels, $budgetModels, $plants, $selectedPlant),
            'budgetRecap' => $this->computeBudgetRecap($requestModels, $budgetModels),
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * Daftar ajuan fabrikasi terfilter untuk ekspor Excel/PDF.
     *
     * @return Collection<int, ScheduleFabrikasiRequest>
     */
    public function filteredRequests(string $tab, int $year, ?string $plant = null, ?string $search = null): Collection
    {
        $query = ScheduleFabrikasiRequest::query()
            ->with('materials')
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)));

        if ($tab === 'disetujui') {
            $query->where('is_draft', false)->where('status', ScheduleFabrikasiRequest::STATUS_APPROVED);
        } elseif ($tab === 'dibatalkan') {
            $query->where('is_draft', false)->where('status', ScheduleFabrikasiRequest::STATUS_CANCELLED);
        }

        $query->when(filled($search), function ($q) use ($search): void {
            $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
            $q->where(function ($sub) use ($term): void {
                $sub->where('unit', 'like', $term)
                    ->orWhere('plant', 'like', $term)
                    ->orWhere('notification', 'like', $term)
                    ->orWhere('material_no', 'like', $term)
                    ->orWhere('short_text', 'like', $term)
                    ->orWhere('work_type', 'like', $term)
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
     * @return Collection<int, ScheduleFabrikasiBudget>
     */
    public function filteredBudgets(int $year, ?string $plant = null, ?string $search = null): Collection
    {
        return ScheduleFabrikasiBudget::query()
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
        $requests = ScheduleFabrikasiRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->get();

        $budgets = ScheduleFabrikasiBudget::query()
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

    public function createRequest(User $user, array $data, ?UploadedFile $drawing = null): ScheduleFabrikasiRequest
    {
        $storedPath = null;
        $storedOriginalName = null;

        if ($drawing !== null) {
            [$storedPath, $storedOriginalName] = $this->storeDrawingFile($drawing, (int) $data['year']);
        }

        try {
            return DB::transaction(function () use ($user, $data, $storedPath, $storedOriginalName): ScheduleFabrikasiRequest {
                $materials = $this->normalizeMaterials((array) ($data['materials'] ?? []));
                $attributes = $this->buildRequestAttributes($data, $materials, $user, null, $storedPath, $storedOriginalName, false);
                $attributes['source'] = $data['source'] ?? ScheduleFabrikasiRequest::SOURCE_ADMIN;
                $attributes['created_by'] = $user->id;
                $attributes['updated_by'] = $user->id;

                $record = ScheduleFabrikasiRequest::query()->create($attributes);
                $this->syncMaterials($record, $materials);

                return $record->fresh(['materials']);
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(self::DRAWING_DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function updateRequest(
        User $user,
        ScheduleFabrikasiRequest $request,
        array $data,
        ?UploadedFile $drawing = null,
    ): ScheduleFabrikasiRequest {
        $storedPath = null;
        $storedOriginalName = null;
        $oldDrawingPath = $request->drawing_path;
        $removeDrawing = (bool) ($data['remove_drawing'] ?? false);

        if ($drawing !== null) {
            [$storedPath, $storedOriginalName] = $this->storeDrawingFile($drawing, (int) $data['year']);
        }

        try {
            return DB::transaction(function () use (
                $user,
                $request,
                $data,
                $storedPath,
                $storedOriginalName,
                $oldDrawingPath,
                $removeDrawing,
            ): ScheduleFabrikasiRequest {
                $materials = array_key_exists('materials', $data)
                    ? $this->normalizeMaterials((array) $data['materials'])
                    : $request->materials()->get()->map(static fn (ScheduleFabrikasiMaterial $m) => [
                        'material_no' => $m->material_no,
                        'description' => $m->description,
                        'qty' => $m->qty,
                        'uom' => $m->uom,
                        'unit_price' => $m->unit_price,
                        'total_price' => $m->total_price,
                    ])->all();

                $attributes = $this->buildRequestAttributes($data, $materials, $user, $request, $storedPath, $storedOriginalName, $removeDrawing);
                $attributes['updated_by'] = $user->id;

                $request->fill($attributes);
                $request->save();

                if (array_key_exists('materials', $data)) {
                    $this->syncMaterials($request, $materials);
                }

                if ($oldDrawingPath && ($storedPath !== null || $removeDrawing) && $oldDrawingPath !== $storedPath) {
                    DB::afterCommit(static function () use ($oldDrawingPath): void {
                        Storage::disk(self::DRAWING_DISK)->delete($oldDrawingPath);
                    });
                }

                return $request->fresh(['materials']);
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(self::DRAWING_DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function deleteRequest(ScheduleFabrikasiRequest $request): void
    {
        $drawingPath = $request->drawing_path;

        DB::transaction(function () use ($request, $drawingPath): void {
            ScheduleFabrikasiNote::query()
                ->where('scope', ScheduleFabrikasiNote::SCOPE_REQUEST)
                ->where('reference_id', $request->id)
                ->delete();

            $request->delete();

            if ($drawingPath) {
                DB::afterCommit(static function () use ($drawingPath): void {
                    Storage::disk(self::DRAWING_DISK)->delete($drawingPath);
                });
            }
        });
    }

    /**
     * Validasi dan kembalikan path file drawing yang aman untuk diunduh/pratinjau.
     *
     * @return array{path: string, filename: string, mime: string}
     */
    public function resolveDrawing(ScheduleFabrikasiRequest $request): array
    {
        $relativePath = (string) $request->drawing_path;
        if ($relativePath === '' || str_contains($relativePath, '..') || ! str_starts_with($relativePath, 'schedule/fabrikasi/drawings/')) {
            throw new NotFoundHttpException('File drawing/gambar kerja tidak ditemukan.');
        }

        $disk = Storage::disk(self::DRAWING_DISK);
        if (! $disk->exists($relativePath)) {
            throw new NotFoundHttpException('File drawing/gambar kerja tidak tersedia di penyimpanan.');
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

        $filename = $this->sanitizeDownloadFilename($request->drawing_original_name ?: basename($relativePath));

        return [
            'path' => $relativePath,
            'filename' => $filename,
            'mime' => $mime,
        ];
    }

    public function createBudget(User $user, array $data): ScheduleFabrikasiBudget
    {
        return DB::transaction(function () use ($user, $data): ScheduleFabrikasiBudget {
            return ScheduleFabrikasiBudget::query()->create([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleFabrikasiBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateBudget(User $user, ScheduleFabrikasiBudget $budget, array $data): ScheduleFabrikasiBudget
    {
        return DB::transaction(function () use ($user, $budget, $data): ScheduleFabrikasiBudget {
            $budget->fill([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleFabrikasiBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'updated_by' => $user->id,
            ]);
            $budget->save();

            return $budget->fresh();
        });
    }

    public function deleteBudget(ScheduleFabrikasiBudget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            ScheduleFabrikasiNote::query()
                ->where('scope', ScheduleFabrikasiNote::SCOPE_BUDGET)
                ->where('reference_id', $budget->id)
                ->delete();

            $budget->delete();
        });
    }

    /**
     * @return Collection<int, ScheduleFabrikasiNote>
     */
    public function queryNotes(string $scope, ?int $referenceId = null, ?string $search = null): Collection
    {
        return ScheduleFabrikasiNote::query()
            ->where('scope', $scope)
            ->when(
                $scope === ScheduleFabrikasiNote::SCOPE_IMPORTANT,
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
            ->map(fn (ScheduleFabrikasiNote $note) => $this->presentNote($note))
            ->values()
            ->all();
    }

    public function createNote(User $user, array $data): ScheduleFabrikasiNote
    {
        return DB::transaction(function () use ($user, $data): ScheduleFabrikasiNote {
            $scope = (string) $data['scope'];

            return ScheduleFabrikasiNote::query()->create([
                'scope' => $scope,
                'reference_id' => $scope === ScheduleFabrikasiNote::SCOPE_IMPORTANT ? null : (int) $data['reference_id'],
                'note_date' => $data['note_date'],
                'status' => $data['status'],
                'content' => trim((string) $data['content']),
                'is_draft' => (bool) ($data['is_draft'] ?? false),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateNote(User $user, ScheduleFabrikasiNote $note, array $data): ScheduleFabrikasiNote
    {
        return DB::transaction(function () use ($user, $note, $data): ScheduleFabrikasiNote {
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

    public function deleteNote(ScheduleFabrikasiNote $note): void
    {
        DB::transaction(static function () use ($note): void {
            $note->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function presentRequest(ScheduleFabrikasiRequest $row, ?int $notesCount = null): array
    {
        $hasDrawing = filled($row->drawing_path);
        $materials = $row->relationLoaded('materials')
            ? $row->materials
            : $row->materials()->get();

        $scopeLocked = $row->source === ScheduleFabrikasiRequest::SOURCE_USER_PORTAL
            || $row->evaluated_at !== null;

        return [
            'id' => $row->id,
            'year' => $row->year,
            'plant' => $row->plant,
            'plant_section' => $row->plant_section ?? '',
            'unit' => $row->unit,
            'work_type' => $row->work_type,
            'executor' => $row->executor ?? '',
            'pic_user' => $row->pic_user ?? '',
            'pic_phone' => $row->pic_phone ?? '',
            'notification' => $row->notification ?? '',
            'order' => $row->order_no ?? '',
            'order_no' => $row->order_no ?? '',
            'reservation' => $row->reservation ?? '',
            'material_no' => $row->material_no ?? '',
            'short_text' => $row->short_text ?? '',
            'long_text' => $row->long_text ?? '',
            'scope_of_work' => $row->scope_of_work ?? '',
            'scope_locked' => $scopeLocked,
            'program' => $row->program ?? '',
            'equipment_id' => $row->equipment_id ?? '',
            'qty_bom' => $row->qty_bom,
            'uom_bom' => $row->uom_bom ?? '',
            'mrp_type' => $row->mrp_type ?? '',
            'rif' => $row->rif ?? '',
            'mat_group' => $row->mat_group ?? '',
            'lifetime' => $row->lifetime,
            'usage_plan' => $row->usage_plan ?? '',
            'po_ref' => $row->po_ref ?? '',
            'po_date' => $row->po_date?->format('Y-m-d') ?? '',
            'qty' => $row->qty,
            'uom' => $row->uom ?? '',
            'price' => $row->price,
            'total_price' => $row->total_price,
            'drawing' => $hasDrawing ? ($row->drawing_original_name ?: basename((string) $row->drawing_path)) : '',
            'drawing_status' => $row->drawing_status,
            'drawing_url' => $hasDrawing && Route::has('admin.schedule.fabrikasi.requests.drawing')
                ? route('admin.schedule.fabrikasi.requests.drawing', $row->id)
                : null,
            'stage' => $row->stage ?? '',
            'bom_status' => $row->bom_status,
            'qty_approved' => $row->qty_approved,
            'price_approved' => $row->price_approved,
            'approved_total_price' => $row->approved_total_price,
            'status' => $row->status,
            'pic' => $row->pic ?? '',
            'evaluation_note' => $row->evaluation_note ?? '',
            'materials' => $materials->map(static fn (ScheduleFabrikasiMaterial $m) => [
                'id' => $m->id,
                'material_no' => $m->material_no ?? '',
                'description' => $m->description,
                'qty' => $m->qty,
                'uom' => $m->uom ?? '',
                'unit_price' => $m->unit_price,
                'total_price' => $m->total_price,
            ])->values()->all(),
            'materials_count' => $materials->count(),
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
    public function presentBudget(ScheduleFabrikasiBudget $budget, ?int $notesCount = null): array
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
    public function presentNote(ScheduleFabrikasiNote $note): array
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
     * @param  array<int, array<string, mixed>>  $rawMaterials
     * @return array<int, array<string, mixed>>
     */
    private function normalizeMaterials(array $rawMaterials): array
    {
        $normalized = [];
        foreach (array_values($rawMaterials) as $index => $row) {
            $qty = round((float) ($row['qty'] ?? 0), 2);
            $unitPrice = round((float) ($row['unit_price'] ?? 0), 2);
            $normalized[] = [
                'material_no' => $this->nullableTrim($row['material_no'] ?? null),
                'description' => trim((string) ($row['description'] ?? '')),
                'qty' => $qty,
                'uom' => $this->nullableTrim($row['uom'] ?? null),
                'unit_price' => $unitPrice,
                'total_price' => round($qty * $unitPrice, 2),
                'sort_order' => $index,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $materials
     */
    private function syncMaterials(ScheduleFabrikasiRequest $request, array $materials): void
    {
        $request->materials()->delete();

        if ($materials === []) {
            return;
        }

        $request->materials()->createMany($materials);
    }

    /**
     * Bangun atribut ajuan Fabrikasi dengan kalkulasi server-side:
     * - total_price = SUM(materials.total_price) bila ada rincian material, else qty * price
     * - scope_of_work dikunci bila ajuan dari portal user atau dalam mode evaluasi
     * - drawing_status otomatis 'Sudah Diunggah' / 'Belum Diunggah'
     * - bom_status otomatis NO jika Batal atau qty > qty_bom.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $materials
     * @return array<string, mixed>
     */
    private function buildRequestAttributes(
        array $data,
        array $materials,
        User $user,
        ?ScheduleFabrikasiRequest $existing,
        ?string $storedDrawingPath,
        ?string $storedDrawingOriginalName,
        bool $removeDrawing,
    ): array {
        $isDraft = (bool) ($data['is_draft'] ?? false);
        $status = $isDraft
            ? ScheduleFabrikasiRequest::STATUS_PENDING
            : (string) ($data['status'] ?: ScheduleFabrikasiRequest::STATUS_PENDING);

        $isApproved = ! $isDraft && $status === ScheduleFabrikasiRequest::STATUS_APPROVED;
        $isCancelled = ! $isDraft && $status === ScheduleFabrikasiRequest::STATUS_CANCELLED;

        $qty = array_key_exists('qty', $data) && $data['qty'] !== null ? (float) $data['qty'] : null;
        $price = array_key_exists('price', $data) && $data['price'] !== null ? (float) $data['price'] : 0.0;

        // Total harga otomatis dari SUM rincian material bersarang jika ada; fallback qty * price.
        if ($materials !== []) {
            $materialsTotal = round(array_sum(array_column($materials, 'total_price')), 2);
            $totalPrice = $materialsTotal;
        } else {
            $totalPrice = $qty !== null ? round($qty * $price, 2) : 0.0;
        }

        $qtyBom = array_key_exists('qty_bom', $data) && $data['qty_bom'] !== null ? (float) $data['qty_bom'] : null;
        $uom = $this->nullableTrim($data['uom'] ?? null);
        $uomBom = $this->nullableTrim($data['uom_bom'] ?? null) ?? $uom;

        if ($isApproved) {
            $hasExplicitQtyApproved = array_key_exists('qty_approved', $data) && $data['qty_approved'] !== null;
            $hasExplicitPriceApproved = array_key_exists('price_approved', $data) && $data['price_approved'] !== null;

            $qtyApproved = $hasExplicitQtyApproved ? (float) $data['qty_approved'] : ($qty ?? 0.0);

            if ($materials !== [] && ! $hasExplicitQtyApproved && ! $hasExplicitPriceApproved) {
                $priceApproved = $qtyApproved > 0 ? round($totalPrice / $qtyApproved, 2) : round($price, 2);
                $approvedTotalPrice = $totalPrice;
            } else {
                $priceApproved = $hasExplicitPriceApproved ? round((float) $data['price_approved'], 2) : round($price, 2);
                $approvedTotalPrice = round($qtyApproved * $priceApproved, 2);
            }
        } else {
            $qtyApproved = null;
            $priceApproved = null;
            $approvedTotalPrice = 0.0;
        }

        if ($isCancelled) {
            $bomStatus = ScheduleFabrikasiRequest::BOM_NO;
        } elseif ($qtyBom !== null && $qty !== null) {
            $bomStatus = $qty <= $qtyBom ? ScheduleFabrikasiRequest::BOM_OK : ScheduleFabrikasiRequest::BOM_NO;
        } else {
            $bomStatus = ($data['bom_status'] ?? null) === ScheduleFabrikasiRequest::BOM_NO
                ? ScheduleFabrikasiRequest::BOM_NO
                : ScheduleFabrikasiRequest::BOM_OK;
        }

        // Proteksi read-only Scope Pekerjaan (PDF hal. 107, 110):
        // Saat membuat ajuan baru bebas diisi; saat evaluasi ajuan user_portal atau evaluation_mode aktif, kunci lingkup asli.
        // Pemilik ajuan di portal user tetap dapat memperbarui scope selama ajuan belum dievaluasi.
        $allowOwnerScopeEdit = (bool) ($data['_portal_owner_edit'] ?? false) && $existing?->evaluated_at === null;
        $lockScope = $existing !== null && ! $allowOwnerScopeEdit && (
            $existing->source === ScheduleFabrikasiRequest::SOURCE_USER_PORTAL
            || (bool) ($data['evaluation_mode'] ?? false)
            || $existing->evaluated_at !== null
        );
        $scopeOfWork = $lockScope
            ? $existing->scope_of_work
            : $this->nullableTrim($data['scope_of_work'] ?? null);

        // Status drawing otomatis berdasarkan keberadaan file drawing.
        $effectiveDrawingPath = $storedDrawingPath ?? ($removeDrawing ? null : $existing?->drawing_path);
        $effectiveDrawingName = $storedDrawingPath !== null
            ? $storedDrawingOriginalName
            : ($removeDrawing ? null : $existing?->drawing_original_name);
        $drawingStatus = filled($effectiveDrawingPath)
            ? ScheduleFabrikasiRequest::DRAWING_UPLOADED
            : ScheduleFabrikasiRequest::DRAWING_NOT_UPLOADED;

        $wasEvaluated = ! $isDraft && ($isApproved || $isCancelled);

        return [
            'year' => (int) $data['year'],
            'plant' => trim((string) $data['plant']),
            'plant_section' => $this->nullableTrim($data['plant_section'] ?? null),
            'unit' => trim((string) $data['unit']),
            'work_type' => trim((string) ($data['work_type'] ?: 'Fabrikasi')),
            'executor' => $this->nullableTrim($data['executor'] ?? null),
            'pic_user' => $this->nullableTrim($data['pic_user'] ?? null),
            'pic_phone' => $this->nullableTrim($data['pic_phone'] ?? null),
            'notification' => $this->nullableTrim($data['notification'] ?? null),
            'order_no' => $this->nullableTrim($data['order_no'] ?? null),
            'reservation' => $this->nullableTrim($data['reservation'] ?? null),
            'material_no' => $this->nullableTrim($data['material_no'] ?? null),
            'short_text' => $this->nullableTrim($data['short_text'] ?? null),
            'long_text' => $this->nullableTrim($data['long_text'] ?? null),
            'scope_of_work' => $scopeOfWork,
            'program' => $this->nullableTrim($data['program'] ?? null),
            'equipment_id' => $this->nullableTrim($data['equipment_id'] ?? null),
            'qty_bom' => $qtyBom,
            'uom_bom' => $uomBom,
            'mrp_type' => $this->nullableTrim($data['mrp_type'] ?? null),
            'rif' => $this->nullableTrim($data['rif'] ?? null),
            'mat_group' => $this->nullableTrim($data['mat_group'] ?? null),
            'lifetime' => isset($data['lifetime']) && $data['lifetime'] !== null ? (int) $data['lifetime'] : null,
            'usage_plan' => $this->nullableTrim($data['usage_plan'] ?? null),
            'po_ref' => $this->nullableTrim($data['po_ref'] ?? null),
            'po_date' => $this->nullableTrim($data['po_date'] ?? null),
            'qty' => $qty,
            'uom' => $uom,
            'price' => round($price, 2),
            'total_price' => $totalPrice,
            'drawing_path' => $effectiveDrawingPath,
            'drawing_original_name' => $effectiveDrawingName,
            'drawing_status' => $drawingStatus,
            'stage' => $this->nullableTrim($data['stage'] ?? null),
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
     * @param  Collection<int, ScheduleFabrikasiRequest>  $requests
     * @param  Collection<int, ScheduleFabrikasiBudget>  $budgets
     * @param  array<int, string>  $allPlants
     * @return array<string, mixed>
     */
    private function computeDashboard(
        Collection $requests,
        Collection $budgets,
        array $allPlants,
        string $selectedPlant,
    ): array {
        $activeRequests = $requests->filter(static fn (ScheduleFabrikasiRequest $row) => ! $row->is_draft)->values();

        $planned = round((float) $budgets->sum('amount'), 2);
        $requested = round((float) $activeRequests->sum('total_price'), 2);
        $approved = round((float) $activeRequests->sum('approved_total_price'), 2);
        $cancelled = round((float) $activeRequests
            ->where('status', ScheduleFabrikasiRequest::STATUS_CANCELLED)
            ->sum('total_price'), 2);

        // Fallback persentase seperti Capex: jika planned > 0 -> Disetujui / Rencana Anggaran;
        // jika belum ada pagu (planned == 0) -> Disetujui / Total Ajuan (PDF Fabrikasi 4 tab).
        if ($planned > 0) {
            $approvedPercent = round(($approved / $planned) * 100, 1);
            $percentSource = 'budget';
            $percentLabel = 'Disetujui dari total rencana anggaran';
        } else {
            $approvedPercent = $requested > 0 ? round(($approved / $requested) * 100, 1) : null;
            $percentSource = 'requested';
            $percentLabel = 'Disetujui dari total ajuan (belum ada pagu anggaran)';
        }

        // Ajuan Tiap Pabrik = (Disetujui Pabrik / Ajuan Pabrik) * 100%, dipisah Fabrikasi vs Jasa Fabrikasi & gabungan.
        $targetPlants = $selectedPlant !== '' ? [$selectedPlant] : $allPlants;
        $buildPlantRows = static function (Collection $subset) use ($targetPlants): array {
            $rows = [];
            foreach ($targetPlants as $plantName) {
                $plantRows = $subset->where('plant', $plantName);
                $plantRequested = round((float) $plantRows->sum('total_price'), 2);
                $plantApproved = round((float) $plantRows->sum('approved_total_price'), 2);
                $rows[] = [
                    'plant' => $plantName,
                    'requested' => $plantRequested,
                    'approved' => $plantApproved,
                    'percent' => $plantRequested > 0 ? round(($plantApproved / $plantRequested) * 100, 1) : null,
                ];
            }

            return $rows;
        };

        $plantsAll = $buildPlantRows($activeRequests);
        $plantsFabrikasi = $buildPlantRows($activeRequests->where('work_type', 'Fabrikasi'));
        $plantsJasa = $buildPlantRows($activeRequests->where('work_type', 'Jasa Fabrikasi'));

        // Ringkasan eksekutor BMS vs PKM (PDF hal. 90 & 96).
        $bmsRows = $activeRequests->where('executor', ScheduleFabrikasiRequest::EXECUTOR_BMS);
        $pkmRows = $activeRequests->where('executor', ScheduleFabrikasiRequest::EXECUTOR_PKM);
        $executors = [
            'BMS' => [
                'count' => $bmsRows->count(),
                'approved_count' => $bmsRows->where('status', ScheduleFabrikasiRequest::STATUS_APPROVED)->count(),
                'requested' => round((float) $bmsRows->sum('total_price'), 2),
                'approved' => round((float) $bmsRows->sum('approved_total_price'), 2),
            ],
            'PKM' => [
                'count' => $pkmRows->count(),
                'approved_count' => $pkmRows->where('status', ScheduleFabrikasiRequest::STATUS_APPROVED)->count(),
                'requested' => round((float) $pkmRows->sum('total_price'), 2),
                'approved' => round((float) $pkmRows->sum('approved_total_price'), 2),
            ],
        ];

        // Tahap pengerjaan fabrikasi (5 tahap).
        $nonCancelled = $activeRequests->where('status', '!=', ScheduleFabrikasiRequest::STATUS_CANCELLED);
        $stageValues = [];
        $stageTotal = 0.0;
        foreach (ScheduleFabrikasiRequest::STAGES as $stageLabel) {
            $value = round((float) $nonCancelled->where('stage', $stageLabel)->sum('total_price'), 2);
            $stageValues[$stageLabel] = $value;
            $stageTotal += $value;
        }
        $stages = [];
        foreach (ScheduleFabrikasiRequest::STAGES as $stageLabel) {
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
            'approved_count' => $activeRequests->where('status', ScheduleFabrikasiRequest::STATUS_APPROVED)->count(),
            'cancelled_count' => $activeRequests->where('status', ScheduleFabrikasiRequest::STATUS_CANCELLED)->count(),
            'pending_count' => $activeRequests->where('status', ScheduleFabrikasiRequest::STATUS_PENDING)->count(),
            'bms_count' => $executors['BMS']['count'],
            'pkm_count' => $executors['PKM']['count'],
            'executors' => $executors,
            'plants' => $plantsAll,
            'plants_fabrikasi' => $plantsFabrikasi,
            'plants_jasa' => $plantsJasa,
            'stages' => $stages,
        ];
    }

    /**
     * Rekap Ajuan Unit Kerja diurutkan dari persentase overrun tertinggi ke terendah.
     *
     * @param  Collection<int, ScheduleFabrikasiRequest>  $requests
     * @param  Collection<int, ScheduleFabrikasiBudget>  $budgets
     * @return array<int, array<string, mixed>>
     */
    private function computeBudgetRecap(Collection $requests, Collection $budgets): array
    {
        $units = [];

        $getEntry = static function (string $plant, string $unit) use (&$units): string {
            $key = $plant.'|'.ScheduleFabrikasiBudget::normalizeUnit($unit);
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
                ScheduleFabrikasiRequest::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
                ScheduleFabrikasiBudget::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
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
                ScheduleFabrikasiRequest::query()->distinct()->pluck('plant')->all(),
                ScheduleFabrikasiBudget::query()->distinct()->pluck('plant')->all(),
            );
            $plants = array_merge($plants, array_map(static fn ($v) => trim((string) $v), $dbPlants));
        }

        return array_values(array_unique(array_filter($plants)));
    }

    /**
     * Gabungan Unit Kerja dari WomsSection::present(), OrganizationSection::active(), dan histori DB.
     *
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
                ScheduleFabrikasiBudget::query()->distinct()->pluck('unit')->all(),
                ScheduleFabrikasiRequest::query()->distinct()->pluck('unit')->all(),
            );
        }

        $deduped = [];
        foreach ($units as $unit) {
            $trimmed = trim((string) $unit);
            if ($trimmed === '') {
                continue;
            }
            $key = ScheduleFabrikasiBudget::normalizeUnit($trimmed);
            if (! isset($deduped[$key])) {
                $deduped[$key] = $trimmed;
            }
        }

        $list = array_values($deduped);
        natcasesort($list);

        return array_values($list);
    }

    /**
     * Katalog equipment dari MasterDataRecord untuk autocomplete ID Equipment BOM.
     *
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
     * Katalog material dari histori schedule_fabrikasi_requests & schedule_fabrikasi_materials.
     *
     * @return array<int, array<string, string>>
     */
    private function materialCatalog(): array
    {
        $rows = ScheduleFabrikasiRequest::query()
            ->whereNotNull('material_no')
            ->where('material_no', '!=', '')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(400)
            ->get(['material_no', 'short_text', 'long_text', 'uom', 'mat_group', 'mrp_type']);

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
                'mat_group' => (string) ($row->mat_group ?? ''),
                'mrp_type' => (string) ($row->mrp_type ?? ''),
            ];
        }

        return $catalog;
    }

    /**
     * Hitung jumlah catatan per referensi secara massal untuk menghindari N+1 query.
     *
     * @param  array<int, int>  $requestIds
     * @param  array<int, int>  $budgetIds
     * @return array{request: array<int, int>, budget: array<int, int>}
     */
    private function noteCounts(array $requestIds, array $budgetIds): array
    {
        $counts = ['request' => [], 'budget' => []];

        if ($requestIds !== []) {
            $counts['request'] = ScheduleFabrikasiNote::query()
                ->selectRaw('reference_id, COUNT(*) as total')
                ->where('scope', ScheduleFabrikasiNote::SCOPE_REQUEST)
                ->whereIn('reference_id', $requestIds)
                ->groupBy('reference_id')
                ->pluck('total', 'reference_id')
                ->map(static fn ($total) => (int) $total)
                ->all();
        }

        if ($budgetIds !== []) {
            $counts['budget'] = ScheduleFabrikasiNote::query()
                ->selectRaw('reference_id, COUNT(*) as total')
                ->where('scope', ScheduleFabrikasiNote::SCOPE_BUDGET)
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
    private function storeDrawingFile(UploadedFile $file, int $year): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $originalName = $this->sanitizeDownloadFilename($file->getClientOriginalName() ?: "drawing.{$extension}");
        $directory = sprintf('schedule/fabrikasi/drawings/%d', $year);
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $filename, self::DRAWING_DISK);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Gagal menyimpan file drawing/gambar kerja ke penyimpanan.');
        }

        return [$storedPath, $originalName];
    }

    private function sanitizeDownloadFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $cleaned = preg_replace('/[^\w.\-\s()]+/u', '_', $base) ?? 'drawing';
        $cleaned = trim($cleaned);

        return $cleaned !== '' ? Str::limit($cleaned, 180, '') : 'drawing';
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
            'data' => $url('admin.schedule.fabrikasi.data'),
            'requestsStore' => $url('admin.schedule.fabrikasi.requests.store'),
            'requestsBase' => rtrim($url('admin.schedule.fabrikasi.requests.store'), '/'),
            'budgetsStore' => $url('admin.schedule.fabrikasi.budgets.store'),
            'budgetsBase' => rtrim($url('admin.schedule.fabrikasi.budgets.store'), '/'),
            'notesIndex' => $url('admin.schedule.fabrikasi.notes.index'),
            'notesStore' => $url('admin.schedule.fabrikasi.notes.store'),
            'notesBase' => rtrim($url('admin.schedule.fabrikasi.notes.store'), '/'),
            'exportExcel' => $url('admin.schedule.fabrikasi.export.excel'),
            'exportPdf' => $url('admin.schedule.fabrikasi.export.pdf'),
        ];
    }
}
