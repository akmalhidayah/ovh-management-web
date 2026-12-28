<?php

namespace App\Services;

use App\Models\ScheduleJasaBudget;
use App\Models\ScheduleJasaNote;
use App\Models\ScheduleJasaRequest;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ekspor Excel (.xlsx) untuk seluruh tab Rencana Kerja Jasa:
 * Disetujui, Dikerjakan PGO & TS, Dibatalkan, Rekap Ajuan (ringkas & rincian 26 kolom),
 * Rencana Anggaran Unit Kerja, Kelola Anggaran, dan Catatan.
 */
class ScheduleJasaExcelExporter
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
        ?string $author = null,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($author ?: 'Overhaul Management System')
            ->setTitle($this->titleFor($tab, $year, $mode));
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        if ($tab === 'notes') {
            $notes = $this->service->queryNotes($scope ?: ScheduleJasaNote::SCOPE_IMPORTANT, $referenceId, $search);
            $this->buildNotesSheet($spreadsheet, $notes);
        } elseif ($tab === 'budget-manager') {
            $budgets = $this->service->filteredBudgets($year, $plant, $search);
            $this->buildBudgetManagerSheet($spreadsheet, $budgets, $year, $plant);
        } elseif ($tab === 'anggaran') {
            $recap = $this->service->filteredBudgetRecap($year, $plant, $search);
            $this->buildBudgetRecapSheet($spreadsheet, $recap, $year, $plant);
        } elseif ($tab === 'rekap' && $mode === 'detail') {
            $rows = $this->service->filteredRequests($tab, $year, $plant, $search);
            $this->buildDetailedRequestsSheet($spreadsheet, $rows, $year, $plant);
        } else {
            $rows = $this->service->filteredRequests($tab, $year, $plant, $search);
            $this->buildSummaryRequestsSheet($spreadsheet, $rows, $tab, $year, $plant);
        }

        return $spreadsheet;
    }

    public function save(Spreadsheet $spreadsheet, string $target): void
    {
        (new Xlsx($spreadsheet))->save($target);
        $spreadsheet->disconnectWorksheets();
    }

    public function filename(string $tab, int $year, string $mode = 'summary'): string
    {
        $suffix = $tab === 'rekap' && $mode === 'detail' ? 'rekap-rincian-26' : $tab;

        return sprintf('rencana-kerja-jasa-%s-%d-%s.xlsx', $suffix, $year, now()->format('Ymd-His'));
    }

    /**
     * @param  Collection<int, ScheduleJasaRequest>  $rows
     */
    private function buildSummaryRequestsSheet(
        Spreadsheet $spreadsheet,
        Collection $rows,
        string $tab,
        int $year,
        ?string $plant,
    ): void {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ajuan Jasa');

        $evaluated = in_array($tab, ['disetujui', 'intern'], true);
        $columns = [
            ['No.', 6, 'int'],
            ['Pabrik', 14, 'string'],
            ['Unit Kerja', 28, 'string'],
            ['Notifikasi', 16, 'string'],
            ['Program Kerja', 38, 'string'],
            [$evaluated ? 'Durasi Disetujui' : 'Durasi', 14, 'number'],
            ['UoM Durasi', 12, 'string'],
            [$evaluated ? 'Qty Disetujui' : 'Qty', 12, 'number'],
            ['UoM Qty', 10, 'string'],
            ['Harga Satuan (Rp)', 18, 'currency'],
            ['Total Harga (Rp)', 20, 'currency'],
        ];
        if (in_array($tab, ['intern', 'rekap'], true)) {
            $columns[] = ['Status Ajuan', 14, 'string'];
        }
        if (in_array($tab, ['disetujui', 'rekap'], true)) {
            $columns[] = ['Proses Pengadaan', 20, 'string'];
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($columns));
        $this->writeTitleBanner($sheet, $this->titleFor($tab, $year, 'summary'), $plant, $lastCol);

        foreach ($columns as $idx => [$label, $width]) {
            $letter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue([$idx + 1, 4], $label);
            $sheet->getColumnDimension($letter)->setWidth($width);
        }
        $this->styleHeaderRange($sheet, "A4:{$lastCol}4", '102343');

        $rowNum = 5;
        foreach ($rows as $index => $item) {
            $values = [
                $index + 1,
                $item->plant,
                $item->unit,
                $item->notification ?? '',
                $item->description ?? '',
                $evaluated ? $item->duration_approved : $item->duration,
                $evaluated ? ($item->uom_duration_approved ?? '') : ($item->uom_duration ?? ''),
                $evaluated ? $item->qty_approved : $item->qty,
                $evaluated ? ($item->uom_qty_approved ?? '') : ($item->uom_qty ?? ''),
                $evaluated ? ($item->price_approved ?? $item->price) : $item->price,
                $evaluated ? $item->evaluated_total_price : $item->total_price,
            ];
            if (in_array($tab, ['intern', 'rekap'], true)) {
                $values[] = $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status);
            }
            if (in_array($tab, ['disetujui', 'rekap'], true)) {
                $values[] = $item->process ?? '';
            }

            foreach ($values as $colIdx => $val) {
                $this->writeTypedCell($sheet, $colIdx + 1, $rowNum, $val, $columns[$colIdx][2]);
            }
            $rowNum++;
        }

        if ($rows->isEmpty()) {
            $sheet->setCellValue('A5', 'Belum ada data ajuan jasa.');
            $sheet->mergeCells("A5:{$lastCol}5");
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * Ekspor 26 kolom rincian lengkap (No. + 7 Lokasi + 8 Order + 10 Evaluasi = 26 kolom, A..Z).
     *
     * @param  Collection<int, ScheduleJasaRequest>  $rows
     */
    private function buildDetailedRequestsSheet(
        Spreadsheet $spreadsheet,
        Collection $rows,
        int $year,
        ?string $plant,
    ): void {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Rincian 26 Kolom');

        $groups = [
            ['Lokasi & Unit Kerja', '102343', [
                ['Tahun', 'year', 8, 'int'],
                ['Pabrik', 'plant', 14, 'string'],
                ['Area', 'area', 16, 'string'],
                ['Functional Location', 'functional_location', 22, 'string'],
                ['Nama Peralatan', 'equipment_name', 24, 'string'],
                ['ID Peralatan', 'equipment_id', 16, 'string'],
                ['Unit Kerja', 'unit', 28, 'string'],
            ]],
            ['Order Permintaan', '175072', [
                ['Notifikasi', 'notification', 16, 'string'],
                ['Program Kerja', 'description', 36, 'string'],
                ['Durasi', 'duration', 12, 'number'],
                ['UoM Durasi', 'uom_duration', 12, 'string'],
                ['Quantity', 'qty', 12, 'number'],
                ['UoM Qty', 'uom_qty', 10, 'string'],
                ['Harga Satuan (Rp)', 'price', 18, 'currency'],
                ['Total Harga (Rp)', 'total_price', 20, 'currency'],
            ]],
            ['Evaluasi', '116761', [
                ['Durasi Disetujui', 'duration_approved', 14, 'number'],
                ['UoM Durasi Disetujui', 'uom_duration_approved', 14, 'string'],
                ['Qty Disetujui', 'qty_approved', 12, 'number'],
                ['UoM Qty Disetujui', 'uom_qty_approved', 12, 'string'],
                ['Harga Satuan Disetujui (Rp)', 'price_approved', 18, 'currency'],
                ['Total Harga Disetujui (Rp)', 'evaluated_total_price', 20, 'currency'],
                ['Status Ajuan', 'status', 14, 'string'],
                ['Proses Pengadaan', 'process', 20, 'string'],
                ['Rincian Lingkup Pekerjaan', 'detail', 34, 'string'],
                ['Catatan Evaluasi', 'evaluation_note', 34, 'string'],
            ]],
        ];

        $flatColumns = [];
        foreach ($groups as [, , $cols]) {
            foreach ($cols as $col) {
                $flatColumns[] = $col;
            }
        }

        $totalCols = 1 + count($flatColumns); // 26 kolom (A..Z)
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $this->writeTitleBanner($sheet, $this->titleFor('rekap', $year, 'detail'), $plant, $lastCol);

        $sheet->setCellValue('A4', 'No.');
        $sheet->mergeCells('A4:A5');
        $sheet->getColumnDimension('A')->setWidth(6);
        $this->styleHeaderRange($sheet, 'A4:A5', '102343');

        $cursor = 2;
        foreach ($groups as [$groupTitle, $color, $cols]) {
            $startLetter = Coordinate::stringFromColumnIndex($cursor);
            $endLetter = Coordinate::stringFromColumnIndex($cursor + count($cols) - 1);
            $sheet->setCellValue([$cursor, 4], $groupTitle);
            $sheet->mergeCells("{$startLetter}4:{$endLetter}4");
            $this->styleHeaderRange($sheet, "{$startLetter}4:{$endLetter}4", $color);

            foreach ($cols as $offset => [$label, , $width]) {
                $colIdx = $cursor + $offset;
                $letter = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->setCellValue([$colIdx, 5], $label);
                $sheet->getColumnDimension($letter)->setWidth($width);
            }
            $this->styleHeaderRange($sheet, "{$startLetter}5:{$endLetter}5", '102343');
            $cursor += count($cols);
        }

        $rowNum = 6;
        foreach ($rows as $index => $item) {
            $this->writeTypedCell($sheet, 1, $rowNum, $index + 1, 'int');

            foreach ($flatColumns as $colOffset => [, $field, , $type]) {
                $value = match ($field) {
                    'status' => $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status),
                    'evaluated_total_price' => ScheduleJasaRequest::hasEvaluationStatus($item->status) && ! $item->is_draft
                        ? $item->evaluated_total_price
                        : null,
                    default => $item->{$field},
                };
                $this->writeTypedCell($sheet, $colOffset + 2, $rowNum, $value, $type);
            }
            $rowNum++;
        }

        if ($rows->isEmpty()) {
            $sheet->setCellValue('A6', 'Belum ada data ajuan jasa.');
            $sheet->mergeCells("A6:{$lastCol}6");
            $rowNum = 7;
        }

        $this->finalizeSheet($sheet, 5, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE, 4);
    }

    /**
     * @param  array<int, array<string, mixed>>  $recap
     */
    private function buildBudgetRecapSheet(Spreadsheet $spreadsheet, array $recap, int $year, ?string $plant): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rencana Anggaran');

        $columns = [
            ['No.', 6, 'int'],
            ['Pabrik', 15, 'string'],
            ['Unit Kerja', 32, 'string'],
            ['Rencana Anggaran (Rp)', 22, 'currency'],
            ['Ajuan (Rp)', 20, 'currency'],
            ['Persentase Ajuan', 16, 'string'],
            ['Status Ajuan', 18, 'string'],
            ['Disetujui (Rp)', 20, 'currency'],
            ['Persentase Disetujui', 18, 'string'],
            ['Status Disetujui', 18, 'string'],
        ];
        $lastCol = Coordinate::stringFromColumnIndex(count($columns));
        $this->writeTitleBanner($sheet, $this->titleFor('anggaran', $year, 'summary'), $plant, $lastCol);

        foreach ($columns as $idx => [$label, $width]) {
            $letter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue([$idx + 1, 4], $label);
            $sheet->getColumnDimension($letter)->setWidth($width);
        }
        $this->styleHeaderRange($sheet, 'A4:G4', '102343');
        $this->styleHeaderRange($sheet, 'H4:J4', '12686E');

        $rowNum = 5;
        foreach ($recap as $index => $entry) {
            $values = [
                $index + 1,
                $entry['plant'],
                $entry['unit'],
                $entry['planned'],
                $entry['requested'],
                $entry['requested_percent'] !== null ? number_format((float) $entry['requested_percent'], 1, ',', '.').'%' : '—',
                $entry['requested_status'],
                $entry['approved'],
                $entry['approved_percent'] !== null ? number_format((float) $entry['approved_percent'], 1, ',', '.').'%' : '—',
                $entry['approved_status'],
            ];
            foreach ($values as $colIdx => $val) {
                $this->writeTypedCell($sheet, $colIdx + 1, $rowNum, $val, $columns[$colIdx][2]);
            }
            $rowNum++;
        }

        if ($recap === []) {
            $sheet->setCellValue('A5', 'Belum ada data rencana anggaran jasa.');
            $sheet->mergeCells("A5:{$lastCol}5");
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * @param  Collection<int, ScheduleJasaBudget>  $budgets
     */
    private function buildBudgetManagerSheet(Spreadsheet $spreadsheet, Collection $budgets, int $year, ?string $plant): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Pagu Anggaran');

        $columns = [
            ['No.', 6, 'int'],
            ['Unit Kerja', 36, 'string'],
            ['Pabrik', 18, 'string'],
            ['Rencana Anggaran (Rp)', 24, 'currency'],
        ];
        $lastCol = 'D';
        $this->writeTitleBanner($sheet, $this->titleFor('budget-manager', $year, 'summary'), $plant, $lastCol);

        foreach ($columns as $idx => [$label, $width]) {
            $letter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue([$idx + 1, 4], $label);
            $sheet->getColumnDimension($letter)->setWidth($width);
        }
        $this->styleHeaderRange($sheet, 'A4:D4', '102343');

        $rowNum = 5;
        foreach ($budgets as $index => $budget) {
            $this->writeTypedCell($sheet, 1, $rowNum, $index + 1, 'int');
            $this->writeTypedCell($sheet, 2, $rowNum, $budget->unit, 'string');
            $this->writeTypedCell($sheet, 3, $rowNum, $budget->plant, 'string');
            $this->writeTypedCell($sheet, 4, $rowNum, $budget->amount, 'currency');
            $rowNum++;
        }

        if ($budgets->isEmpty()) {
            $sheet->setCellValue('A5', 'Belum ada pagu rencana anggaran jasa.');
            $sheet->mergeCells('A5:D5');
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_PORTRAIT);
    }

    /**
     * @param  Collection<int, ScheduleJasaNote>  $notes
     */
    private function buildNotesSheet(Spreadsheet $spreadsheet, Collection $notes): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Catatan Jasa');

        $columns = [
            ['No.', 6, 'int'],
            ['Tanggal', 15, 'date'],
            ['Informasi / Catatan', 68, 'string'],
            ['Status', 16, 'string'],
        ];
        $lastCol = 'D';
        $this->writeTitleBanner($sheet, 'Catatan Rencana Kerja Jasa', null, $lastCol);

        foreach ($columns as $idx => [$label, $width]) {
            $letter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue([$idx + 1, 4], $label);
            $sheet->getColumnDimension($letter)->setWidth($width);
        }
        $this->styleHeaderRange($sheet, 'A4:D4', '102343');

        $rowNum = 5;
        foreach ($notes as $index => $note) {
            $this->writeTypedCell($sheet, 1, $rowNum, $index + 1, 'int');
            $this->writeTypedCell($sheet, 2, $rowNum, $note->note_date?->format('Y-m-d'), 'date');
            $this->writeTypedCell($sheet, 3, $rowNum, $note->content, 'string');
            $this->writeTypedCell($sheet, 4, $rowNum, self::NOTE_STATUS_LABELS[$note->status] ?? $note->status, 'string');
            $rowNum++;
        }

        if ($notes->isEmpty()) {
            $sheet->setCellValue('A5', 'Belum ada catatan.');
            $sheet->mergeCells('A5:D5');
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_PORTRAIT);
    }

    private function writeTitleBanner($sheet, string $title, ?string $plant, string $lastCol): void
    {
        $subtitle = 'Rencana Kerja Jasa PT Semen Tonasa'
            .($plant ? " · Plant {$plant}" : ' · Semua Plant')
            .' · Diekspor '.now()->format('d/m/Y H:i');

        $sheet->setCellValueExplicit('A1', $title, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', $subtitle, DataType::TYPE_STRING);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('102343');
        $sheet->getStyle('A2')->getFont()->getColor()->setRGB('53667D');
    }

    private function styleHeaderRange($sheet, string $range, string $rgb): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rgb]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
    }

    private function writeTypedCell($sheet, int $colIndex, int $row, mixed $value, string $type): void
    {
        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
        $coordinate = "{$colLetter}{$row}";

        if ($value === null || $value === '') {
            $sheet->setCellValueExplicit($coordinate, '', DataType::TYPE_STRING);

            return;
        }

        if ($type === 'int') {
            $sheet->setCellValue($coordinate, (int) $value);
            $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            return;
        }

        if ($type === 'number') {
            $sheet->setCellValue($coordinate, (float) $value);
            $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            return;
        }

        if ($type === 'currency') {
            $sheet->setCellValue($coordinate, (float) $value);
            $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            return;
        }

        if ($type === 'date') {
            try {
                $sheet->setCellValue($coordinate, ExcelDate::PHPToExcel(new DateTimeImmutable((string) $value)));
                $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            } catch (\Throwable) {
                $sheet->setCellValueExplicit($coordinate, (string) $value, DataType::TYPE_STRING);
            }

            return;
        }

        // Tulis seluruh teks secara eksplisit sebagai string agar aman dari formula injection Excel.
        $sheet->setCellValueExplicit($coordinate, (string) $value, DataType::TYPE_STRING);
    }

    private function finalizeSheet(
        $sheet,
        int $headerEndRow,
        int $lastRow,
        string $lastCol,
        string $orientation,
        int $headerStartRow = 4,
    ): void {
        $sheet->getStyle("A{$headerStartRow}:{$lastCol}{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setRGB('CBD6E3');

        $dataStart = $headerEndRow + 1;
        if ($lastRow >= $dataStart) {
            $sheet->getStyle("A{$dataStart}:{$lastCol}{$lastRow}")
                ->getAlignment()
                ->setVertical(Alignment::VERTICAL_TOP)
                ->setWrapText(true);
        }

        $sheet->freezePane("A{$dataStart}");
        $sheet->getPageSetup()
            ->setOrientation($orientation)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($headerStartRow, $headerEndRow);
    }

    private function titleFor(string $tab, int $year, string $mode): string
    {
        return match ($tab) {
            'disetujui' => "Ajuan Jasa Disetujui {$year}",
            'intern' => "Ajuan Jasa Dikerjakan PGO & TS {$year}",
            'dibatalkan' => "Ajuan Jasa Dibatalkan {$year}",
            'rekap' => $mode === 'detail' ? "Rekap Ajuan Jasa Lengkap (26 Kolom) {$year}" : "Rekap Ajuan Jasa {$year}",
            'anggaran' => "Rencana Anggaran Unit Kerja Jasa {$year}",
            'budget-manager' => "Daftar Pagu Rencana Anggaran Jasa {$year}",
            'notes' => 'Catatan Rencana Kerja Jasa',
            default => "Rencana Kerja Jasa {$year}",
        };
    }
}
