<?php

namespace App\Services;

use App\Models\OverhaulNote;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Unduh Excel daftar Informasi / Catatan per tab (PPT: "Download PDF A4 atau Excel").
 * Data dibaca langsung dari database; teks ditulis sebagai string agar tidak dieksekusi sebagai rumus.
 */
class OverhaulNotesExcelExporter
{
    public const CONTEXT_LABELS = [
        'overhaul' => 'Overhaul',
        'barang' => 'Pengadaan Barang',
        'jasa' => 'Pengadaan Jasa',
    ];

    public function build(string $context, ?string $search = null, ?string $author = null): Spreadsheet
    {
        $notes = $this->notes($context, $search);
        $label = self::CONTEXT_LABELS[$context] ?? $context;

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($author ?: 'Overhaul Management System')
            ->setTitle("Catatan Penting – {$label}");
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Catatan');
        $sheet->setCellValue('A1', "Informasi / Catatan Penting – {$label}");
        $sheet->setCellValue('A2', 'Rencana Overhaul & Pengadaan PT Semen Tonasa · Diekspor '.now()->format('d/m/Y H:i'));
        $sheet->mergeCells('A1:E1');
        $sheet->mergeCells('A2:E2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('102444');
        $sheet->getStyle('A2')->getFont()->getColor()->setRGB('526681');

        $headers = ['No', 'Tanggal', 'Informasi / Catatan', 'Dibuat Oleh', 'Terakhir Diubah'];
        foreach ($headers as $index => $header) {
            $sheet->setCellValue([$index + 1, 4], $header);
        }
        $sheet->getStyle('A4:E4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '102444']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $row = 5;
        foreach ($notes as $index => $note) {
            $sheet->setCellValue("A{$row}", $index + 1);
            if ($note->note_date) {
                $sheet->setCellValue("B{$row}", ExcelDate::PHPToExcel(new DateTimeImmutable($note->note_date->format('Y-m-d'))));
            }
            $sheet->setCellValueExplicit("C{$row}", (string) $note->body, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", (string) ($note->creator_name ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("E{$row}", $note->updated_at ? ExcelDate::PHPToExcel(new DateTimeImmutable($note->updated_at->format('Y-m-d H:i:s'))) : null);
            $row++;
        }

        if ($notes->isEmpty()) {
            $sheet->setCellValue('A5', 'Belum ada catatan.');
            $sheet->mergeCells('A5:E5');
            $row = 6;
        }

        $last = $row - 1;
        $sheet->getStyle("A4:E{$last}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD6E3');
        $sheet->getStyle("A5:E{$last}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        $sheet->getStyle("A5:B{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B5:B{$last}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("E5:E{$last}")->getNumberFormat()->setFormatCode('dd/mm/yyyy hh:mm');

        foreach (['A' => 6, 'B' => 13, 'C' => 70, 'D' => 22, 'E' => 18] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A5');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(4, 4);

        return $spreadsheet;
    }

    public function save(Spreadsheet $spreadsheet, string $target): void
    {
        (new Xlsx($spreadsheet))->save($target);
        $spreadsheet->disconnectWorksheets();
    }

    public function filename(string $context): string
    {
        return sprintf('catatan-%s-%s.xlsx', $context, now()->format('Ymd-His'));
    }

    private function notes(string $context, ?string $search): Collection
    {
        return OverhaulNote::query()
            ->leftJoin('users', 'users.id', '=', 'overhaul_notes.created_by')
            ->where('overhaul_notes.context', $context)
            ->when(filled($search), function ($query) use ($search): void {
                $term = '%'.addcslashes((string) $search, '%_\\').'%';
                $query->where('overhaul_notes.body', 'like', $term);
            })
            ->orderByDesc('overhaul_notes.note_date')
            ->orderByDesc('overhaul_notes.id')
            ->limit(5000)
            ->get(['overhaul_notes.*', 'users.name as creator_name']);
    }
}
