<?php

namespace App\Support\Schedule\Pgo;

use App\Models\SchedulePgoRequest;
use App\Models\User;
use App\Services\SchedulePgoService;

/**
 * Bootstrap data untuk tampilan Rencana Kerja PGO & TS (sumber database penuh, bebas data dummy).
 */
class PageData
{
    public const STATUS_APPROVED = SchedulePgoRequest::STATUS_APPROVED;

    public const STATUS_PENDING = SchedulePgoRequest::STATUS_PENDING;

    public const STATUS_CANCELLED = SchedulePgoRequest::STATUS_CANCELLED;

    public const EXECUTORS = SchedulePgoRequest::EXECUTORS;

    public const STAGES = SchedulePgoRequest::STAGES;

    /**
     * @return array<string, mixed>
     */
    public static function make(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        return app(SchedulePgoService::class)->state($user, $year, $plant);
    }
}
