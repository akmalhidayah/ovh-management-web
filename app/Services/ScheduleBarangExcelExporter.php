<?php

namespace App\Services;

use App\Models\ScheduleBarangBudget;
use App\Models\ScheduleBarangNote;
use App\Models\ScheduleBarangRequest;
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
 * Ekspor Excel (.xlsx) untuk seluruh tab Rencana Kerja Barang:
 * Disetujui, Dibatalkan, Rekap Ajuan (ringkas & rincian 48 kolom),
 * Rencana Anggaran Unit Kerja, Kelola Anggaran, dan Catatan.
 */
class ScheduleBarangExcelExporter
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
        ?string $author = null,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($author ?: 'Overhaul Management System')
            ->setTitle($this->titleFor($tab, $year, $mode));
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        if ($tab === 'notes') {
            $notes = $this->service->queryNotes($scope ?: ScheduleBarangNote::SCOPE_IMPORTANT, $referenceId, $search);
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
        $suffix = $tab === 'rekap' && $mode === 'detail' ? 'rekap-rincian-48' : $tab;

        return sprintf('rencana-kerja-barang-%s-%d-%s.xlsx', $suffix, $year, now()->format('Ymd-His'));
    }

    /**
     * @param  Collection<int, ScheduleBarangRequest>  $rows
     */
    private function buildSummaryRequestsSheet(
        Spreadsheet $spreadsheet,
        Collection $rows,
        string $tab,
        int $year,
        ?string $plant,
    ): void {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ajuan Barang');

        $approved = $tab === 'disetujui';
        $columns = [
            ['No.', 6, 'int'],
            ['Pabrik', 15, 'string'],
            ['Unit Kerja', 28, 'string'],
            ['No. Material Master', 18, 'string'],
            ['Deskripsi Singkat Material', 36, 'string'],
            [$approved ? 'Jumlah Disetujui' : 'Jumlah', 14, 'number'],
            ['Satuan', 10, 'string'],
            ['Harga Satuan (Rp)', 18, 'currency'],
            ['Total Harga (Rp)', 20, 'currency'],
        ];
        if ($tab === 'rekap') {
            $columns[] = ['Status Ajuan', 14, 'string'];
        }
        if ($tab !== 'dibatalkan') {
            $columns[] = ['Tahap Ajuan', 16, 'string'];
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($columns));
        $this->writeTitleBanner($sheet, $this->titleFor($tab, $year, 'summary'), $plant, $lastCol);

        foreach ($columns as $idx => [$label, $width]) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue([$idx + 1, 4], $label);
            $sheet->getColumnDimension($colLetter)->setWidth($width);
        }
        $this->styleHeaderRange($sheet, "A4:{$lastCol}4", '102343');

        $rowNum = 5;
        foreach ($rows as $index => $item) {
            $values = [
                $index + 1,
                $item->plant,
                $item->unit,
                $item->material_no ?? '',
                $item->short_text ?? '',
                $approved ? ($item->qty_approved ?? 0) : ($item->qty ?? 0),
                $item->uom ?? '',
                $approved ? ($item->price_approved ?? $item->price) : $item->price,
                $approved ? $item->approved_total_price : $item->total_price,
            ];
            if ($tab === 'rekap') {
                $values[] = $item->is_draft ? 'Draf' : (self::STATUS_LABELS[$item->status] ?? $item->status);
            }
            if ($tab !== 'dibatalkan') {
                $values[] = ($item->is_draft || $item->status === ScheduleBarangRequest::STATUS_CANCELLED) ? '' : ($item->stage ?? '');
            }

            foreach ($values as $colIdx => $val) {
                $this->writeTypedCell($sheet, $colIdx + 1, $rowNum, $val, $columns[$colIdx][2]);
            }
            $rowNum++;
        }

        if ($rows->isEmpty()) {
            $sheet->setCellValue('A5', 'Belum ada data ajuan barang.');
            $sheet->mergeCells("A5:{$lastCol}5");
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * Ekspor 48 kolom lengkap (Grup 1 BOM s.d. Grup 5 Evaluasi + Sumber Ajuan).
     *
     * @param  Collection<int, ScheduleBarangRequest>  $rows
     */
    private function buildDetailedRequestsSheet(
        Spreadsheet $spreadsheet,
        Collection $rows,
        int $year,
        ?string $plant,
    ): void {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Rincian 48 Kolom');

        // Total kolom: 1 (No.) + 15 (BOM) + 16 (Spesifikasi) + 4 (HPP) + 2 (Total) + 9 (Evaluasi) + 1 (Sumber) = 48 kolom.
        $groups = [
            ['BOM', '102343', [
                ['Unit Kerja', 'unit', 26, 'string'],
                ['Unit Pabrik', 'plant_section', 12, 'string'],
                ['Pabrik', 'plant', 14, 'string'],
                ['Program Kerja', 'program', 28, 'string'],
                ['Lokasi Fungsional', 'functional_location', 22, 'string'],
                ['Deskripsi Peralatan', 'equipment_description', 26, 'string'],
                ['ID Peralatan', 'equipment_id', 16, 'string'],
                ['QTY Peralatan (BOM)', 'qty_bom', 14, 'number'],
                ['Satuan BOM', 'uom_bom', 10, 'string'],
                ['Umur Pakai (Bulan)', 'lifetime', 12, 'int'],
                ['Estimasi Waktu Pemakaian', 'usage_plan', 18, 'string'],
                ['Grup Material', 'mat_group', 14, 'string'],
                ['Deskripsi Material Grup', 'mat_group_description', 24, 'string'],
                ['MRP', 'mrp_type', 10, 'string'],
                ['Tipe', 'equipment_type', 10, 'string'],
            ]],
            ['Spesifikasi Teknis', '175072', [
                ['No. Notifikasi', 'notification', 16, 'string'],
                ['No. Order', 'order_no', 16, 'string'],
                ['No. Reservasi', 'reservation', 16, 'string'],
                ['No. Material Master', 'material_no', 18, 'string'],
                ['Deskripsi Singkat Material', 'short_text', 34, 'string'],
                ['Deskripsi Lengkap Material', 'long_text', 42, 'string'],
                ['Jumlah Kebutuhan', 'qty', 14, 'number'],
                ['Satuan', 'uom', 10, 'string'],
                ['Penggunaan Merek', 'brand_policy', 18, 'string'],
                ['Referensi Merek', 'brand_reference', 16, 'string'],
                ['Pengiriman (Bulan)', 'delivery', 12, 'int'],
                ['Garansi (Bulan)', 'warranty', 12, 'int'],
                ['Jenis Garansi', 'warranty_type', 16, 'string'],
                ['Bukti Asal Barang', 'coo', 22, 'string'],
                ['Kelengkapan Dokumen', 'documents', 26, 'string'],
                ['Gambar/Foto', 'drawing_original_name', 22, 'string'],
            ]],
            ['Harga Perkiraan Perancang (HPP)', '116761', [
                ['No. PO', 'po_ref', 18, 'string'],
                ['Tanggal PO', 'po_date', 14, 'date'],
                ['Harga Satuan (Rp)', 'price', 18, 'currency'],
                ['Tautan Pembelian', 'link', 26, 'string'],
            ]],
            ['Total Rencana Anggaran', '3B506F', [
                ['Jumlah', 'qty', 12, 'number'],
                ['Total Harga (Rp)', 'total_price', 20, 'currency'],
            ]],
            ['Evaluasi & Metadata', '493E6A', [
                ['Status BOM', 'bom_status', 12, 'string'],
                ['Kategori Material', 'material_category', 18, 'string'],
                ['Jumlah Disetujui', 'qty_approved', 14, 'number'],
                ['Harga Satuan Disetujui (Rp)', 'price_approved', 18, 'currency'],
                ['Total Harga Disetujui (Rp)', 'approved_total_price', 20, 'currency'],
                ['Status Ajuan', 'status', 14, 'string'],
                ['Tahap Ajuan', 'stage', 16, 'string'],
                ['Kategori Ajuan', 'category', 18, 'string'],
                ['Catatan Evaluasi', 'evaluation_note', 34, 'string'],
                ['Sumber Ajuan', 'source', 14, 'string'],
            ]],
        ];

        $flatColumns = [];
        foreach ($groups as [, , $cols]) {
            foreach ($cols as $col) {
                $flatColumns[] = $col;
            }
        }

        $totalCols = 1 + count($flatColumns);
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
                    'stage' => ($item->is_draft || $item->status === ScheduleBarangRequest::STATUS_CANCELLED) ? '' : ($item->stage ?? ''),
                    'po_date' => $item->po_date?->format('Y-m-d'),
                    'source' => $item->source === ScheduleBarangRequest::SOURCE_USER_PORTAL ? 'Portal User' : 'Admin',
                    default => $item->{$field},
                };
                $this->writeTypedCell($sheet, $colOffset + 2, $rowNum, $value, $type);
            }
            $rowNum++;
        }

        if ($rows->isEmpty()) {
            $sheet->setCellValue('A6', 'Belum ada data ajuan barang.');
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
            $sheet->setCellValue('A5', 'Belum ada data rencana anggaran.');
            $sheet->mergeCells("A5:{$lastCol}5");
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * @param  Collection<int, ScheduleBarangBudget>  $budgets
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
            $sheet->setCellValue('A5', 'Belum ada pagu rencana anggaran.');
            $sheet->mergeCells('A5:D5');
            $rowNum = 6;
        }

        $this->finalizeSheet($sheet, 4, $rowNum - 1, $lastCol, PageSetup::ORIENTATION_PORTRAIT);
    }

    /**
     * @param  Collection<int, ScheduleBarangNote>  $notes
     */
    private function buildNotesSheet(Spreadsheet $spreadsheet, Collection $notes): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Catatan Barang');

        $columns = [
            ['No.', 6, 'int'],
            ['Tanggal', 15, 'date'],
            ['Informasi / Catatan', 68, 'string'],
            ['Status', 16, 'string'],
        ];
        $lastCol = 'D';
        $this->writeTitleBanner($sheet, 'Catatan Rencana Kerja Barang', null, $lastCol);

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
        $subtitle = 'Rencana Kerja Barang PT Semen Tonasa'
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
            'disetujui' => "Ajuan Barang Disetujui {$year}",
            'dibatalkan' => "Ajuan Barang Dibatalkan {$year}",
            'rekap' => $mode === 'detail' ? "Rekap Ajuan Barang Lengkap (48 Kolom) {$year}" : "Rekap Ajuan Barang {$year}",
            'anggaran' => "Rencana Anggaran Unit Kerja Barang {$year}",
            'budget-manager' => "Daftar Pagu Rencana Anggaran Barang {$year}",
            'notes' => 'Catatan Rencana Kerja Barang',
            default => "Rencana Kerja Barang {$year}",
        };
    }
}
