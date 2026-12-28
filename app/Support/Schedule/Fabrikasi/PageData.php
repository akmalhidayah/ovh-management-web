<?php

namespace App\Support\Schedule\Fabrikasi;

use App\Models\ScheduleFabrikasiRequest;
use App\Models\User;
use App\Services\ScheduleFabrikasiService;

/**
 * Bootstrap data untuk tampilan Rencana Kerja Fabrikasi (sumber database penuh, bebas data dummy).
 */
class PageData
{
    public const STATUS_APPROVED = ScheduleFabrikasiRequest::STATUS_APPROVED;

    public const STATUS_PENDING = ScheduleFabrikasiRequest::STATUS_PENDING;

    public const STATUS_CANCELLED = ScheduleFabrikasiRequest::STATUS_CANCELLED;

    public const WORK_TYPES = ScheduleFabrikasiRequest::WORK_TYPES;

    public const EXECUTORS = ScheduleFabrikasiRequest::EXECUTORS;

    public const STAGES = ScheduleFabrikasiRequest::STAGES;

    /**
     * @return array<string, mixed>
     */
    public static function make(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        return app(ScheduleFabrikasiService::class)->state($user, $year, $plant);
    }
}
