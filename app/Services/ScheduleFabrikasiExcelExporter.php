<?php

namespace App\Services;

use App\Models\ScheduleFabrikasiBudget;
use App\Models\ScheduleFabrikasiMaterial;
use App\Models\ScheduleFabrikasiNote;
use App\Models\ScheduleFabrikasiRequest;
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
 * Ekspor Excel (.xlsx) untuk seluruh tab Rencana Kerja Fabrikasi:
 * Disetujui, Dibatalkan, Rekap Ajuan (ringkas & rincian lengkap 39 kolom data + No. = A..AN),
 * Rencana Anggaran Unit Kerja, Kelola Anggaran, dan Catatan.
 */
class ScheduleFabrikasiExcelExporter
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
        ?string $author = null,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($author ?: 'Overhaul Management System')
            ->setTitle($this->titleFor($tab, $year, $mode));
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        if ($tab === 'notes') {
            $notes = $this->service->queryNotes($scope ?: ScheduleFabrikasiNote::SCOPE_IMPORTANT, $referenceId, $search);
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
        $suffix = $tab === 'rekap' && $mode === 'detail' ? 'rekap-rincian' : $tab;

        return sprintf('rencana-kerja-fabrikasi-%s-%d-%s.xlsx', $suffix, $year, now()->format('Ymd-His'));
    }

    /**
     * @param  Collection<int, ScheduleFabrikasiRequest>  $rows
     */
    private function buildSummaryRequestsSheet(
        Spreadsheet $spreadsheet,
        Collection $rows,
        string $tab,
        int $year,
        ?string $plant,
    ): void {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ajuan Fabrikasi');

        $approved = $tab === 'disetujui';
        $columns = [
            ['No.', 6, 'int'],
            ['Pabrik', 14, 'string'],
            ['Unit Kerja', 28, 'string'],
            ['Notifikasi', 16, 'string'],
            ['No. Material Master / MDDS', 20, 'string'],
            ['Short Text Material', 36, 'string'],
            [$approved ? 'Qty Disetujui' : 'Qty', 12, 'number'],
            ['UoM', 10, 'string'],
            ['Harga Satuan (Rp)', 18, 'currency'],
            ['Total Harga (Rp)', 20, 'currency'],
            ['Ajuan', 16, 'string'],
            ['Eksekutor', 12, 'string'],
            ['Status Drawing', 16, 'string'],
        ];
        if ($tab === 'rekap') {
            $columns[] = ['Status Ajuan', 14, 'string'];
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
                $item->material_no ?? '',
                $item->short_text ?? '',
                $approved ? $item->qty_approved : $item->qty,
                $item->uom ?? '',
                $approved ? ($item->price_approved ?? $item->price) : $item->price,
                $approved ? $item->approved_total_price : $item->total_price,
                $item->work_type,
                $item->executor ?? '',
                $item->drawing_status,
            ];
            if ($tab === 'rekap') {
                $values[] = $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status);
            }

            foreach ($values as $colIdx => $val) {
                $this->writeTypedCell($sheet, $colIdx + 1, $rowNum, $val, $columns[$colIdx][2]);
            }
            $rowNum++;
        }

        if ($rows->isEmpty()) {
            $sheet->setCellValue('A5', 'Belum ada data ajuan fabrikasi.');
            $sheet->mergeCells("A5:{$lastCol}5");
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * Ekspor rincian lengkap 39 kolom data + No. = 40 kolom (A..AN), termasuk Scope Pekerjaan,
     * Eksekutor BMS/PKM, Kontak User, Status Drawing, dan ringkasan Rincian Kebutuhan Material.
     *
     * @param  Collection<int, ScheduleFabrikasiRequest>  $rows
     */
    private function buildDetailedRequestsSheet(
        Spreadsheet $spreadsheet,
        Collection $rows,
        int $year,
        ?string $plant,
    ): void {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Rincian Fabrikasi');

        $groups = [
            ['BOM & Identitas', '102343', [
                ['Pabrik', 'plant', 14, 'string'],
                ['Unit Kerja', 'unit', 28, 'string'],
                ['Unit Pabrik', 'plant_section', 12, 'string'],
                ['Program Kerja', 'program', 28, 'string'],
                ['ID Equipment BOM', 'equipment_id', 16, 'string'],
                ['Qty Equipment', 'qty_bom', 12, 'number'],
                ['UoM', 'uom_bom', 10, 'string'],
                ['MRP', 'mrp_type', 10, 'string'],
                ['Estimasi Pemakaian', 'usage_plan', 16, 'string'],
                ['Dikerjakan Oleh', 'executor', 14, 'string'],
                ['PIC User', 'pic_user', 20, 'string'],
                ['No. HP User', 'pic_phone', 16, 'string'],
            ]],
            ['Spesifikasi Teknis (Kajian Awal)', '175072', [
                ['Notifikasi', 'notification', 16, 'string'],
                ['Order', 'order_no', 14, 'string'],
                ['No. Reservasi', 'reservation', 14, 'string'],
                ['No. Material Master / MDDS', 'material_no', 20, 'string'],
                ['Short Text Material', 'short_text', 34, 'string'],
                ['Long Text Material', 'long_text', 36, 'string'],
                ['Scope Pekerjaan', 'scope_of_work', 36, 'string'],
                ['Qty', 'qty', 10, 'number'],
                ['UoM', 'uom', 10, 'string'],
                ['Material Group', 'mat_group', 14, 'string'],
            ]],
            ['Spesifikasi Lanjutan & Harga / PO', '1E3A5F', [
                ['PO Number', 'po_ref', 16, 'string'],
                ['Tanggal PO', 'po_date', 14, 'date'],
                ['Harga Satuan (Rp)', 'price', 18, 'currency'],
                ['Total Harga (Rp)', 'total_price', 20, 'currency'],
                ['Jenis Ajuan', 'work_type', 16, 'string'],
                ['Tahap Pengerjaan', 'stage', 22, 'string'],
                ['Rincian Material', 'materials_summary', 36, 'string'],
            ]],
            ['Evaluasi Tim OVH (Fokus Utama)', '116761', [
                ['PIC Evaluator', 'pic', 18, 'string'],
                ['Status BOM', 'bom_status', 12, 'string'],
                ['Status Drawing', 'drawing_status', 16, 'string'],
                ['File Drawing', 'drawing_original_name', 22, 'string'],
                ['RIF', 'rif', 10, 'string'],
                ['Qty Disetujui', 'qty_approved', 12, 'number'],
                ['Harga Disetujui (Rp)', 'price_approved', 18, 'currency'],
                ['Total Disetujui (Rp)', 'approved_total_price', 20, 'currency'],
                ['Status Ajuan', 'status', 14, 'string'],
                ['Catatan Evaluasi', 'evaluation_note', 34, 'string'],
            ]],
        ];

        $flatColumns = [];
        foreach ($groups as [, , $cols]) {
            foreach ($cols as $col) {
                $flatColumns[] = $col;
            }
        }

        $totalCols = 1 + count($flatColumns); // 40 kolom (A..AN)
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

            $materialsSummary = $item->materials->map(
                static fn (ScheduleFabrikasiMaterial $m) => sprintf(
                    '%s (%s %s @ Rp %s)',
                    $m->description,
                    rtrim(rtrim(number_format($m->qty, 2, ',', '.'), '0'), ','),
                    $m->uom ?: 'EA',
                    number_format($m->unit_price, 0, ',', '.')
                )
            )->implode('; ');

            foreach ($flatColumns as $colOffset => [, $field, , $type]) {
                $value = match ($field) {
                    'po_date' => $item->po_date?->format('Y-m-d'),
                    'drawing_original_name' => $item->drawing_original_name ?: ($item->drawing_path ? basename($item->drawing_path) : ''),
                    'materials_summary' => $materialsSummary,
                    'status' => $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status),
                    default => $item->{$field},
                };
                $this->writeTypedCell($sheet, $colOffset + 2, $rowNum, $value, $type);
            }
            $rowNum++;
        }

        if ($rows->isEmpty()) {
            $sheet->setCellValue('A6', 'Belum ada data ajuan fabrikasi.');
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
            $sheet->setCellValue('A5', 'Belum ada data rencana anggaran fabrikasi.');
            $sheet->mergeCells("A5:{$lastCol}5");
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * @param  Collection<int, ScheduleFabrikasiBudget>  $budgets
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
            $sheet->setCellValue('A5', 'Belum ada pagu rencana anggaran fabrikasi.');
            $sheet->mergeCells('A5:D5');
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_PORTRAIT);
    }

    /**
     * @param  Collection<int, ScheduleFabrikasiNote>  $notes
     */
    private function buildNotesSheet(Spreadsheet $spreadsheet, Collection $notes): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Catatan Fabrikasi');

        $columns = [
            ['No.', 6, 'int'],
            ['Tanggal', 15, 'date'],
            ['Informasi / Catatan', 68, 'string'],
            ['Status', 16, 'string'],
        ];
        $lastCol = 'D';
        $this->writeTitleBanner($sheet, 'Catatan Rencana Kerja Fabrikasi', null, $lastCol);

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
        $subtitle = 'Rencana Kerja Fabrikasi PT Semen Tonasa'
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
            'disetujui' => "Ajuan Fabrikasi Disetujui {$year}",
            'dibatalkan' => "Ajuan Fabrikasi Dibatalkan {$year}",
            'rekap' => $mode === 'detail' ? "Rekap Ajuan Fabrikasi Lengkap {$year}" : "Rekap Ajuan Fabrikasi {$year}",
            'anggaran' => "Rencana Anggaran Unit Kerja Fabrikasi {$year}",
            'budget-manager' => "Daftar Pagu Rencana Anggaran Fabrikasi {$year}",
            'notes' => 'Catatan Rencana Kerja Fabrikasi',
            default => "Rencana Kerja Fabrikasi {$year}",
        };
    }
}
