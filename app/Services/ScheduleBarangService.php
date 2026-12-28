<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleBarangBudget;
use App\Models\ScheduleBarangNote;
use App\Models\ScheduleBarangRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\Schedule\Barang\Access;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ScheduleBarangService
{
    public const DEFAULT_PLANTS = [
        'Tonasa 2',
        'Tonasa 3',
        'Tonasa 4',
        'Tonasa 5',
        'Tonasa 2/3',
        'Power Plant',
        'Packing Plant',
    ];

    public const DRAWING_DISK = 'local';

    /**
     * State bootstrap & filter untuk UI Rencana Kerja Barang (bersih tanpa data dummy).
     *
     * @return array<string, mixed>
     */
    public function state(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        $tablesReady = Schema::hasTable('schedule_barang_requests')
            && Schema::hasTable('schedule_barang_budgets')
            && Schema::hasTable('schedule_barang_notes');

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
                'stages' => ScheduleBarangRequest::STAGES,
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

        $requestModels = ScheduleBarangRequest::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $budgetModels = ScheduleBarangBudget::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderBy('plant')
            ->orderBy('unit')
            ->get();

        $importantNotes = ScheduleBarangNote::query()
            ->where('scope', ScheduleBarangNote::SCOPE_IMPORTANT)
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
            'stages' => ScheduleBarangRequest::STAGES,
            'units' => $this->availableUnits(true),
            'equipmentCatalog' => $this->equipmentCatalog(),
            'materialCatalog' => $this->materialCatalog(),
            'rows' => $requestModels->map(
                fn (ScheduleBarangRequest $row) => $this->presentRequest($row, (int) ($noteCounts['request'][$row->id] ?? 0))
            )->values()->all(),
            'budgets' => $budgetModels->map(
                fn (ScheduleBarangBudget $budget) => $this->presentBudget($budget, (int) ($noteCounts['budget'][$budget->id] ?? 0))
            )->values()->all(),
            'importantNotes' => $importantNotes->map(
                fn (ScheduleBarangNote $note) => $this->presentNote($note)
            )->values()->all(),
            'dashboard' => $this->computeDashboard($requestModels, $budgetModels, $plants, $selectedPlant),
            'budgetRecap' => $this->computeBudgetRecap($requestModels, $budgetModels),
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * Daftar ajuan terfilter untuk ekspor Excel/PDF.
     *
     * @return Collection<int, ScheduleBarangRequest>
     */
    public function filteredRequests(string $tab, int $year, ?string $plant = null, ?string $search = null): Collection
    {
        $statusFilter = match ($tab) {
            'disetujui' => ScheduleBarangRequest::STATUS_APPROVED,
            'dibatalkan' => ScheduleBarangRequest::STATUS_CANCELLED,
            default => null,
        };

        $query = ScheduleBarangRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->when($statusFilter !== null, function ($q) use ($statusFilter): void {
                $q->where('is_draft', false)->where('status', $statusFilter);
            })
            ->when(filled($search), function ($q) use ($search): void {
                $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('unit', 'like', $term)
                        ->orWhere('plant', 'like', $term)
                        ->orWhere('short_text', 'like', $term)
                        ->orWhere('material_no', 'like', $term)
                        ->orWhere('program', 'like', $term)
                        ->orWhere('status', 'like', $term)
                        ->orWhere('stage', 'like', $term);
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        return $query->get();
    }

    /**
     * Daftar pagu anggaran mentah untuk ekspor manager anggaran.
     *
     * @return Collection<int, ScheduleBarangBudget>
     */
    public function filteredBudgets(int $year, ?string $plant = null, ?string $search = null): Collection
    {
        return ScheduleBarangBudget::query()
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
     * Rekap anggaran unit kerja terurut dari overrun tertinggi ke terendah (untuk ekspor & dashboard).
     *
     * @return array<int, array<string, mixed>>
     */
    public function filteredBudgetRecap(int $year, ?string $plant = null, ?string $search = null): array
    {
        $requests = ScheduleBarangRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->get();

        $budgets = ScheduleBarangBudget::query()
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

    public function createRequest(User $user, array $data, ?UploadedFile $drawing = null): ScheduleBarangRequest
    {
        $storedPath = null;
        $storedOriginalName = null;

        if ($drawing !== null) {
            [$storedPath, $storedOriginalName] = $this->storeDrawingFile($drawing, (int) $data['year']);
        }

        try {
            return DB::transaction(function () use ($user, $data, $storedPath, $storedOriginalName): ScheduleBarangRequest {
                $attributes = $this->buildRequestAttributes($data, $user, null);
                $attributes['source'] = $data['source'] ?? ScheduleBarangRequest::SOURCE_ADMIN;
                $attributes['created_by'] = $user->id;
                $attributes['updated_by'] = $user->id;

                if ($storedPath !== null) {
                    $attributes['drawing_path'] = $storedPath;
                    $attributes['drawing_original_name'] = $storedOriginalName;
                }

                return ScheduleBarangRequest::query()->create($attributes);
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
        ScheduleBarangRequest $request,
        array $data,
        ?UploadedFile $drawing = null,
    ): ScheduleBarangRequest {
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
            ): ScheduleBarangRequest {
                $attributes = $this->buildRequestAttributes($data, $user, $request);
                $attributes['updated_by'] = $user->id;

                if ($storedPath !== null) {
                    $attributes['drawing_path'] = $storedPath;
                    $attributes['drawing_original_name'] = $storedOriginalName;
                } elseif ($removeDrawing) {
                    $attributes['drawing_path'] = null;
                    $attributes['drawing_original_name'] = null;
                }

                $request->fill($attributes);
                $request->save();

                if ($oldDrawingPath && ($storedPath !== null || $removeDrawing) && $oldDrawingPath !== $storedPath) {
                    DB::afterCommit(static function () use ($oldDrawingPath): void {
                        Storage::disk(self::DRAWING_DISK)->delete($oldDrawingPath);
                    });
                }

                return $request->fresh();
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(self::DRAWING_DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function deleteRequest(ScheduleBarangRequest $request): void
    {
        $drawingPath = $request->drawing_path;

        DB::transaction(function () use ($request, $drawingPath): void {
            ScheduleBarangNote::query()
                ->where('scope', ScheduleBarangNote::SCOPE_REQUEST)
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
    public function resolveDrawing(ScheduleBarangRequest $request): array
    {
        $relativePath = (string) $request->drawing_path;
        if ($relativePath === '' || str_contains($relativePath, '..') || ! str_starts_with($relativePath, 'schedule/barang/drawings/')) {
            throw new NotFoundHttpException('File gambar/drawing tidak ditemukan.');
        }

        $disk = Storage::disk(self::DRAWING_DISK);
        if (! $disk->exists($relativePath)) {
            throw new NotFoundHttpException('File gambar/drawing tidak tersedia di penyimpanan.');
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

    public function createBudget(User $user, array $data): ScheduleBarangBudget
    {
        return DB::transaction(function () use ($user, $data): ScheduleBarangBudget {
            return ScheduleBarangBudget::query()->create([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleBarangBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateBudget(User $user, ScheduleBarangBudget $budget, array $data): ScheduleBarangBudget
    {
        return DB::transaction(function () use ($user, $budget, $data): ScheduleBarangBudget {
            $budget->fill([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleBarangBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'updated_by' => $user->id,
            ]);
            $budget->save();

            return $budget->fresh();
        });
    }

    public function deleteBudget(ScheduleBarangBudget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            ScheduleBarangNote::query()
                ->where('scope', ScheduleBarangNote::SCOPE_BUDGET)
                ->where('reference_id', $budget->id)
                ->delete();

            $budget->delete();
        });
    }

    /**
     * @return Collection<int, ScheduleBarangNote>
     */
    public function queryNotes(string $scope, ?int $referenceId = null, ?string $search = null): Collection
    {
        return ScheduleBarangNote::query()
            ->where('scope', $scope)
            ->when(
                $scope === ScheduleBarangNote::SCOPE_IMPORTANT,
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
            ->map(fn (ScheduleBarangNote $note) => $this->presentNote($note))
            ->values()
            ->all();
    }

    public function createNote(User $user, array $data): ScheduleBarangNote
    {
        return DB::transaction(function () use ($user, $data): ScheduleBarangNote {
            $scope = (string) $data['scope'];

            return ScheduleBarangNote::query()->create([
                'scope' => $scope,
                'reference_id' => $scope === ScheduleBarangNote::SCOPE_IMPORTANT ? null : (int) $data['reference_id'],
                'note_date' => $data['note_date'],
                'status' => $data['status'],
                'content' => trim((string) $data['content']),
                'is_draft' => (bool) ($data['is_draft'] ?? false),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateNote(User $user, ScheduleBarangNote $note, array $data): ScheduleBarangNote
    {
        return DB::transaction(function () use ($user, $note, $data): ScheduleBarangNote {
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

    public function deleteNote(ScheduleBarangNote $note): void
    {
        DB::transaction(static function () use ($note): void {
            $note->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function presentRequest(ScheduleBarangRequest $row, ?int $notesCount = null): array
    {
        $drawingUrl = $row->drawing_path && Route::has('admin.schedule.barang.requests.drawing')
            ? route('admin.schedule.barang.requests.drawing', ['barangRequest' => $row->id])
            : null;

        return [
            'id' => $row->id,
            'year' => $row->year,
            'plant' => $row->plant,
            'plant_section' => $row->plant_section ?? '',
            'unit' => $row->unit,
            'program' => $row->program ?? '',
            'equipment_id' => $row->equipment_id ?? '',
            'functional_location' => $row->functional_location ?? '',
            'equipment_description' => $row->equipment_description ?? '',
            'qty_bom' => $row->qty_bom,
            'uom_bom' => $row->uom_bom ?? '',
            'lifetime' => $row->lifetime,
            'usage_plan' => $row->usage_plan ?? '',
            'mat_group' => $row->mat_group ?? '',
            'mat_group_description' => $row->mat_group_description ?? '',
            'mrp_type' => $row->mrp_type ?? '',
            'equipment_type' => $row->equipment_type ?? '',
            'notification' => $row->notification ?? '',
            'order' => $row->order_no ?? '',
            'order_no' => $row->order_no ?? '',
            'reservation' => $row->reservation ?? '',
            'material_no' => $row->material_no ?? '',
            'short_text' => $row->short_text ?? '',
            'long_text' => $row->long_text ?? '',
            'qty' => $row->qty,
            'uom' => $row->uom ?? '',
            'brand_policy' => $row->brand_policy ?? '',
            'brand_reference' => $row->brand_reference ?? '',
            'delivery' => $row->delivery,
            'warranty' => $row->warranty,
            'warranty_type' => $row->warranty_type ?? '',
            'coo' => $row->coo ?? '',
            'documents' => $row->documents ?? '',
            'drawing' => $row->drawing_original_name ?? '',
            'drawing_url' => $drawingUrl,
            'po_ref' => $row->po_ref ?? '',
            'po_date' => $row->po_date?->format('Y-m-d') ?? '',
            'price' => $row->price,
            'link' => $row->link ?? '',
            'total_price' => $row->total_price,
            'bom_status' => $row->bom_status,
            'material_category' => $row->material_category ?? '',
            'qty_approved' => $row->qty_approved,
            'price_approved' => $row->price_approved,
            'approved_total_price' => $row->approved_total_price,
            'status' => $row->status,
            'stage' => $row->stage ?? '',
            'category' => $row->category ?? '',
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
    public function presentBudget(ScheduleBarangBudget $budget, ?int $notesCount = null): array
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
    public function presentNote(ScheduleBarangNote $note): array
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
     * Bangun atribut ajuan dengan kalkulasi server-side yang ketat.
     *
     * @return array<string, mixed>
     */
    private function buildRequestAttributes(array $data, User $user, ?ScheduleBarangRequest $existing): array
    {
        $isDraft = (bool) ($data['is_draft'] ?? false);
        $status = $isDraft
            ? ScheduleBarangRequest::STATUS_PENDING
            : (string) ($data['status'] ?: ScheduleBarangRequest::STATUS_PENDING);

        $qty = array_key_exists('qty', $data) && $data['qty'] !== null ? (float) $data['qty'] : null;
        $price = array_key_exists('price', $data) && $data['price'] !== null ? (float) $data['price'] : 0.0;
        $qtyBom = array_key_exists('qty_bom', $data) && $data['qty_bom'] !== null ? (float) $data['qty_bom'] : null;

        $totalPrice = ($qty !== null) ? round($qty * $price, 2) : 0.0;

        $qtyApproved = array_key_exists('qty_approved', $data) && $data['qty_approved'] !== null
            ? (float) $data['qty_approved']
            : null;
        $priceApproved = array_key_exists('price_approved', $data) && $data['price_approved'] !== null
            ? (float) $data['price_approved']
            : null;

        if ($isDraft || $status !== ScheduleBarangRequest::STATUS_APPROVED) {
            $approvedTotalPrice = 0.0;
            if ($status === ScheduleBarangRequest::STATUS_CANCELLED) {
                $qtyApproved = 0.0;
            }
        } else {
            $effectiveApprovedPrice = $priceApproved ?? $price;
            $approvedTotalPrice = round(((float) ($qtyApproved ?? 0.0)) * $effectiveApprovedPrice, 2);
            $priceApproved = $effectiveApprovedPrice;
        }

        // Aturan auto-compute BOM Status:
        // - NO jika status Batal
        // - OK jika qty_bom terisi dan qty <= qty_bom; NO jika qty > qty_bom
        // - fallback ke input/OK bila qty_bom kosong
        if ($status === ScheduleBarangRequest::STATUS_CANCELLED) {
            $bomStatus = ScheduleBarangRequest::BOM_NO;
        } elseif ($qtyBom !== null && $qty !== null) {
            $bomStatus = $qty <= $qtyBom ? ScheduleBarangRequest::BOM_OK : ScheduleBarangRequest::BOM_NO;
        } else {
            $submittedBom = (string) ($data['bom_status'] ?? ScheduleBarangRequest::BOM_OK);
            $bomStatus = in_array($submittedBom, [ScheduleBarangRequest::BOM_OK, ScheduleBarangRequest::BOM_NO], true)
                ? $submittedBom
                : ScheduleBarangRequest::BOM_OK;
        }

        $wasEvaluated = ! $isDraft && in_array($status, [
            ScheduleBarangRequest::STATUS_APPROVED,
            ScheduleBarangRequest::STATUS_CANCELLED,
        ], true);

        return [
            'year' => (int) $data['year'],
            'plant' => trim((string) $data['plant']),
            'plant_section' => $this->nullableTrim($data['plant_section'] ?? null),
            'unit' => trim((string) $data['unit']),
            'program' => $this->nullableTrim($data['program'] ?? null),
            'equipment_id' => $this->nullableTrim($data['equipment_id'] ?? null),
            'functional_location' => $this->nullableTrim($data['functional_location'] ?? null),
            'equipment_description' => $this->nullableTrim($data['equipment_description'] ?? null),
            'qty_bom' => $qtyBom,
            'uom_bom' => $this->nullableTrim($data['uom_bom'] ?? null),
            'lifetime' => isset($data['lifetime']) ? (int) $data['lifetime'] : null,
            'usage_plan' => $this->nullableTrim($data['usage_plan'] ?? null),
            'mat_group' => $this->nullableTrim($data['mat_group'] ?? null),
            'mat_group_description' => $this->nullableTrim($data['mat_group_description'] ?? null),
            'mrp_type' => $this->nullableTrim($data['mrp_type'] ?? null),
            'equipment_type' => $this->nullableTrim($data['equipment_type'] ?? null),
            'notification' => $this->nullableTrim($data['notification'] ?? null),
            'order_no' => $this->nullableTrim($data['order_no'] ?? null),
            'reservation' => $this->nullableTrim($data['reservation'] ?? null),
            'material_no' => $this->nullableTrim($data['material_no'] ?? null),
            'short_text' => $this->nullableTrim($data['short_text'] ?? null),
            'long_text' => $this->nullableTrim($data['long_text'] ?? null),
            'qty' => $qty,
            'uom' => $this->nullableTrim($data['uom'] ?? null),
            'brand_policy' => $this->nullableTrim($data['brand_policy'] ?? null),
            'brand_reference' => $this->nullableTrim($data['brand_reference'] ?? null),
            'delivery' => isset($data['delivery']) ? (int) $data['delivery'] : null,
            'warranty' => isset($data['warranty']) ? (int) $data['warranty'] : null,
            'warranty_type' => $this->nullableTrim($data['warranty_type'] ?? null),
            'coo' => $this->nullableTrim($data['coo'] ?? null),
            'documents' => $this->nullableTrim($data['documents'] ?? null),
            'po_ref' => $this->nullableTrim($data['po_ref'] ?? null),
            'po_date' => $data['po_date'] ?? null,
            'price' => round($price, 2),
            'link' => $this->nullableTrim($data['link'] ?? null),
            'total_price' => $totalPrice,
            'bom_status' => $bomStatus,
            'material_category' => $this->nullableTrim($data['material_category'] ?? null),
            'qty_approved' => $qtyApproved,
            'price_approved' => $priceApproved !== null ? round($priceApproved, 2) : null,
            'approved_total_price' => $approvedTotalPrice,
            'status' => $status,
            'stage' => $this->nullableTrim($data['stage'] ?? null),
            'category' => $this->nullableTrim($data['category'] ?? null),
            'evaluation_note' => $this->nullableTrim($data['evaluation_note'] ?? null),
            'is_draft' => $isDraft,
            'submitted_by_name' => $this->nullableTrim($data['submitted_by_name'] ?? ($existing?->submitted_by_name)),
            'evaluated_by' => $wasEvaluated ? $user->id : $existing?->evaluated_by,
            'evaluated_at' => $wasEvaluated ? now() : $existing?->evaluated_at,
        ];
    }

    /**
     * @param  Collection<int, ScheduleBarangRequest>  $requests
     * @param  Collection<int, ScheduleBarangBudget>  $budgets
     * @param  array<int, string>  $allPlants
     * @return array<string, mixed>
     */
    private function computeDashboard(
        Collection $requests,
        Collection $budgets,
        array $allPlants,
        string $selectedPlant,
    ): array {
        $activeRequests = $requests->filter(static fn (ScheduleBarangRequest $row) => ! $row->is_draft)->values();

        $planned = round((float) $budgets->sum('amount'), 2);
        $requested = round((float) $activeRequests->sum('total_price'), 2);
        $approved = round((float) $activeRequests->sum('approved_total_price'), 2);
        $cancelled = round((float) $activeRequests
            ->where('status', ScheduleBarangRequest::STATUS_CANCELLED)
            ->sum('total_price'), 2);

        $approvedPercent = $planned > 0 ? round(($approved / $planned) * 100, 1) : null;

        // Ajuan Tiap Pabrik = (Disetujui Pabrik / Ajuan Pabrik) * 100% sesuai PDF hal. 14.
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

        $stagedRequests = $activeRequests->filter(
            static fn (ScheduleBarangRequest $row) => $row->status !== ScheduleBarangRequest::STATUS_CANCELLED
                && in_array($row->stage, ScheduleBarangRequest::STAGES, true)
        );
        $stageValues = [];
        foreach (ScheduleBarangRequest::STAGES as $stageLabel) {
            $stageValues[$stageLabel] = round((float) $stagedRequests->where('stage', $stageLabel)->sum('total_price'), 2);
        }
        $stageTotal = array_sum($stageValues);
        $stageBreakdown = [];
        foreach ($stageValues as $stageLabel => $value) {
            $stageBreakdown[] = [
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
            'items_count' => $activeRequests->count(),
            'approved_count' => $activeRequests->where('status', ScheduleBarangRequest::STATUS_APPROVED)->count(),
            'cancelled_count' => $activeRequests->where('status', ScheduleBarangRequest::STATUS_CANCELLED)->count(),
            'pending_count' => $activeRequests->where('status', ScheduleBarangRequest::STATUS_PENDING)->count(),
            'plants' => $plantBreakdown,
            'stages' => $stageBreakdown,
        ];
    }

    /**
     * Rekap Ajuan Unit Kerja diurutkan dari persentase overrun tertinggi ke terendah.
     *
     * @param  Collection<int, ScheduleBarangRequest>  $requests
     * @param  Collection<int, ScheduleBarangBudget>  $budgets
     * @return array<int, array<string, mixed>>
     */
    private function computeBudgetRecap(Collection $requests, Collection $budgets): array
    {
        $units = [];

        $getEntry = static function (string $plant, string $unit) use (&$units): string {
            $key = $plant.'|'.ScheduleBarangBudget::normalizeUnit($unit);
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
                ScheduleBarangRequest::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
                ScheduleBarangBudget::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
            );
            $years = array_values(array_unique(array_merge($years, $dbYears)));
        }

        // Pastikan tahun berjalan tetap berada di posisi awal agar menjadi default filter.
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
                ScheduleBarangRequest::query()->distinct()->pluck('plant')->all(),
                ScheduleBarangBudget::query()->distinct()->pluck('plant')->all(),
            );
            $plants = array_merge($plants, array_map(static fn ($v) => trim((string) $v), $dbPlants));
        }

        return array_values(array_unique(array_filter($plants)));
    }

    /**
     * Gabungan Unit Kerja dari WomsSection::present() dan OrganizationSection::active().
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
                ScheduleBarangBudget::query()->distinct()->pluck('unit')->all(),
                ScheduleBarangRequest::query()->distinct()->pluck('unit')->all(),
            );
        }

        $deduped = [];
        foreach ($units as $unit) {
            $trimmed = trim((string) $unit);
            if ($trimmed === '') {
                continue;
            }
            $key = ScheduleBarangBudget::normalizeUnit($trimmed);
            if (! isset($deduped[$key])) {
                $deduped[$key] = $trimmed;
            }
        }

        $result = array_values($deduped);
        sort($result, SORT_NATURAL | SORT_FLAG_CASE);

        return $result;
    }

    /**
     * Autocomplete ID Peralatan dari MasterDataRecord (auto-fill Lokasi Fungsional & Deskripsi Peralatan).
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
            ->limit(1500)
            ->get(['equipment_no', 'func_location', 'description', 'plant']);

        $catalog = [];
        foreach ($records as $record) {
            $code = trim((string) $record->equipment_no);
            if ($code === '') {
                continue;
            }
            $key = strtoupper($code);
            if (! isset($catalog[$key])) {
                $catalog[$key] = [
                    'equipment_id' => $code,
                    'functional_location' => trim((string) ($record->func_location ?? '')),
                    'equipment_description' => trim((string) ($record->description ?? '')),
                    'plant' => trim((string) ($record->plant ?? '')),
                ];
            }
        }

        return array_values($catalog);
    }

    /**
     * Autocomplete No. Material Master dari histori schedule_barang_requests.
     *
     * @return array<int, array<string, string>>
     */
    private function materialCatalog(): array
    {
        $records = ScheduleBarangRequest::query()
            ->whereNotNull('material_no')
            ->where('material_no', '!=', '')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(1500)
            ->get([
                'material_no',
                'short_text',
                'long_text',
                'uom',
                'mat_group',
                'mat_group_description',
                'mrp_type',
                'equipment_type',
            ]);

        $catalog = [];
        foreach ($records as $record) {
            $code = trim((string) $record->material_no);
            if ($code === '') {
                continue;
            }
            $key = strtoupper($code);
            if (! isset($catalog[$key])) {
                $catalog[$key] = [
                    'material_no' => $code,
                    'short_text' => (string) ($record->short_text ?? ''),
                    'long_text' => (string) ($record->long_text ?? ''),
                    'uom' => (string) ($record->uom ?? ''),
                    'mat_group' => (string) ($record->mat_group ?? ''),
                    'mat_group_description' => (string) ($record->mat_group_description ?? ''),
                    'mrp_type' => (string) ($record->mrp_type ?? ''),
                    'equipment_type' => (string) ($record->equipment_type ?? ''),
                ];
            }
        }

        return array_values($catalog);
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
            $rows = ScheduleBarangNote::query()
                ->selectRaw('reference_id, COUNT(*) as aggregate_count')
                ->where('scope', ScheduleBarangNote::SCOPE_REQUEST)
                ->whereIn('reference_id', $requestIds)
                ->groupBy('reference_id')
                ->get();

            foreach ($rows as $row) {
                $counts['request'][(int) $row->reference_id] = (int) $row->aggregate_count;
            }
        }

        if ($budgetIds !== []) {
            $rows = ScheduleBarangNote::query()
                ->selectRaw('reference_id, COUNT(*) as aggregate_count')
                ->where('scope', ScheduleBarangNote::SCOPE_BUDGET)
                ->whereIn('reference_id', $budgetIds)
                ->groupBy('reference_id')
                ->get();

            foreach ($rows as $row) {
                $counts['budget'][(int) $row->reference_id] = (int) $row->aggregate_count;
            }
        }

        return $counts;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function storeDrawingFile(UploadedFile $file, int $year): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $directory = sprintf('schedule/barang/drawings/%d', $year);
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $storedName, self::DRAWING_DISK);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Gagal menyimpan file gambar/drawing.');
        }

        return [
            $storedPath,
            $this->sanitizeDownloadFilename($file->getClientOriginalName() ?: $storedName),
        ];
    }

    private function sanitizeDownloadFilename(string $filename): string
    {
        $base = basename(str_replace(['\\', '/'], '_', $filename));
        $cleaned = preg_replace('/[^\w.\-\s()]/u', '_', $base);

        return trim($cleaned ?: 'drawing-file');
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        if (! Route::has('admin.schedule.barang.data')) {
            return [];
        }

        return [
            'data' => route('admin.schedule.barang.data'),
            'requestsStore' => route('admin.schedule.barang.requests.store'),
            'requestsBase' => url('/admin/schedule/barang/requests'),
            'budgetsStore' => route('admin.schedule.barang.budgets.store'),
            'budgetsBase' => url('/admin/schedule/barang/budgets'),
            'notesIndex' => route('admin.schedule.barang.notes.index'),
            'notesStore' => route('admin.schedule.barang.notes.store'),
            'notesBase' => url('/admin/schedule/barang/notes'),
            'exportExcel' => route('admin.schedule.barang.export.excel'),
            'exportPdf' => route('admin.schedule.barang.export.pdf'),
        ];
    }
}
