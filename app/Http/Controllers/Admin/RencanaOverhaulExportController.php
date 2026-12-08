<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportRencanaOverhaulExcelRequest;
use App\Services\RencanaOverhaulExcelExporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RencanaOverhaulExportController extends Controller
{
    public function __construct(private readonly RencanaOverhaulExcelExporter $exporter) {}

    public function excel(ExportRencanaOverhaulExcelRequest $request): StreamedResponse
    {
        $payload = $request->validated();
        $spreadsheet = $this->exporter->build($payload, $request->user()?->name);

        return response()->streamDownload(
            fn () => $this->exporter->save($spreadsheet, 'php://output'),
            $this->exporter->filename($payload),
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-store, private',
            ]
        );
    }
}
