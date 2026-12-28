<?php

namespace App\Http\Controllers\Admin\Schedule\Barang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Barang\ExportBarangRequest;
use App\Services\ScheduleBarangExcelExporter;
use App\Services\ScheduleBarangPdfExporter;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ScheduleBarangExportController extends Controller
{
    private const LOG_CHANNEL = 'schedule_barang';

    public function __construct(
        private readonly ScheduleBarangExcelExporter $excelExporter,
        private readonly ScheduleBarangPdfExporter $pdfExporter,
    ) {}

    public function excel(ExportBarangRequest $request): Response
    {
        $validated = $request->validated();
        $tab = $validated['tab'];
        $year = isset($validated['year']) ? (int) $validated['year'] : (int) now()->year;
        $mode = $validated['mode'] ?? 'summary';

        try {
            $spreadsheet = $this->excelExporter->build(
                $tab,
                $year,
                $validated['plant'] ?? null,
                $validated['search'] ?? null,
                $mode,
                $validated['scope'] ?? null,
                isset($validated['reference_id']) ? (int) $validated['reference_id'] : null,
                $request->user()?->name,
            );

            return response()->streamDownload(
                fn () => $this->excelExporter->save($spreadsheet, 'php://output'),
                $this->excelExporter->filename($tab, $year, $mode),
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Cache-Control' => 'no-store, private',
                    'X-Content-Type-Options' => 'nosniff',
                ]
            );
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja barang: ekspor Excel gagal', [
                'user_id' => $request->user()?->id,
                'tab' => $tab,
                'year' => $year,
                'error' => $exception->getMessage(),
                'location' => $exception->getFile().':'.$exception->getLine(),
            ]);

            return response()->json([
                'message' => 'Gagal membuat file Excel. Silakan coba lagi.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function pdf(ExportBarangRequest $request): Response
    {
        $validated = $request->validated();
        $tab = $validated['tab'];
        $year = isset($validated['year']) ? (int) $validated['year'] : (int) now()->year;
        $mode = $validated['mode'] ?? 'summary';

        try {
            $pdf = $this->pdfExporter->build(
                $tab,
                $year,
                $validated['plant'] ?? null,
                $validated['search'] ?? null,
                $mode,
                $validated['scope'] ?? null,
                isset($validated['reference_id']) ? (int) $validated['reference_id'] : null,
            );

            $filename = $this->pdfExporter->filename($tab, $year);
            $output = $pdf->output();
            $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

            return response($output, Response::HTTP_OK, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja barang: ekspor PDF gagal', [
                'user_id' => $request->user()?->id,
                'tab' => $tab,
                'year' => $year,
                'error' => $exception->getMessage(),
                'location' => $exception->getFile().':'.$exception->getLine(),
            ]);

            return response()->json([
                'message' => 'Gagal membuat file PDF. Silakan coba lagi.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
