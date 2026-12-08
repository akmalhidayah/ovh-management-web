<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pelanggaran aturan bisnis Rencana Overhaul yang perlu dikembalikan ke pengguna
 * dengan status HTTP yang jelas (mis. 409 saat data diubah pengguna lain).
 */
class OverhaulPlanningException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $status = Response::HTTP_CONFLICT,
        private readonly string $reason = 'conflict',
    ) {
        parent::__construct($message);
    }

    public static function staleData(): self
    {
        return new self(
            'Jadwal ini sudah diubah pengguna lain sejak Anda membukanya. Pilih Segarkan lalu ulangi perubahan.',
            Response::HTTP_CONFLICT,
            'stale_data'
        );
    }

    public static function revisionLocked(int $revision, int $latest): self
    {
        return new self(
            "Revisi {$revision} sudah terkunci karena ada revisi {$latest}. Revisi lama hanya dapat dilihat.",
            Response::HTTP_CONFLICT,
            'revision_locked'
        );
    }

    public function status(): int
    {
        return $this->status;
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'reason' => $this->reason,
        ], $this->status);
    }
}
