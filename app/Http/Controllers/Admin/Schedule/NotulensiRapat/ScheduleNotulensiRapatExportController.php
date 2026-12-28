<?php

namespace App\Http\Controllers\Admin\Schedule\NotulensiRapat;

use App\Http\Controllers\Controller;
use App\Models\ScheduleMeetingMinute;
use App\Models\ScheduleMeetingTor;
use App\Services\ScheduleNotulensiMomPdfExporter;
use App\Services\ScheduleNotulensiTorPdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Ekspor PDF resmi server-side (DomPDF) untuk MOM (4 halaman) & TOR (2 halaman).
 */
class ScheduleNotulensiRapatExportController extends Controller
{
    private const LOG_CHANNEL = 'schedule_notulensi_rapat';

    public function __construct(
        private readonly ScheduleNotulensiMomPdfExporter $momExporter,
        private readonly ScheduleNotulensiTorPdfExporter $torExporter,
    ) {}

    public function momPdf(Request $request, ScheduleMeetingMinute $meeting): Response
    {
        try {
            $pdf = $this->momExporter->build($meeting);
            $filename = $this->momExporter->filename($meeting);
            $disposition = strtolower(trim((string) $request->query('disposition', 'attachment'))) === 'inline'
                ? 'inline'
                : 'attachment';

            return response($pdf->output(), Response::HTTP_OK, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Gagal mengekspor PDF MOM Notulensi Rapat', [
                'meeting_id' => $meeting->id,
                'user_id' => $request->user()?->id,
                'error' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            abort(Response::HTTP_INTERNAL_SERVER_ERROR, 'Gagal membuat dokumen PDF Notulen Rapat.');
        }
    }

    public function torPdf(Request $request, ScheduleMeetingTor $tor): Response
    {
        try {
            $pdf = $this->torExporter->build($tor);
            $filename = $this->torExporter->filename($tor);
            $disposition = strtolower(trim((string) $request->query('disposition', 'attachment'))) === 'inline'
                ? 'inline'
                : 'attachment';

            return response($pdf->output(), Response::HTTP_OK, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Gagal mengekspor PDF TOR Notulensi Rapat', [
                'tor_id' => $tor->id,
                'user_id' => $request->user()?->id,
                'error' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            abort(Response::HTTP_INTERNAL_SERVER_ERROR, 'Gagal membuat dokumen PDF Term of Reference (TOR).');
        }
    }
}
