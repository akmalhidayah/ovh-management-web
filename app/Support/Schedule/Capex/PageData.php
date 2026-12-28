<?php

namespace App\Support\Schedule\Capex;

use App\Models\ScheduleCapexRequest;
use App\Models\User;
use App\Services\ScheduleCapexService;

/**
 * Bootstrap data untuk tampilan Rencana Kerja Capex (sumber database penuh, bebas data dummy).
 */
class PageData
{
    public const STATUS_APPROVED = ScheduleCapexRequest::STATUS_APPROVED;

    public const STATUS_PENDING = ScheduleCapexRequest::STATUS_PENDING;

    public const STATUS_CANCELLED = ScheduleCapexRequest::STATUS_CANCELLED;

    public const PROCUREMENT_PROCESSES = ScheduleCapexRequest::PROCUREMENT_PROCESSES;

    /**
     * @return array<string, mixed>
     */
    public static function make(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        return app(ScheduleCapexService::class)->state($user, $year, $plant);
    }
}
