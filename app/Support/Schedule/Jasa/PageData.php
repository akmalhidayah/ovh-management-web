<?php

namespace App\Support\Schedule\Jasa;

use App\Models\ScheduleJasaRequest;
use App\Models\User;
use App\Services\ScheduleJasaService;

/**
 * Bootstrap data Rencana Kerja Jasa dari database (tanpa data dummy).
 */
class PageData
{
    public const STATUS_APPROVED = ScheduleJasaRequest::STATUS_APPROVED;

    public const STATUS_CANCELLED = ScheduleJasaRequest::STATUS_CANCELLED;

    public const STATUS_PENDING = ScheduleJasaRequest::STATUS_PENDING;

    public const STATUS_INTERNAL = ScheduleJasaRequest::STATUS_INTERNAL;

    public const PROCUREMENT_PROCESSES = ScheduleJasaRequest::PROCUREMENT_PROCESSES;

    /**
     * @return array<string, mixed>
     */
    public static function make(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        return app(ScheduleJasaService::class)->state(
            $user ?? auth()->user(),
            $year,
            $plant,
        );
    }
}
