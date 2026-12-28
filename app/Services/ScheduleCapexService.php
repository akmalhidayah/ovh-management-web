<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleCapexBudget;
use App\Models\ScheduleCapexNote;
use App\Models\ScheduleCapexRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\Schedule\Capex\Access;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ScheduleCapexService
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
     * State bootstrap & filter untuk UI Rencana Kerja Capex (bersih tanpa data dummy).
     *
     * @return array<string, mixed>
     */
    public function state(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        $tablesReady = Schema::hasTable('schedule_capex_requests')
            && Schema::hasTable('schedule_capex_budgets')
            && Schema::hasTable('schedule_capex_notes');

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
                'processes' => ScheduleCapexRequest::PROCUREMENT_PROCESSES,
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

        $requestModels = ScheduleCapexRequest::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $budgetModels = ScheduleCapexBudget::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderBy('plant')
            ->orderBy('unit')
            ->get();

        $importantNotes = ScheduleCapexNote::query()
            ->where('scope', ScheduleCapexNote::SCOPE_IMPORTANT)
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
            'processes' => ScheduleCapexRequest::PROCUREMENT_PROCESSES,
            'units' => $this->availableUnits(true),
            'equipmentCatalog' => $this->equipmentCatalog(),
            'materialCatalog' => $this->materialCatalog(),
            'rows' => $requestModels->map(
                fn (ScheduleCapexRequest $row) => $this->presentRequest($row, (int) ($noteCounts['request'][$row->id] ?? 0))
            )->values()->all(),
            'budgets' => $budgetModels->map(
                fn (ScheduleCapexBudget $budget) => $this->presentBudget($budget, (int) ($noteCounts['budget'][$budget->id] ?? 0))
            )->values()->all(),
            'importantNotes' => $importantNotes->map(
                fn (ScheduleCapexNote $note) => $this->presentNote($note)
            )->values()->all(),
            'dashboard' => $this->computeDashboard($requestModels, $budgetModels, $plants, $selectedPlant),
            'budgetRecap' => $this->computeBudgetRecap($requestModels, $budgetModels),
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * Daftar ajuan capex terfilter untuk ekspor Excel/PDF.
     *
     * @return Collection<int, ScheduleCapexRequest>
     */
    public function filteredRequests(string $tab, int $year, ?string $plant = null, ?string $search = null): Collection
    {
        $query = ScheduleCapexRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)));

        if ($tab === 'disetujui') {
            $query->where('is_draft', false)->where('status', ScheduleCapexRequest::STATUS_APPROVED);
        } elseif ($tab === 'dibatalkan') {
            $query->where('is_draft', false)->where('status', ScheduleCapexRequest::STATUS_CANCELLED);
        }

        $query->when(filled($search), function ($q) use ($search): void {
            $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
            $q->where(function ($sub) use ($term): void {
                $sub->where('unit', 'like', $term)
                    ->orWhere('plant', 'like', $term)
                    ->orWhere('project', 'like', $term)
                    ->orWhere('short_text', 'like', $term)
                    ->orWhere('material_no', 'like', $term)
                    ->orWhere('mrp_type', 'like', $term)
                    ->orWhere('rif', 'like', $term)
                    ->orWhere('process', 'like', $term)
                    ->orWhere('status', 'like', $term);
            });
        });

        return $query->orderByDesc('updated_at')->orderByDesc('id')->get();
    }

    /**
     * Daftar pagu anggaran mentah untuk ekspor kelola anggaran.
     *
     * @return Collection<int, ScheduleCapexBudget>
     */
    public function filteredBudgets(int $year, ?string $plant = null, ?string $search = null): Collection
    {
        return ScheduleCapexBudget::query()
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
        $requests = ScheduleCapexRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->get();

        $budgets = ScheduleCapexBudget::query()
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

    /**
     * Simpan satu atau lebih item ajuan Capex secara atomik dalam satu transaksi DB.
     *
     * @return Collection<int, ScheduleCapexRequest>
     */
    public function createRequests(User $user, array $data, ?UploadedFile $drawing = null): Collection
    {
        $storedPath = null;
        $storedOriginalName = null;

        if ($drawing !== null) {
            [$storedPath, $storedOriginalName] = $this->storeDrawingFile($drawing, (int) $data['year']);
        }

        try {
            return DB::transaction(function () use ($user, $data, $storedPath, $storedOriginalName): Collection {
                $items = (array) ($data['items'] ?? []);
                $isSingle = count($items) === 1;
                $created = collect();

                foreach ($items as $item) {
                    $attributes = $this->buildRequestAttributes($data, $item, $isSingle, $user, null);
                    $attributes['source'] = $data['source'] ?? ScheduleCapexRequest::SOURCE_ADMIN;
                    $attributes['created_by'] = $user->id;
                    $attributes['updated_by'] = $user->id;

                    if ($storedPath !== null) {
                        $attributes['drawing_path'] = $storedPath;
                        $attributes['drawing_original_name'] = $storedOriginalName;
                    }

                    $created->push(ScheduleCapexRequest::query()->create($attributes));
                }

                return $created;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(self::DRAWING_DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }

    /**
     * Perbarui ajuan Capex; bila modal mengirim multi-item (>1 baris), baris pertama
     * memperbarui record aktif dan baris ke-2 dst. dibuat sebagai record baru dalam 1 transaksi atomik.
     *
     * @return Collection<int, ScheduleCapexRequest>
     */
    public function updateRequest(
        User $user,
        ScheduleCapexRequest $request,
        array $data,
        ?UploadedFile $drawing = null,
    ): Collection {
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
            ): Collection {
                $items = (array) ($data['items'] ?? []);
                $isSingle = count($items) === 1;
                $results = collect();

                $firstItem = $items[0] ?? [];
                $firstAttributes = $this->buildRequestAttributes($data, $firstItem, $isSingle, $user, $request);
                $firstAttributes['updated_by'] = $user->id;

                if ($storedPath !== null) {
                    $firstAttributes['drawing_path'] = $storedPath;
                    $firstAttributes['drawing_original_name'] = $storedOriginalName;
                } elseif ($removeDrawing) {
                    $firstAttributes['drawing_path'] = null;
                    $firstAttributes['drawing_original_name'] = null;
                }

                $request->fill($firstAttributes);
                $request->save();
                $primary = $request->fresh();
                $results->push($primary);

                foreach (array_slice($items, 1) as $extraItem) {
                    $extraAttributes = $this->buildRequestAttributes($data, $extraItem, false, $user, null);
                    $extraAttributes['source'] = $data['source'] ?? $request->source ?? ScheduleCapexRequest::SOURCE_ADMIN;
                    $extraAttributes['created_by'] = $user->id;
                    $extraAttributes['updated_by'] = $user->id;

                    if ($storedPath !== null) {
                        $extraAttributes['drawing_path'] = $storedPath;
                        $extraAttributes['drawing_original_name'] = $storedOriginalName;
                    } elseif (! $removeDrawing && $primary->drawing_path) {
                        $extraAttributes['drawing_path'] = $primary->drawing_path;
                        $extraAttributes['drawing_original_name'] = $primary->drawing_original_name;
                    }

                    $results->push(ScheduleCapexRequest::query()->create($extraAttributes));
                }

                if ($oldDrawingPath && ($storedPath !== null || $removeDrawing) && $oldDrawingPath !== $storedPath) {
                    $stillReferenced = ScheduleCapexRequest::query()
                        ->where('drawing_path', $oldDrawingPath)
                        ->exists();

                    if (! $stillReferenced) {
                        DB::afterCommit(static function () use ($oldDrawingPath): void {
                            Storage::disk(self::DRAWING_DISK)->delete($oldDrawingPath);
                        });
                    }
                }

                return $results;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(self::DRAWING_DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function deleteRequest(ScheduleCapexRequest $request): void
    {
        $drawingPath = $request->drawing_path;

        DB::transaction(function () use ($request, $drawingPath): void {
            ScheduleCapexNote::query()
                ->where('scope', ScheduleCapexNote::SCOPE_REQUEST)
                ->where('reference_id', $request->id)
                ->delete();

            $request->delete();

            if ($drawingPath) {
                $stillReferenced = ScheduleCapexRequest::query()
                    ->where('drawing_path', $drawingPath)
                    ->exists();

                if (! $stillReferenced) {
                    DB::afterCommit(static function () use ($drawingPath): void {
                        Storage::disk(self::DRAWING_DISK)->delete($drawingPath);
                    });
                }
            }
        });
    }

    /**
     * Validasi dan kembalikan path file drawing yang aman untuk diunduh/pratinjau.
     *
     * @return array{path: string, filename: string, mime: string}
     */
    public function resolveDrawing(ScheduleCapexRequest $request): array
    {
        $relativePath = (string) $request->drawing_path;
        if ($relativePath === '' || str_contains($relativePath, '..') || ! str_starts_with($relativePath, 'schedule/capex/drawings/')) {
            throw new NotFoundHttpException('File drawing/foto tidak ditemukan.');
        }

        $disk = Storage::disk(self::DRAWING_DISK);
        if (! $disk->exists($relativePath)) {
            throw new NotFoundHttpException('File drawing/foto tidak tersedia di penyimpanan.');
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

    public function createBudget(User $user, array $data): ScheduleCapexBudget
    {
        return DB::transaction(function () use ($user, $data): ScheduleCapexBudget {
            return ScheduleCapexBudget::query()->create([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleCapexBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateBudget(User $user, ScheduleCapexBudget $budget, array $data): ScheduleCapexBudget
    {
        return DB::transaction(function () use ($user, $budget, $data): ScheduleCapexBudget {
            $budget->fill([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleCapexBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'updated_by' => $user->id,
            ]);
            $budget->save();

            return $budget->fresh();
        });
    }

    public function deleteBudget(ScheduleCapexBudget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            ScheduleCapexNote::query()
                ->where('scope', ScheduleCapexNote::SCOPE_BUDGET)
                ->where('reference_id', $budget->id)
                ->delete();

            $budget->delete();
        });
    }

    /**
     * @return Collection<int, ScheduleCapexNote>
     */
    public function queryNotes(string $scope, ?int $referenceId = null, ?string $search = null): Collection
    {
        return ScheduleCapexNote::query()
            ->where('scope', $scope)
            ->when(
                $scope === ScheduleCapexNote::SCOPE_IMPORTANT,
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
            ->map(fn (ScheduleCapexNote $note) => $this->presentNote($note))
            ->values()
            ->all();
    }

    public function createNote(User $user, array $data): ScheduleCapexNote
    {
        return DB::transaction(function () use ($user, $data): ScheduleCapexNote {
            $scope = (string) $data['scope'];

            return ScheduleCapexNote::query()->create([
                'scope' => $scope,
                'reference_id' => $scope === ScheduleCapexNote::SCOPE_IMPORTANT ? null : (int) $data['reference_id'],
                'note_date' => $data['note_date'],
                'status' => $data['status'],
                'content' => trim((string) $data['content']),
                'is_draft' => (bool) ($data['is_draft'] ?? false),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateNote(User $user, ScheduleCapexNote $note, array $data): ScheduleCapexNote
    {
        return DB::transaction(function () use ($user, $note, $data): ScheduleCapexNote {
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

    public function deleteNote(ScheduleCapexNote $note): void
    {
        DB::transaction(static function () use ($note): void {
            $note->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function presentRequest(ScheduleCapexRequest $row, ?int $notesCount = null): array
    {
        $hasDrawing = filled($row->drawing_path);

        return [
            'id' => $row->id,
            'year' => $row->year,
            'plant' => $row->plant,
            'plant_section' => $row->plant_section ?? '',
            'unit' => $row->unit,
            'project' => $row->project ?? '',
            'functional_location' => $row->functional_location ?? '',
            'equipment_id' => $row->equipment_id ?? '',
            'qty_bom' => $row->qty_bom,
            'uom_bom' => $row->uom_bom ?? '',
            'mrp_type' => $row->mrp_type ?? '',
            'lifetime' => $row->lifetime,
            'usage_plan' => $row->usage_plan ?? '',
            'notification' => $row->notification ?? '',
            'order' => $row->order_no ?? '',
            'order_no' => $row->order_no ?? '',
            'reservation' => $row->reservation ?? '',
            'material_no' => $row->material_no ?? '',
            'short_text' => $row->short_text ?? '',
            'long_text' => $row->long_text ?? '',
            'qty' => $row->qty,
            'uom' => $row->uom ?? '',
            'mat_group' => $row->mat_group ?? '',
            'delivery' => $row->delivery,
            'warranty' => $row->warranty,
            'warranty_type' => $row->warranty_type ?? '',
            'coo' => $row->coo ?? '',
            'drawing' => $hasDrawing ? ($row->drawing_original_name ?: basename((string) $row->drawing_path)) : '',
            'drawing_url' => $hasDrawing && Route::has('admin.schedule.capex.requests.drawing')
                ? route('admin.schedule.capex.requests.drawing', $row->id)
                : null,
            'po_ref' => $row->po_ref ?? '',
            'po_date' => $row->po_date?->format('Y-m-d') ?? '',
            'price' => $row->price,
            'total_price' => $row->total_price,
            'link' => $row->link ?? '',
            'pic' => $row->pic ?? '',
            'bom_status' => $row->bom_status,
            'rif' => $row->rif ?? '',
            'qty_approved' => $row->qty_approved,
            'price_approved' => $row->price_approved,
            'approved_total_price' => $row->approved_total_price,
            'status' => $row->status,
            'process' => $row->process ?? '',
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
    public function presentBudget(ScheduleCapexBudget $budget, ?int $notesCount = null): array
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
    public function presentNote(ScheduleCapexNote $note): array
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
     * Bangun atribut ajuan Capex per baris item dengan auto-compute total_price, approved_total_price, dan bom_status.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function buildRequestAttributes(
        array $data,
        array $item,
        bool $isSingle,
        User $user,
        ?ScheduleCapexRequest $existing,
    ): array {
        $isDraft = (bool) ($data['is_draft'] ?? false);
        $status = $isDraft
            ? ScheduleCapexRequest::STATUS_PENDING
            : (string) ($data['status'] ?: ScheduleCapexRequest::STATUS_PENDING);

        $isApproved = ! $isDraft && $status === ScheduleCapexRequest::STATUS_APPROVED;
        $isCancelled = ! $isDraft && $status === ScheduleCapexRequest::STATUS_CANCELLED;

        $qty = array_key_exists('qty', $item) && $item['qty'] !== null ? (float) $item['qty'] : null;
        $price = array_key_exists('price', $item) && $item['price'] !== null ? (float) $item['price'] : 0.0;
        $totalPrice = $qty !== null ? round($qty * $price, 2) : 0.0;

        $qtyBom = array_key_exists('qty_bom', $data) && $data['qty_bom'] !== null ? (float) $data['qty_bom'] : null;
        $uom = $this->nullableTrim($item['uom'] ?? null);
        $uomBom = $this->nullableTrim($data['uom_bom'] ?? null) ?? $uom;

        if ($isApproved) {
            $qtyApproved = $isSingle && array_key_exists('qty_approved', $data) && $data['qty_approved'] !== null
                ? (float) $data['qty_approved']
                : (isset($item['qty_approved']) && $item['qty_approved'] !== null ? (float) $item['qty_approved'] : ($qty ?? 0.0));
            $priceApproved = $isSingle && array_key_exists('price_approved', $data) && $data['price_approved'] !== null
                ? round((float) $data['price_approved'], 2)
                : (isset($item['price_approved']) && $item['price_approved'] !== null ? round((float) $item['price_approved'], 2) : round($price, 2));
            $approvedTotalPrice = round($qtyApproved * $priceApproved, 2);
        } else {
            $qtyApproved = null;
            $priceApproved = null;
            $approvedTotalPrice = 0.0;
        }

        // Auto-compute status BOM: NO jika Batal atau qty > qty_bom; OK jika qty <= qty_bom.
        if ($isCancelled) {
            $bomStatus = ScheduleCapexRequest::BOM_NO;
        } elseif ($qtyBom !== null && $qty !== null) {
            $bomStatus = $qty <= $qtyBom ? ScheduleCapexRequest::BOM_OK : ScheduleCapexRequest::BOM_NO;
        } else {
            $bomStatus = ($data['bom_status'] ?? null) === ScheduleCapexRequest::BOM_NO
                ? ScheduleCapexRequest::BOM_NO
                : ScheduleCapexRequest::BOM_OK;
        }

        $process = match (true) {
            $isApproved => $this->nullableTrim($data['process'] ?? null) ?? '',
            $isCancelled => ScheduleCapexRequest::PROCESS_CANCELLED,
            default => '',
        };

        $wasEvaluated = ! $isDraft && ($isApproved || $isCancelled);

        return [
            'year' => (int) $data['year'],
            'plant' => trim((string) $data['plant']),
            'plant_section' => $this->nullableTrim($data['plant_section'] ?? null),
            'unit' => trim((string) $data['unit']),
            'project' => $this->nullableTrim($data['project'] ?? null),
            'functional_location' => $this->nullableTrim($data['functional_location'] ?? null),
            'equipment_id' => $this->nullableTrim($data['equipment_id'] ?? null),
            'qty_bom' => $qtyBom,
            'uom_bom' => $uomBom,
            'mrp_type' => $this->nullableTrim($data['mrp_type'] ?? null),
            'lifetime' => isset($data['lifetime']) && $data['lifetime'] !== null ? (int) $data['lifetime'] : null,
            'usage_plan' => $this->nullableTrim($data['usage_plan'] ?? null),
            'notification' => $this->nullableTrim($data['notification'] ?? null),
            'order_no' => $this->nullableTrim($data['order_no'] ?? null),
            'reservation' => $this->nullableTrim($data['reservation'] ?? null),
            'material_no' => $this->nullableTrim($item['material_no'] ?? null),
            'short_text' => $this->nullableTrim($item['short_text'] ?? null),
            'long_text' => $this->nullableTrim($data['long_text'] ?? null),
            'qty' => $qty,
            'uom' => $uom,
            'mat_group' => $this->nullableTrim($data['mat_group'] ?? null),
            'delivery' => isset($data['delivery']) && $data['delivery'] !== null ? (int) $data['delivery'] : null,
            'warranty' => isset($data['warranty']) && $data['warranty'] !== null ? (int) $data['warranty'] : null,
            'warranty_type' => $this->nullableTrim($data['warranty_type'] ?? null),
            'coo' => $this->nullableTrim($data['coo'] ?? null),
            'po_ref' => $this->nullableTrim($data['po_ref'] ?? null),
            'po_date' => $this->nullableTrim($data['po_date'] ?? null),
            'price' => round($price, 2),
            'total_price' => $totalPrice,
            'link' => $this->nullableTrim($data['link'] ?? null),
            'pic' => $this->nullableTrim($data['pic'] ?? null),
            'bom_status' => $bomStatus,
            'rif' => $this->nullableTrim($data['rif'] ?? null),
            'qty_approved' => $qtyApproved,
            'price_approved' => $priceApproved,
            'approved_total_price' => $approvedTotalPrice,
            'status' => $status,
            'process' => $process,
            'evaluation_note' => $this->nullableTrim($data['evaluation_note'] ?? null),
            'is_draft' => $isDraft,
            'submitted_by_name' => $this->nullableTrim($data['submitted_by_name'] ?? ($existing?->submitted_by_name)),
            'evaluated_by' => $wasEvaluated ? $user->id : $existing?->evaluated_by,
            'evaluated_at' => $wasEvaluated ? now() : $existing?->evaluated_at,
        ];
    }

    /**
     * @param  Collection<int, ScheduleCapexRequest>  $requests
     * @param  Collection<int, ScheduleCapexBudget>  $budgets
     * @param  array<int, string>  $allPlants
     * @return array<string, mixed>
     */
    private function computeDashboard(
        Collection $requests,
        Collection $budgets,
        array $allPlants,
        string $selectedPlant,
    ): array {
        $activeRequests = $requests->filter(static fn (ScheduleCapexRequest $row) => ! $row->is_draft)->values();

        $planned = round((float) $budgets->sum('amount'), 2);
        $requested = round((float) $activeRequests->sum('total_price'), 2);
        $approved = round((float) $activeRequests->sum('approved_total_price'), 2);
        $cancelled = round((float) $activeRequests
            ->where('status', ScheduleCapexRequest::STATUS_CANCELLED)
            ->sum('total_price'), 2);

        // Penyelarasan PDF hal. 66-85 vs UI 5 Tab:
        // Jika ada pagu anggaran (planned > 0) -> Disetujui / Rencana Anggaran * 100%.
        // Jika belum ada pagu (planned == 0) -> fallback ke rumus PDF: Disetujui / Total Ajuan * 100%.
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

        return [
            'planned' => $planned,
            'requested' => $requested,
            'approved' => $approved,
            'cancelled' => $cancelled,
            'approved_percent' => $approvedPercent,
            'percent_source' => $percentSource,
            'percent_label' => $percentLabel,
            'items_count' => $activeRequests->count(),
            'approved_count' => $activeRequests->where('status', ScheduleCapexRequest::STATUS_APPROVED)->count(),
            'cancelled_count' => $activeRequests->where('status', ScheduleCapexRequest::STATUS_CANCELLED)->count(),
            'pending_count' => $activeRequests->where('status', ScheduleCapexRequest::STATUS_PENDING)->count(),
            'plants' => $plantBreakdown,
        ];
    }

    /**
     * Rekap Ajuan Unit Kerja diurutkan dari persentase overrun tertinggi ke terendah.
     *
     * @param  Collection<int, ScheduleCapexRequest>  $requests
     * @param  Collection<int, ScheduleCapexBudget>  $budgets
     * @return array<int, array<string, mixed>>
     */
    private function computeBudgetRecap(Collection $requests, Collection $budgets): array
    {
        $units = [];

        $getEntry = static function (string $plant, string $unit) use (&$units): string {
            $key = $plant.'|'.ScheduleCapexBudget::normalizeUnit($unit);
            if (! isset($units[$key])) {
                $units[$key] = [
                    'unit' => $unit,
                    'plant' => $plant,
                    'planned' => 0.0,
                    'requested' => 0.0,
                    'approved' => 0.0,
                    'approved_items' => 0,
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
            if ($request->status === ScheduleCapexRequest::STATUS_APPROVED) {
                $units[$key]['approved_items']++;
            }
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
                'approved_items' => $entry['approved_items'],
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
                ScheduleCapexRequest::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
                ScheduleCapexBudget::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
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
                ScheduleCapexRequest::query()->distinct()->pluck('plant')->all(),
                ScheduleCapexBudget::query()->distinct()->pluck('plant')->all(),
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
                ScheduleCapexBudget::query()->distinct()->pluck('unit')->all(),
                ScheduleCapexRequest::query()->distinct()->pluck('unit')->all(),
            );
        }

        $deduped = [];
        foreach ($units as $unit) {
            $trimmed = trim((string) $unit);
            if ($trimmed === '') {
                continue;
            }
            $key = ScheduleCapexBudget::normalizeUnit($trimmed);
            if (! isset($deduped[$key])) {
                $deduped[$key] = $trimmed;
            }
        }

        $list = array_values($deduped);
        natcasesort($list);

        return array_values($list);
    }

    /**
     * Katalog equipment dari MasterDataRecord untuk autocomplete ID Equipment & Functional Location.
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
     * Katalog material dari histori schedule_capex_requests untuk autocomplete No. Material.
     *
     * @return array<int, array<string, string>>
     */
    private function materialCatalog(): array
    {
        $rows = ScheduleCapexRequest::query()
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
            $counts['request'] = ScheduleCapexNote::query()
                ->selectRaw('reference_id, COUNT(*) as total')
                ->where('scope', ScheduleCapexNote::SCOPE_REQUEST)
                ->whereIn('reference_id', $requestIds)
                ->groupBy('reference_id')
                ->pluck('total', 'reference_id')
                ->map(static fn ($total) => (int) $total)
                ->all();
        }

        if ($budgetIds !== []) {
            $counts['budget'] = ScheduleCapexNote::query()
                ->selectRaw('reference_id, COUNT(*) as total')
                ->where('scope', ScheduleCapexNote::SCOPE_BUDGET)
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
        $directory = sprintf('schedule/capex/drawings/%d', $year);
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $filename, self::DRAWING_DISK);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Gagal menyimpan file drawing/foto ke penyimpanan.');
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
            'data' => $url('admin.schedule.capex.data'),
            'requestsStore' => $url('admin.schedule.capex.requests.store'),
            'requestsBase' => rtrim($url('admin.schedule.capex.requests.store'), '/'),
            'budgetsStore' => $url('admin.schedule.capex.budgets.store'),
            'budgetsBase' => rtrim($url('admin.schedule.capex.budgets.store'), '/'),
            'notesIndex' => $url('admin.schedule.capex.notes.index'),
            'notesStore' => $url('admin.schedule.capex.notes.store'),
            'notesBase' => rtrim($url('admin.schedule.capex.notes.store'), '/'),
            'exportExcel' => $url('admin.schedule.capex.export.excel'),
            'exportPdf' => $url('admin.schedule.capex.export.pdf'),
        ];
    }
}
