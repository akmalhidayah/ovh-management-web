<?php

namespace App\Support\Schedule\Barang;

use App\Models\ScheduleBarangRequest;
use App\Models\User;
use App\Services\ScheduleBarangService;

/**
 * Bootstrap data Rencana Kerja Barang dari database (tanpa data dummy).
 */
class PageData
{
    public const STATUS_APPROVED = ScheduleBarangRequest::STATUS_APPROVED;

    public const STATUS_PENDING = ScheduleBarangRequest::STATUS_PENDING;

    public const STATUS_CANCELLED = ScheduleBarangRequest::STATUS_CANCELLED;

    /**
     * @return array<string, mixed>
     */
    public static function make(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        return app(ScheduleBarangService::class)->state(
            $user ?? auth()->user(),
            $year,
            $plant,
        );
    }
}
