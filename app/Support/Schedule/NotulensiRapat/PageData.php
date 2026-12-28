<?php

namespace App\Support\Schedule\NotulensiRapat;

use App\Models\User;
use App\Services\ScheduleNotulensiRapatService;

/**
 * Bootstrap data awal untuk modul Rencana Kerja > Notulensi Rapat (Persiapan, Overhaul, & TOR).
 * Murni ditarik dari database via ScheduleNotulensiRapatService — tanpa data dummy.
 */
class PageData
{
    /**
     * @return array<string, mixed>
     */
    public static function make(?User $user = null, ?int $year = null, ?string $plant = null): array
    {
        return app(ScheduleNotulensiRapatService::class)->state($user, $year, $plant);
    }
}
