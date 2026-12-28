<?php

namespace App\Http\Controllers\Admin\Schedule\Capex;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Capex\ExportCapexRequest;
use App\Services\ScheduleCapexExcelExporter;
use App\Services\ScheduleCapexPdfExporter;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ScheduleCapexExportController extends Controller
{
    private const LOG_CHANNEL = 'schedule_capex';

    public function __construct(
        private readonly ScheduleCapexExcelExporter $excelExporter,
        private readonly ScheduleCapexPdfExporter $pdfExporter,
    ) {}

    public function excel(ExportCapexRequest $request): Response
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
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja capex: ekspor Excel gagal', [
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

    public function pdf(ExportCapexRequest $request): Response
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
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja capex: ekspor PDF gagal', [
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
