<?php

namespace App\Services;

use App\Models\ScheduleBarangNote;
use App\Models\ScheduleBarangRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

/**
 * Ekspor PDF (DomPDF) untuk seluruh tab Rencana Kerja Barang & Catatan.
 */
class ScheduleBarangPdfExporter
{
    private const STATUS_LABELS = [
        ScheduleBarangRequest::STATUS_APPROVED => 'Disetujui',
        ScheduleBarangRequest::STATUS_PENDING => 'Menunggu',
        ScheduleBarangRequest::STATUS_CANCELLED => 'Dibatalkan',
    ];

    private const NOTE_STATUS_LABELS = [
        ScheduleBarangNote::STATUS_PENDING => 'Menunggu',
        ScheduleBarangNote::STATUS_IN_PROGRESS => 'Diproses',
        ScheduleBarangNote::STATUS_DONE => 'Selesai',
        ScheduleBarangNote::STATUS_IMPORTANT => 'Penting',
    ];

    public function __construct(private readonly ScheduleBarangService $service) {}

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

        return Pdf::loadView('pdf.schedule-barang-report', [
            'title' => $payload['title'],
            'subtitle' => 'Rencana Kerja Barang · PT Semen Tonasa'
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
        return sprintf('rencana-kerja-barang-%s-%d-%s.pdf', $tab, $year, now()->format('Ymd-His'));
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
            $notes = $this->service->queryNotes($scope ?: ScheduleBarangNote::SCOPE_IMPORTANT, $referenceId, $search);

            return [
                'title' => 'Catatan Rencana Kerja Barang',
                'headers' => ['No.', 'Tanggal', 'Informasi / Catatan', 'Status'],
                'rows' => $notes->values()->map(static fn (ScheduleBarangNote $note, int $index) => [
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
                'title' => "Daftar Pagu Rencana Anggaran Barang {$year}",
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
                'title' => "Rencana Anggaran Unit Kerja Barang {$year}",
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
            'disetujui' => "Ajuan Barang Disetujui {$year}",
            'dibatalkan' => "Ajuan Barang Dibatalkan {$year}",
            default => $mode === 'detail' ? "Rekap Rincian Ajuan Barang {$year}" : "Rekap Ajuan Barang {$year}",
        };

        $headers = ['No.', 'Pabrik', 'Unit Kerja', 'No. Material', 'Deskripsi Singkat Material', $approved ? 'Qty Disetujui' : 'Qty', 'Satuan', 'Harga Satuan', 'Total Harga'];
        if ($tab === 'rekap') {
            $headers[] = 'Status';
        }
        if ($tab !== 'dibatalkan') {
            $headers[] = 'Tahap';
        }
        if ($tab === 'rekap' && $mode === 'detail') {
            $headers[] = 'Status BOM';
            $headers[] = 'No. PO';
        }

        $rows = $items->values()->map(function (ScheduleBarangRequest $item, int $index) use ($tab, $approved, $mode): array {
            $line = [
                (string) ($index + 1),
                $item->plant,
                $item->unit,
                $item->material_no ?: '—',
                $item->short_text ?: '—',
                $this->number($approved ? ($item->qty_approved ?? 0) : ($item->qty ?? 0)),
                $item->uom ?: '—',
                $this->rupiah($approved ? ($item->price_approved ?? $item->price) : $item->price),
                $this->rupiah($approved ? $item->approved_total_price : $item->total_price),
            ];
            if ($tab === 'rekap') {
                $line[] = $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status);
            }
            if ($tab !== 'dibatalkan') {
                $line[] = ($item->is_draft || $item->status === ScheduleBarangRequest::STATUS_CANCELLED) ? '—' : ($item->stage ?: '—');
            }
            if ($tab === 'rekap' && $mode === 'detail') {
                $line[] = $item->bom_status ?: '—';
                $line[] = $item->po_ref ?: '—';
            }

            return $line;
        })->all();

        return [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'numericColumns' => [5, 7, 8],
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
