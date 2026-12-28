<?php

namespace App\Services;

use App\Models\MasterDataRecord;
use App\Models\OrganizationSection;
use App\Models\ScheduleJasaBudget;
use App\Models\ScheduleJasaNote;
use App\Models\ScheduleJasaRequest;
use App\Models\User;
use App\Models\WomsSection;
use App\Support\Schedule\Jasa\Access;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ScheduleJasaService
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

    /**
     * State bootstrap & filter untuk UI Rencana Kerja Jasa (bersih tanpa data dummy).
     *
     * @return array<string, mixed>
     */
    public function state(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        $tablesReady = Schema::hasTable('schedule_jasa_requests')
            && Schema::hasTable('schedule_jasa_budgets')
            && Schema::hasTable('schedule_jasa_notes');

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
                'internalStatuses' => ScheduleJasaRequest::STATUS_INTERNAL,
                'processes' => ScheduleJasaRequest::PROCUREMENT_PROCESSES,
                'units' => $this->availableUnits(false),
                'equipmentCatalog' => $this->equipmentCatalog(),
                'rows' => [],
                'budgets' => [],
                'importantNotes' => [],
                'dashboard' => $this->computeDashboard(collect(), collect(), $plants, $selectedPlant),
                'budgetRecap' => [],
                'endpoints' => $this->endpoints(),
            ];
        }

        $requestModels = ScheduleJasaRequest::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $budgetModels = ScheduleJasaBudget::query()
            ->where('year', $selectedYear)
            ->when($selectedPlant !== '', fn ($query) => $query->where('plant', $selectedPlant))
            ->orderBy('plant')
            ->orderBy('unit')
            ->get();

        $importantNotes = ScheduleJasaNote::query()
            ->where('scope', ScheduleJasaNote::SCOPE_IMPORTANT)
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
            'internalStatuses' => ScheduleJasaRequest::STATUS_INTERNAL,
            'processes' => ScheduleJasaRequest::PROCUREMENT_PROCESSES,
            'units' => $this->availableUnits(true),
            'equipmentCatalog' => $this->equipmentCatalog(),
            'rows' => $requestModels->map(
                fn (ScheduleJasaRequest $row) => $this->presentRequest($row, (int) ($noteCounts['request'][$row->id] ?? 0))
            )->values()->all(),
            'budgets' => $budgetModels->map(
                fn (ScheduleJasaBudget $budget) => $this->presentBudget($budget, (int) ($noteCounts['budget'][$budget->id] ?? 0))
            )->values()->all(),
            'importantNotes' => $importantNotes->map(
                fn (ScheduleJasaNote $note) => $this->presentNote($note)
            )->values()->all(),
            'dashboard' => $this->computeDashboard($requestModels, $budgetModels, $plants, $selectedPlant),
            'budgetRecap' => $this->computeBudgetRecap($requestModels, $budgetModels),
            'endpoints' => $this->endpoints(),
        ];
    }

    /**
     * Daftar ajuan jasa terfilter untuk ekspor Excel/PDF.
     *
     * @return Collection<int, ScheduleJasaRequest>
     */
    public function filteredRequests(string $tab, int $year, ?string $plant = null, ?string $search = null): Collection
    {
        $query = ScheduleJasaRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)));

        if ($tab === 'disetujui') {
            $query->where('is_draft', false)->where('status', ScheduleJasaRequest::STATUS_APPROVED);
        } elseif ($tab === 'intern') {
            $query->where('is_draft', false)->whereIn('status', ScheduleJasaRequest::STATUS_INTERNAL);
        } elseif ($tab === 'dibatalkan') {
            $query->where('is_draft', false)->where('status', ScheduleJasaRequest::STATUS_CANCELLED);
        }

        $query->when(filled($search), function ($q) use ($search): void {
            $term = '%'.addcslashes(trim((string) $search), '%_\\').'%';
            $q->where(function ($sub) use ($term): void {
                $sub->where('unit', 'like', $term)
                    ->orWhere('plant', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('notification', 'like', $term)
                    ->orWhere('equipment_name', 'like', $term)
                    ->orWhere('equipment_id', 'like', $term)
                    ->orWhere('status', 'like', $term)
                    ->orWhere('process', 'like', $term);
            });
        });

        return $query->orderByDesc('updated_at')->orderByDesc('id')->get();
    }

    /**
     * Daftar pagu anggaran mentah untuk ekspor kelola anggaran.
     *
     * @return Collection<int, ScheduleJasaBudget>
     */
    public function filteredBudgets(int $year, ?string $plant = null, ?string $search = null): Collection
    {
        return ScheduleJasaBudget::query()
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
        $requests = ScheduleJasaRequest::query()
            ->where('year', $year)
            ->when(filled($plant), fn ($q) => $q->where('plant', trim((string) $plant)))
            ->get();

        $budgets = ScheduleJasaBudget::query()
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

    public function createRequest(User $user, array $data): ScheduleJasaRequest
    {
        return DB::transaction(function () use ($user, $data): ScheduleJasaRequest {
            $attributes = $this->buildRequestAttributes($data, $user, null);
            $attributes['source'] = $data['source'] ?? ScheduleJasaRequest::SOURCE_ADMIN;
            $attributes['created_by'] = $user->id;
            $attributes['updated_by'] = $user->id;

            return ScheduleJasaRequest::query()->create($attributes);
        });
    }

    public function updateRequest(User $user, ScheduleJasaRequest $request, array $data): ScheduleJasaRequest
    {
        return DB::transaction(function () use ($user, $request, $data): ScheduleJasaRequest {
            $attributes = $this->buildRequestAttributes($data, $user, $request);
            $attributes['updated_by'] = $user->id;

            $request->fill($attributes);
            $request->save();

            return $request->fresh();
        });
    }

    public function deleteRequest(ScheduleJasaRequest $request): void
    {
        DB::transaction(function () use ($request): void {
            ScheduleJasaNote::query()
                ->where('scope', ScheduleJasaNote::SCOPE_REQUEST)
                ->where('reference_id', $request->id)
                ->delete();

            $request->delete();
        });
    }

    public function createBudget(User $user, array $data): ScheduleJasaBudget
    {
        return DB::transaction(function () use ($user, $data): ScheduleJasaBudget {
            return ScheduleJasaBudget::query()->create([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleJasaBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateBudget(User $user, ScheduleJasaBudget $budget, array $data): ScheduleJasaBudget
    {
        return DB::transaction(function () use ($user, $budget, $data): ScheduleJasaBudget {
            $budget->fill([
                'year' => (int) $data['year'],
                'plant' => trim((string) $data['plant']),
                'unit' => trim((string) $data['unit']),
                'unit_normalized' => ScheduleJasaBudget::normalizeUnit((string) $data['unit']),
                'amount' => round((float) $data['amount'], 2),
                'updated_by' => $user->id,
            ]);
            $budget->save();

            return $budget->fresh();
        });
    }

    public function deleteBudget(ScheduleJasaBudget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            ScheduleJasaNote::query()
                ->where('scope', ScheduleJasaNote::SCOPE_BUDGET)
                ->where('reference_id', $budget->id)
                ->delete();

            $budget->delete();
        });
    }

    /**
     * @return Collection<int, ScheduleJasaNote>
     */
    public function queryNotes(string $scope, ?int $referenceId = null, ?string $search = null): Collection
    {
        return ScheduleJasaNote::query()
            ->where('scope', $scope)
            ->when(
                $scope === ScheduleJasaNote::SCOPE_IMPORTANT,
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
            ->map(fn (ScheduleJasaNote $note) => $this->presentNote($note))
            ->values()
            ->all();
    }

    public function createNote(User $user, array $data): ScheduleJasaNote
    {
        return DB::transaction(function () use ($user, $data): ScheduleJasaNote {
            $scope = (string) $data['scope'];

            return ScheduleJasaNote::query()->create([
                'scope' => $scope,
                'reference_id' => $scope === ScheduleJasaNote::SCOPE_IMPORTANT ? null : (int) $data['reference_id'],
                'note_date' => $data['note_date'],
                'status' => $data['status'],
                'content' => trim((string) $data['content']),
                'is_draft' => (bool) ($data['is_draft'] ?? false),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        });
    }

    public function updateNote(User $user, ScheduleJasaNote $note, array $data): ScheduleJasaNote
    {
        return DB::transaction(function () use ($user, $note, $data): ScheduleJasaNote {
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

    public function deleteNote(ScheduleJasaNote $note): void
    {
        DB::transaction(static function () use ($note): void {
            $note->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function presentRequest(ScheduleJasaRequest $row, ?int $notesCount = null): array
    {
        return [
            'id' => $row->id,
            'year' => $row->year,
            'plant' => $row->plant,
            'area' => $row->area ?? '',
            'functional_location' => $row->functional_location ?? '',
            'equipment_name' => $row->equipment_name ?? '',
            'equipment_id' => $row->equipment_id ?? '',
            'unit' => $row->unit,
            'notification' => $row->notification ?? '',
            'description' => $row->description ?? '',
            'duration' => $row->duration,
            'uom_duration' => $row->uom_duration ?? '',
            'qty' => $row->qty,
            'uom_qty' => $row->uom_qty ?? '',
            'price' => $row->price,
            'total_price' => $row->total_price,
            'duration_approved' => $row->duration_approved,
            'uom_duration_approved' => $row->uom_duration_approved ?? '',
            'qty_approved' => $row->qty_approved,
            'uom_qty_approved' => $row->uom_qty_approved ?? '',
            'price_approved' => $row->price_approved,
            'evaluated_total_price' => $row->evaluated_total_price,
            'approved_total_price' => $row->approved_total_price,
            'status' => $row->status,
            'process' => $row->process ?? '',
            'detail' => $row->detail ?? '',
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
    public function presentBudget(ScheduleJasaBudget $budget, ?int $notesCount = null): array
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
    public function presentNote(ScheduleJasaNote $note): array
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
     * Bangun atribut ajuan jasa dengan aturan routing 3 arah & kalkulasi server-side.
     *
     * @return array<string, mixed>
     */
    private function buildRequestAttributes(array $data, User $user, ?ScheduleJasaRequest $existing): array
    {
        $isDraft = (bool) ($data['is_draft'] ?? false);
        $status = $isDraft
            ? ScheduleJasaRequest::STATUS_PENDING
            : (string) ($data['status'] ?: ScheduleJasaRequest::STATUS_PENDING);

        $duration = array_key_exists('duration', $data) && $data['duration'] !== null ? (float) $data['duration'] : null;
        $uomDuration = $this->nullableTrim($data['uom_duration'] ?? null);
        $qty = array_key_exists('qty', $data) && $data['qty'] !== null ? (float) $data['qty'] : null;
        $uomQty = $this->nullableTrim($data['uom_qty'] ?? null);
        $price = array_key_exists('price', $data) && $data['price'] !== null ? (float) $data['price'] : 0.0;
        $totalPrice = $qty !== null ? round($qty * $price, 2) : 0.0;

        $hasEvaluation = ! $isDraft && ScheduleJasaRequest::hasEvaluationStatus($status);
        $isApproved = ! $isDraft && $status === ScheduleJasaRequest::STATUS_APPROVED;
        $isCancelled = ! $isDraft && $status === ScheduleJasaRequest::STATUS_CANCELLED;

        if ($hasEvaluation) {
            $durationApproved = array_key_exists('duration_approved', $data) && $data['duration_approved'] !== null
                ? (float) $data['duration_approved']
                : $duration;
            $uomDurationApproved = $this->nullableTrim($data['uom_duration_approved'] ?? null) ?? $uomDuration;
            $qtyApproved = array_key_exists('qty_approved', $data) && $data['qty_approved'] !== null
                ? (float) $data['qty_approved']
                : $qty;
            $uomQtyApproved = $this->nullableTrim($data['uom_qty_approved'] ?? null) ?? $uomQty;
            $priceApproved = array_key_exists('price_approved', $data) && $data['price_approved'] !== null
                ? round((float) $data['price_approved'], 2)
                : round($price, 2);
            $evaluatedTotalPrice = round(((float) ($qtyApproved ?? 0.0)) * $priceApproved, 2);
            $approvedTotalPrice = $isApproved ? $evaluatedTotalPrice : 0.0;
        } else {
            $durationApproved = null;
            $uomDurationApproved = null;
            $qtyApproved = null;
            $uomQtyApproved = null;
            $priceApproved = null;
            $evaluatedTotalPrice = 0.0;
            $approvedTotalPrice = 0.0;
        }

        // Aturan proses pengadaan (routing 3 arah):
        // - Lanjut: salah satu dari 8 proses pengadaan
        // - PGO/TS/BMS: kosong ('')
        // - Batal: 'Dibatalkan'
        // - Pending / Draft: kosong ('')
        $process = match (true) {
            $isApproved => $this->nullableTrim($data['process'] ?? null) ?? '',
            $isCancelled => ScheduleJasaRequest::PROCESS_CANCELLED,
            default => '',
        };

        $wasEvaluated = ! $isDraft && ($hasEvaluation || $isCancelled);

        return [
            'year' => (int) $data['year'],
            'plant' => trim((string) $data['plant']),
            'area' => $this->nullableTrim($data['area'] ?? null),
            'functional_location' => $this->nullableTrim($data['functional_location'] ?? null),
            'equipment_name' => $this->nullableTrim($data['equipment_name'] ?? null),
            'equipment_id' => $this->nullableTrim($data['equipment_id'] ?? null),
            'unit' => trim((string) $data['unit']),
            'notification' => $this->nullableTrim($data['notification'] ?? null),
            'description' => $this->nullableTrim($data['description'] ?? null),
            'duration' => $duration,
            'uom_duration' => $uomDuration,
            'qty' => $qty,
            'uom_qty' => $uomQty,
            'price' => round($price, 2),
            'total_price' => $totalPrice,
            'duration_approved' => $durationApproved,
            'uom_duration_approved' => $uomDurationApproved,
            'qty_approved' => $qtyApproved,
            'uom_qty_approved' => $uomQtyApproved,
            'price_approved' => $priceApproved,
            'evaluated_total_price' => $evaluatedTotalPrice,
            'approved_total_price' => $approvedTotalPrice,
            'status' => $status,
            'process' => $process,
            'detail' => $this->nullableTrim($data['detail'] ?? null),
            'evaluation_note' => $this->nullableTrim($data['evaluation_note'] ?? null),
            'is_draft' => $isDraft,
            'submitted_by_name' => $this->nullableTrim($data['submitted_by_name'] ?? ($existing?->submitted_by_name)),
            'evaluated_by' => $wasEvaluated ? $user->id : $existing?->evaluated_by,
            'evaluated_at' => $wasEvaluated ? now() : $existing?->evaluated_at,
        ];
    }

    /**
     * @param  Collection<int, ScheduleJasaRequest>  $requests
     * @param  Collection<int, ScheduleJasaBudget>  $budgets
     * @param  array<int, string>  $allPlants
     * @return array<string, mixed>
     */
    private function computeDashboard(
        Collection $requests,
        Collection $budgets,
        array $allPlants,
        string $selectedPlant,
    ): array {
        $activeRequests = $requests->filter(static fn (ScheduleJasaRequest $row) => ! $row->is_draft)->values();

        $planned = round((float) $budgets->sum('amount'), 2);
        $requested = round((float) $activeRequests->sum('total_price'), 2);
        $approved = round((float) $activeRequests->sum('approved_total_price'), 2);
        $internalTotal = round((float) $activeRequests
            ->filter(static fn (ScheduleJasaRequest $row) => ScheduleJasaRequest::isInternalStatus($row->status))
            ->sum('evaluated_total_price'), 2);
        $cancelled = round((float) $activeRequests
            ->where('status', ScheduleJasaRequest::STATUS_CANCELLED)
            ->sum('total_price'), 2);

        $approvedPercent = $planned > 0 ? round(($approved / $planned) * 100, 1) : null;

        // Ajuan Tiap Pabrik = (Disetujui Pabrik / Ajuan Pabrik) * 100% sesuai PDF.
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

        // Proses Pengadaan = (Total Disetujui per Proses / Total Disetujui) * 100%.
        $processBreakdown = [];
        foreach (ScheduleJasaRequest::PROCUREMENT_PROCESSES as $processLabel) {
            $amount = round((float) $activeRequests
                ->where('status', ScheduleJasaRequest::STATUS_APPROVED)
                ->where('process', $processLabel)
                ->sum('approved_total_price'), 2);
            $processBreakdown[] = [
                'process' => $processLabel,
                'approved' => $amount,
                'percent' => $approved > 0 ? round(($amount / $approved) * 100, 1) : null,
            ];
        }

        return [
            'planned' => $planned,
            'requested' => $requested,
            'approved' => $approved,
            'internal_total' => $internalTotal,
            'cancelled' => $cancelled,
            'approved_percent' => $approvedPercent,
            'items_count' => $activeRequests->count(),
            'approved_count' => $activeRequests->where('status', ScheduleJasaRequest::STATUS_APPROVED)->count(),
            'internal_count' => $activeRequests
                ->filter(static fn (ScheduleJasaRequest $row) => ScheduleJasaRequest::isInternalStatus($row->status))
                ->count(),
            'cancelled_count' => $activeRequests->where('status', ScheduleJasaRequest::STATUS_CANCELLED)->count(),
            'pending_count' => $activeRequests->where('status', ScheduleJasaRequest::STATUS_PENDING)->count(),
            'plants' => $plantBreakdown,
            'processes' => $processBreakdown,
        ];
    }

    /**
     * Rekap Ajuan Unit Kerja diurutkan dari persentase overrun tertinggi ke terendah.
     *
     * @param  Collection<int, ScheduleJasaRequest>  $requests
     * @param  Collection<int, ScheduleJasaBudget>  $budgets
     * @return array<int, array<string, mixed>>
     */
    private function computeBudgetRecap(Collection $requests, Collection $budgets): array
    {
        $units = [];

        $getEntry = static function (string $plant, string $unit) use (&$units): string {
            $key = $plant.'|'.ScheduleJasaBudget::normalizeUnit($unit);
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
                ScheduleJasaRequest::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
                ScheduleJasaBudget::query()->distinct()->pluck('year')->map(static fn ($y) => (int) $y)->all(),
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
                ScheduleJasaRequest::query()->distinct()->pluck('plant')->all(),
                ScheduleJasaBudget::query()->distinct()->pluck('plant')->all(),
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
                ScheduleJasaBudget::query()->distinct()->pluck('unit')->all(),
                ScheduleJasaRequest::query()->distinct()->pluck('unit')->all(),
            );
        }

        $deduped = [];
        foreach ($units as $unit) {
            $trimmed = trim((string) $unit);
            if ($trimmed === '') {
                continue;
            }
            $key = ScheduleJasaBudget::normalizeUnit($trimmed);
            if (! isset($deduped[$key])) {
                $deduped[$key] = $trimmed;
            }
        }

        $result = array_values($deduped);
        sort($result, SORT_NATURAL | SORT_FLAG_CASE);

        return $result;
    }

    /**
     * Autocomplete ID Peralatan dari MasterDataRecord (auto-fill Functional Location & Nama Peralatan).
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
            ->get(['equipment_no', 'func_location', 'description', 'plant', 'area']);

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
                    'equipment_name' => trim((string) ($record->description ?? '')),
                    'plant' => trim((string) ($record->plant ?? '')),
                    'area' => trim((string) ($record->area ?? '')),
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
            $rows = ScheduleJasaNote::query()
                ->selectRaw('reference_id, COUNT(*) as aggregate_count')
                ->where('scope', ScheduleJasaNote::SCOPE_REQUEST)
                ->whereIn('reference_id', $requestIds)
                ->groupBy('reference_id')
                ->get();

            foreach ($rows as $row) {
                $counts['request'][(int) $row->reference_id] = (int) $row->aggregate_count;
            }
        }

        if ($budgetIds !== []) {
            $rows = ScheduleJasaNote::query()
                ->selectRaw('reference_id, COUNT(*) as aggregate_count')
                ->where('scope', ScheduleJasaNote::SCOPE_BUDGET)
                ->whereIn('reference_id', $budgetIds)
                ->groupBy('reference_id')
                ->get();

            foreach ($rows as $row) {
                $counts['budget'][(int) $row->reference_id] = (int) $row->aggregate_count;
            }
        }

        return $counts;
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
        if (! Route::has('admin.schedule.jasa.data')) {
            return [];
        }

        return [
            'data' => route('admin.schedule.jasa.data'),
            'requestsStore' => route('admin.schedule.jasa.requests.store'),
            'requestsBase' => url('/admin/schedule/jasa/requests'),
            'budgetsStore' => route('admin.schedule.jasa.budgets.store'),
            'budgetsBase' => url('/admin/schedule/jasa/budgets'),
            'notesIndex' => route('admin.schedule.jasa.notes.index'),
            'notesStore' => route('admin.schedule.jasa.notes.store'),
            'notesBase' => url('/admin/schedule/jasa/notes'),
            'exportExcel' => route('admin.schedule.jasa.export.excel'),
            'exportPdf' => route('admin.schedule.jasa.export.pdf'),
        ];
    }
}
