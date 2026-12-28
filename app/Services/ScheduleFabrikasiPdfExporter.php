<?php

namespace App\Services;

use App\Models\ScheduleFabrikasiNote;
use App\Models\ScheduleFabrikasiRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

/**
 * Ekspor PDF (DomPDF) untuk seluruh tab Rencana Kerja Fabrikasi & Catatan.
 */
class ScheduleFabrikasiPdfExporter
{
    private const STATUS_LABELS = [
        ScheduleFabrikasiRequest::STATUS_APPROVED => 'Disetujui',
        ScheduleFabrikasiRequest::STATUS_PENDING => 'Menunggu',
        ScheduleFabrikasiRequest::STATUS_CANCELLED => 'Dibatalkan',
    ];

    private const NOTE_STATUS_LABELS = [
        ScheduleFabrikasiNote::STATUS_PENDING => 'Menunggu',
        ScheduleFabrikasiNote::STATUS_IN_PROGRESS => 'Diproses',
        ScheduleFabrikasiNote::STATUS_DONE => 'Selesai',
        ScheduleFabrikasiNote::STATUS_IMPORTANT => 'Penting',
    ];

    public function __construct(private readonly ScheduleFabrikasiService $service) {}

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

        return Pdf::loadView('pdf.schedule-fabrikasi-report', [
            'title' => $payload['title'],
            'subtitle' => 'Rencana Kerja Fabrikasi · PT Semen Tonasa'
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
        return sprintf('rencana-kerja-fabrikasi-%s-%d-%s.pdf', $tab, $year, now()->format('Ymd-His'));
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
            $notes = $this->service->queryNotes($scope ?: ScheduleFabrikasiNote::SCOPE_IMPORTANT, $referenceId, $search);

            return [
                'title' => 'Catatan Rencana Kerja Fabrikasi',
                'headers' => ['No.', 'Tanggal', 'Informasi / Catatan', 'Status'],
                'rows' => $notes->values()->map(static fn (ScheduleFabrikasiNote $note, int $index) => [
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
                'title' => "Daftar Pagu Rencana Anggaran Fabrikasi {$year}",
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
                'title' => "Rencana Anggaran Unit Kerja Fabrikasi {$year}",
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
        $approved = $tab === 'disetujui';
        $title = match ($tab) {
            'disetujui' => "Ajuan Fabrikasi Disetujui {$year}",
            'dibatalkan' => "Ajuan Fabrikasi Dibatalkan {$year}",
            default => $mode === 'detail' ? "Rekap Rincian Ajuan Fabrikasi {$year}" : "Rekap Ajuan Fabrikasi {$year}",
        };

        $headers = [
            'No.', 'Pabrik', 'Unit Kerja', 'Notifikasi', 'No. Material', 'Short Text Material',
            $approved ? 'Qty Disetujui' : 'Qty', 'UoM', 'Harga Satuan', 'Total Harga', 'Ajuan', 'Eksekutor',
        ];
        if ($tab === 'rekap') {
            $headers[] = 'Status';
        }

        $rows = $items->values()->map(function (ScheduleFabrikasiRequest $item, int $index) use ($tab, $approved): array {
            $line = [
                (string) ($index + 1),
                $item->plant,
                $item->unit,
                $item->notification ?: '—',
                $item->material_no ?: '—',
                $item->short_text ?: '—',
                $this->number($approved ? ($item->qty_approved ?? 0) : ($item->qty ?? 0)),
                $item->uom ?: '—',
                $this->rupiah($approved ? ($item->price_approved ?? $item->price) : $item->price),
                $this->rupiah($approved ? $item->approved_total_price : $item->total_price),
                $item->work_type ?: '—',
                $item->executor ?: '—',
            ];
            if ($tab === 'rekap') {
                $line[] = $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status);
            }

            return $line;
        })->all();

        return [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'numericColumns' => [6, 8, 9],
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
