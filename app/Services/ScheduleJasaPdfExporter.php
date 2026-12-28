<?php

namespace App\Services;

use App\Models\ScheduleJasaNote;
use App\Models\ScheduleJasaRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

/**
 * Ekspor PDF (DomPDF) untuk seluruh tab Rencana Kerja Jasa & Catatan.
 */
class ScheduleJasaPdfExporter
{
    private const STATUS_LABELS = [
        ScheduleJasaRequest::STATUS_APPROVED => 'Disetujui',
        ScheduleJasaRequest::STATUS_PENDING => 'Menunggu',
        ScheduleJasaRequest::STATUS_CANCELLED => 'Dibatalkan',
        'PGO' => 'PGO',
        'TS' => 'TS',
        'BMS' => 'BMS',
    ];

    private const NOTE_STATUS_LABELS = [
        ScheduleJasaNote::STATUS_PENDING => 'Menunggu',
        ScheduleJasaNote::STATUS_IN_PROGRESS => 'Diproses',
        ScheduleJasaNote::STATUS_DONE => 'Selesai',
        ScheduleJasaNote::STATUS_IMPORTANT => 'Penting',
    ];

    public function __construct(private readonly ScheduleJasaService $service) {}

    public function build(
        string $tab,
        int $year,
        ?string $plant = null,
        ?string $search = null,
        string $mode = 'summary',
        ?string $scope = null,
        ?int $referenceId = null,
    ): DomPdfWrapper {
        $payload = $this->prepareTable($tab, $year, $plant, $search, $mode, $scope, $referenceId);

        return Pdf::loadView('pdf.schedule-jasa-report', [
            'title' => $payload['title'],
            'subtitle' => 'Rencana Kerja Jasa · PT Semen Tonasa'
                .($plant ? " · Plant {$plant}" : ' · Semua Plant')
                .' · Dicetak '.now()->format('d/m/Y H:i'),
            'headers' => $payload['headers'],
            'rows' => $payload['rows'],
            'numericColumns' => $payload['numericColumns'],
            'compactFont' => $payload['compactFont'],
        ])->setPaper('a4', $payload['orientation']);
    }

    public function filename(string $tab, int $year): string
    {
        return sprintf('rencana-kerja-jasa-%s-%d-%s.pdf', $tab, $year, now()->format('Ymd-His'));
    }

    /**
     * @return array{
     *     title: string,
     *     headers: array<int, string>,
     *     rows: array<int, array<int, string>>,
     *     numericColumns: array<int, int>,
     *     orientation: string,
     *     compactFont: bool
     * }
     */
    private function prepareTable(
        string $tab,
        int $year,
        ?string $plant,
        ?string $search,
        string $mode,
        ?string $scope,
        ?int $referenceId,
    ): array {
        if ($tab === 'notes') {
            $notes = $this->service->queryNotes($scope ?: ScheduleJasaNote::SCOPE_IMPORTANT, $referenceId, $search);

            return [
                'title' => 'Catatan Rencana Kerja Jasa',
                'headers' => ['No.', 'Tanggal', 'Informasi / Catatan', 'Status'],
                'rows' => $notes->values()->map(static fn (ScheduleJasaNote $note, int $index) => [
                    (string) ($index + 1),
                    $note->note_date?->format('d/m/Y') ?? '—',
                    $note->content,
                    self::NOTE_STATUS_LABELS[$note->status] ?? $note->status,
                ])->all(),
                'numericColumns' => [],
                'orientation' => 'portrait',
                'compactFont' => false,
            ];
        }

        if ($tab === 'budget-manager') {
            $budgets = $this->service->filteredBudgets($year, $plant, $search);

            return [
                'title' => "Daftar Pagu Rencana Anggaran Jasa {$year}",
                'headers' => ['No.', 'Unit Kerja', 'Pabrik', 'Rencana Anggaran (Rp)'],
                'rows' => $budgets->values()->map(fn ($budget, int $index) => [
                    (string) ($index + 1),
                    $budget->unit,
                    $budget->plant,
                    $this->rupiah($budget->amount),
                ])->all(),
                'numericColumns' => [3],
                'orientation' => 'portrait',
                'compactFont' => false,
            ];
        }

        if ($tab === 'anggaran') {
            $recap = $this->service->filteredBudgetRecap($year, $plant, $search);

            return [
                'title' => "Rencana Anggaran Unit Kerja Jasa {$year}",
                'headers' => ['No.', 'Pabrik', 'Unit Kerja', 'Rencana Anggaran', 'Ajuan', '% Ajuan', 'Status', 'Disetujui', '% Disetujui', 'Status'],
                'rows' => array_map(fn (array $entry, int $index) => [
                    (string) ($index + 1),
                    $entry['plant'],
                    $entry['unit'],
                    $this->rupiah($entry['planned']),
                    $this->rupiah($entry['requested']),
                    $entry['requested_percent'] !== null ? number_format((float) $entry['requested_percent'], 1, ',', '.').'%' : '—',
                    $entry['requested_status'],
                    $this->rupiah($entry['approved']),
                    $entry['approved_percent'] !== null ? number_format((float) $entry['approved_percent'], 1, ',', '.').'%' : '—',
                    $entry['approved_status'],
                ], $recap, array_keys($recap)),
                'numericColumns' => [3, 4, 5, 7, 8],
                'orientation' => 'landscape',
                'compactFont' => true,
            ];
        }

        $items = $this->service->filteredRequests($tab, $year, $plant, $search);
        $evaluated = in_array($tab, ['disetujui', 'intern'], true);
        $title = match ($tab) {
            'disetujui' => "Ajuan Jasa Disetujui {$year}",
            'intern' => "Ajuan Jasa Dikerjakan PGO & TS {$year}",
            'dibatalkan' => "Ajuan Jasa Dibatalkan {$year}",
            default => $mode === 'detail' ? "Rekap Rincian Ajuan Jasa {$year}" : "Rekap Ajuan Jasa {$year}",
        };

        $headers = [
            'No.', 'Pabrik', 'Unit Kerja', 'Notifikasi', 'Program Kerja',
            $evaluated ? 'Durasi Disetujui' : 'Durasi', 'UoM',
            $evaluated ? 'Qty Disetujui' : 'Qty', 'UoM',
            'Harga Satuan', 'Total Harga',
        ];
        if (in_array($tab, ['intern', 'rekap'], true)) {
            $headers[] = 'Status';
        }
        if (in_array($tab, ['disetujui', 'rekap'], true)) {
            $headers[] = 'Proses Pengadaan';
        }

        $rows = $items->values()->map(function (ScheduleJasaRequest $item, int $index) use ($tab, $evaluated): array {
            $line = [
                (string) ($index + 1),
                $item->plant,
                $item->unit,
                $item->notification ?: '—',
                $item->description ?: '—',
                $this->number($evaluated ? ($item->duration_approved ?? 0) : ($item->duration ?? 0)),
                ($evaluated ? $item->uom_duration_approved : $item->uom_duration) ?: '—',
                $this->number($evaluated ? ($item->qty_approved ?? 0) : ($item->qty ?? 0)),
                ($evaluated ? $item->uom_qty_approved : $item->uom_qty) ?: '—',
                $this->rupiah($evaluated ? ($item->price_approved ?? $item->price) : $item->price),
                $this->rupiah($evaluated ? $item->evaluated_total_price : $item->total_price),
            ];
            if (in_array($tab, ['intern', 'rekap'], true)) {
                $line[] = $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status);
            }
            if (in_array($tab, ['disetujui', 'rekap'], true)) {
                $line[] = $item->process ?: '—';
            }

            return $line;
        })->all();

        return [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'numericColumns' => [5, 7, 9, 10],
            'orientation' => 'landscape',
            'compactFont' => true,
        ];
    }

    private function rupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
