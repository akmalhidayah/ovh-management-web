<?php

namespace App\Services;

use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membuat file Excel (.xlsx) Rencana Overhaul & Pengadaan berisi dua sheet:
 * "Gantt Chart" (tampilan sama dengan layar) dan "Data" (tabel lengkap).
 *
 * Payload sudah divalidasi oleh ExportRencanaOverhaulExcelRequest. Semua teks dari
 * pengguna ditulis sebagai string eksplisit agar tidak dieksekusi sebagai rumus Excel.
 */
class RencanaOverhaulExcelExporter
{
    private const NAVY = '102444';

    private const TEAL = '0E8B83';

    private const TEAL_DARK = '0C6870';

    private const RED = 'DF3A40';

    private const RED_TEXT = 'BF242B';

    private const GRID = 'CBD6E3';

    private const GROUP_LINE = '879BB2';

    private const MONTH_LINE = '8297B2';

    private const WEEK_BG = 'EDF2F7';

    private const SLOT_BG = 'FBFCFE';

    private const PLAN_EMPTY_BG = 'E8F3F3';

    private const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const TITLES = [
        'overhaul' => 'Timeline Pekerjaan – Overhaul',
        'barang' => 'Timeline Pekerjaan – Barang',
        'jasa' => 'Timeline Pekerjaan – Jasa',
        'kalender' => 'Kalender Overhaul',
    ];

    private const STATUS_ROWS = [
        'plan' => ['P', 'Plan', self::TEAL],
        'actual' => ['A', 'Actual', self::NAVY],
        'delay' => ['D', 'Delay', self::RED],
    ];

    private const HEADER_ROW = 5;

    private string $today;

    public function build(array $payload, ?string $author = null): Spreadsheet
    {
        $this->today = now()->toDateString();
        $kind = $payload['kind'];

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($author ?: 'Overhaul Management System')
            ->setTitle(self::TITLES[$kind])
            ->setSubject('Rencana Overhaul & Pengadaan PT Semen Tonasa');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(9);

        $gantt = $spreadsheet->getActiveSheet();
        $gantt->setTitle('Gantt Chart');
        $data = $spreadsheet->createSheet();
        $data->setTitle('Data');

        if ($kind === 'kalender') {
            $rows = $this->calendarRows($payload['rows'] ?? []);
            $years = $this->calendarYears($payload['years'] ?? []);
            $this->buildCalendarGantt($gantt, $payload, $rows, $years);
            $this->buildCalendarData($data, $rows, $years);
        } else {
            $rows = $this->timelineRows($payload['rows'] ?? []);
            $this->buildTimelineGantt($gantt, $payload, $rows, $this->slots($payload['slots'] ?? []));
            $this->buildTimelineData($data, $payload, $rows);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function save(Spreadsheet $spreadsheet, string $target): void
    {
        (new Xlsx($spreadsheet))->save($target);
        $spreadsheet->disconnectWorksheets();
    }

    public function filename(array $payload): string
    {
        return sprintf('rencana-%s-%d-revisi-%d.xlsx', $payload['kind'], (int) $payload['year'], (int) $payload['revision']);
    }

    // ---------------------------------------------------------------------
    // Sheet Gantt Chart: Overhaul, Barang, Jasa
    // ---------------------------------------------------------------------

    private function buildTimelineGantt(Worksheet $sheet, array $payload, array $rows, array $slots): void
    {
        $overhaul = $payload['kind'] === 'overhaul';
        $fixed = $overhaul ? ['No.', 'Pabrik', 'Area', 'Status'] : ['No.', 'Deskripsi', 'PIC', 'Status'];
        $firstSlot = count($fixed) + 1;
        $totalColumn = $firstSlot + count($slots);
        $lastColumn = $this->col($totalColumn);
        $top = self::HEADER_ROW;
        $bodyStart = $top + 3;

        $this->writeHeading($sheet, self::TITLES[$payload['kind']], $this->subtitle($payload), $lastColumn);
        $this->writeLegend($sheet, 3);

        foreach ($fixed as $index => $label) {
            $column = $this->col($index + 1);
            $sheet->setCellValue("{$column}{$top}", $label);
            $sheet->mergeCells("{$column}{$top}:{$column}".($top + 2));
        }
        $sheet->setCellValue("{$lastColumn}{$top}", "Total\nHari");
        $sheet->mergeCells("{$lastColumn}{$top}:{$lastColumn}".($top + 2));

        foreach ($this->groups($slots, fn (array $slot) => substr($slot['begin'], 0, 4)) as [$year, $from, $count]) {
            $this->mergedValue($sheet, $firstSlot + $from, $top, $count, (string) $year);
        }
        foreach ($this->groups($slots, fn (array $slot) => substr($slot['begin'], 0, 7)) as [$month, $from, $count]) {
            $index = (int) substr($month, 5, 2) - 1;
            $label = $overhaul ? strtoupper(self::MONTHS[$index]) : strtoupper(self::SHORT_MONTHS[$index]);
            $this->mergedValue($sheet, $firstSlot + $from, $top + 1, $count, $label);
        }
        foreach ($slots as $index => $slot) {
            $this->text($sheet, $this->col($firstSlot + $index).($top + 2), $slot['label']);
        }

        $headerRange = "A{$top}:{$lastColumn}".($top + 2);
        $sheet->getStyle($headerRange)->applyFromArray($this->headerStyle(self::NAVY));
        if ($slots !== []) {
            $firstSlotLetter = $this->col($firstSlot);
            $lastSlotLetter = $this->col($totalColumn - 1);
            $sheet->getStyle("{$firstSlotLetter}".($top + 1).":{$lastSlotLetter}".($top + 1))
                ->applyFromArray($this->headerStyle(self::TEAL_DARK));
            $sheet->getStyle("{$firstSlotLetter}".($top + 2).":{$lastSlotLetter}".($top + 2))->applyFromArray([
                'font' => ['bold' => true, 'size' => 7, 'color' => ['rgb' => self::NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::WEEK_BG]],
            ]);
            foreach ($slots as $index => $slot) {
                if ($slot['begin'] <= $this->today && $this->today <= $slot['end']) {
                    $sheet->getStyle($this->col($firstSlot + $index).($top + 2))->applyFromArray([
                        'font' => ['color' => ['rgb' => self::RED_TEXT]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE3E2']],
                    ]);
                }
            }
        }

        $row = $bodyStart;
        $groupStarts = [];
        $lastRow = $bodyStart + max(1, count($rows) * 3) - 1;
        $this->prepareTimelineBody($sheet, $slots, $firstSlot, $lastColumn, $bodyStart, $lastRow);

        if ($rows === []) {
            $sheet->setCellValue("A{$row}", 'Belum ada jadwal untuk tahun dan revisi ini.');
            $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        } elseif ($overhaul) {
            foreach ($this->groupByPlant($rows) as $plantIndex => [$plant, $areas]) {
                $groupStarts[] = $row;
                $plantRows = count($areas) * 3;
                $sheet->setCellValue("A{$row}", $plantIndex + 1);
                $sheet->mergeCells("A{$row}:A".($row + $plantRows - 1));
                $this->text($sheet, "B{$row}", $plant);
                $sheet->mergeCells("B{$row}:B".($row + $plantRows - 1));

                foreach ($areas as $areaIndex => $item) {
                    if ($areaIndex > 0) {
                        $groupStarts[] = $row;
                    }
                    $this->text($sheet, "C{$row}", $item['area']);
                    $sheet->mergeCells("C{$row}:C".($row + 2));
                    $this->number($sheet, "{$lastColumn}{$row}", $this->duration($item['plan']));
                    $sheet->mergeCells("{$lastColumn}{$row}:{$lastColumn}".($row + 2));
                    $row = $this->writeStatusRows($sheet, $item, $slots, $firstSlot, $row, false, null);
                }
            }
        } else {
            foreach ($rows as $index => $item) {
                $groupStarts[] = $row;
                $sheet->setCellValue("A{$row}", $index + 1);
                $this->text($sheet, "B{$row}", $item['name']);
                $this->text($sheet, "C{$row}", $item['pic']);
                foreach (['A', 'B', 'C'] as $column) {
                    $sheet->mergeCells("{$column}{$row}:{$column}".($row + 2));
                }
                $row = $this->writeStatusRows($sheet, $item, $slots, $firstSlot, $row, true, $lastColumn);
            }
        }

        $this->finishTimelineBody($sheet, $overhaul, $slots, $firstSlot, $lastColumn, $bodyStart, $lastRow, $groupStarts);

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth($overhaul ? 16 : 46);
        $sheet->getColumnDimension('C')->setWidth($overhaul ? 30 : 13);
        $sheet->getColumnDimension('D')->setWidth(7);
        $slotWidth = ($payload['scale'] ?? null) === 'week' ? 4 : (count($slots) > 60 ? 2.4 : 3);
        foreach (array_keys($slots) as $index) {
            $sheet->getColumnDimension($this->col($firstSlot + $index))->setWidth($slotWidth);
        }
        $sheet->getColumnDimension($lastColumn)->setWidth(9);
        $sheet->getRowDimension($top)->setRowHeight(18);
        $sheet->getRowDimension($top + 1)->setRowHeight(16);
        $sheet->getRowDimension($top + 2)->setRowHeight(14);

        $sheet->freezePane($this->col($firstSlot).$bodyStart);
        $this->pageSetup($sheet, $top, $top + 2);
    }

    /**
     * Menulis tiga baris status (Plan, Actual, Delay) beserta bar Gantt-nya.
     */
    private function writeStatusRows(Worksheet $sheet, array $item, array $slots, int $firstSlot, int $row, bool $withLabels, ?string $totalColumn): int
    {
        $periods = [
            'plan' => $item['plan'],
            'actual' => $item['actual'],
            'delay' => $this->delay($item['plan'], $item['actual']),
        ];

        foreach (self::STATUS_ROWS as $status => [$short, , $color]) {
            $sheet->setCellValue("D{$row}", $short);
            $sheet->getStyle("D{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
            ]);

            $period = $periods[$status];
            $active = $this->activeSlots($period, $slots);
            if ($active !== null) {
                [$from, $to] = $active;
                $sheet->getStyle($this->col($firstSlot + $from).$row.':'.$this->col($firstSlot + $to).$row)
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);

                if ($withLabels && $to + 1 < count($slots)) {
                    $labelCell = $this->col($firstSlot + $to + 1).$row;
                    $this->text($sheet, $labelCell, $this->formattedRange($period));
                    $sheet->getStyle($labelCell)->applyFromArray([
                        'font' => ['size' => 7, 'bold' => true, 'color' => ['rgb' => $status === 'delay' ? 'A61B29' : ($status === 'plan' ? '075456' : self::NAVY)]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'wrapText' => false, 'shrinkToFit' => false],
                    ]);
                }
            }

            if ($totalColumn !== null) {
                $days = $this->duration($period);
                if ($days === null && $period['start'] !== null) {
                    $this->text($sheet, "{$totalColumn}{$row}", '…');
                } else {
                    $this->number($sheet, "{$totalColumn}{$row}", $days);
                }
            }

            $row++;
        }

        return $row;
    }

    /**
     * Gaya dasar badan tabel, diterapkan sebelum baris ditulis agar warna bar,
     * label, dan kolom status yang ditulis sesudahnya tidak tertimpa.
     */
    private function prepareTimelineBody(Worksheet $sheet, array $slots, int $firstSlot, string $lastColumn, int $bodyStart, int $lastRow): void
    {
        $sheet->getStyle("A{$bodyStart}:{$lastColumn}{$lastRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRID]]],
        ]);

        if ($slots !== []) {
            $sheet->getStyle($this->col($firstSlot).$bodyStart.':'.$this->col($firstSlot + count($slots) - 1).$lastRow)->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::SLOT_BG]],
                'alignment' => ['wrapText' => false],
            ]);
        }
    }

    private function finishTimelineBody(Worksheet $sheet, bool $overhaul, array $slots, int $firstSlot, string $lastColumn, int $bodyStart, int $lastRow, array $groupStarts): void
    {
        foreach ($this->groups($slots, fn (array $slot) => substr($slot['begin'], 0, 7)) as [, $from]) {
            $column = $this->col($firstSlot + $from);
            $sheet->getStyle($column.(self::HEADER_ROW + 1).":{$column}{$lastRow}")
                ->getBorders()->getLeft()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::MONTH_LINE);
        }

        $sheet->getStyle("B{$bodyStart}:B{$lastRow}")->getAlignment()->setHorizontal($overhaul ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT);
        foreach ($groupStarts as $start) {
            $sheet->getStyle("A{$start}:{$lastColumn}{$start}")
                ->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::GROUP_LINE);
        }

        for ($row = $bodyStart; $row <= $lastRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(13);
        }
    }

    // ---------------------------------------------------------------------
    // Sheet Data: Overhaul, Barang, Jasa
    // ---------------------------------------------------------------------

    private function buildTimelineData(Worksheet $sheet, array $payload, array $rows): void
    {
        $overhaul = $payload['kind'] === 'overhaul';
        $headers = [
            'No.', 'Tahun Jadwal', 'Revisi',
            ...($overhaul ? ['Pabrik', 'Area'] : ['Deskripsi', 'PIC']),
            'Rencana Mulai', 'Rencana Selesai', 'Hari Rencana',
            'Aktual Mulai', 'Aktual Selesai', 'Hari Aktual',
            'Deviasi (Hari)', 'Delay Mulai', 'Delay Selesai', 'Hari Delay', 'Status',
        ];
        $this->writeDataHeader($sheet, $headers);

        $ordered = $overhaul ? array_merge([], ...array_column($this->groupByPlant($rows), 1)) : $rows;

        $row = 2;
        foreach ($ordered as $index => $item) {
            $plan = $item['plan'];
            $actual = $item['actual'];
            $delay = $this->delay($plan, $actual);
            $planDays = $this->duration($plan);
            $actualDays = $this->duration($actual);

            $sheet->setCellValue("A{$row}", $index + 1);
            $sheet->setCellValue("B{$row}", (int) $payload['year']);
            $sheet->setCellValue("C{$row}", (int) $payload['revision']);
            $this->text($sheet, "D{$row}", $overhaul ? $item['plant'] : $item['name']);
            $this->text($sheet, "E{$row}", $overhaul ? $item['area'] : $item['pic']);
            $this->date($sheet, "F{$row}", $plan['start']);
            $this->date($sheet, "G{$row}", $plan['end']);
            $this->number($sheet, "H{$row}", $planDays);
            $this->date($sheet, "I{$row}", $actual['start']);
            $this->date($sheet, "J{$row}", $actual['end']);
            $this->number($sheet, "K{$row}", $actualDays);
            $this->number($sheet, "L{$row}", $planDays !== null && $actualDays !== null ? $actualDays - $planDays : null);
            $this->date($sheet, "M{$row}", $delay['start']);
            $this->date($sheet, "N{$row}", $delay['end']);
            $this->number($sheet, "O{$row}", $this->duration($delay));
            $this->text($sheet, "P{$row}", $this->timelineStatus($actual, $delay));

            if ($delay['start'] !== null) {
                $sheet->getStyle("L{$row}:P{$row}")->getFont()->getColor()->setRGB(self::RED_TEXT);
            }
            $row++;
        }

        $this->finishDataSheet($sheet, $headers, $row - 1, ['F', 'G', 'I', 'J', 'M', 'N'], [
            'A' => 5, 'B' => 12, 'C' => 8, 'D' => $overhaul ? 16 : 46, 'E' => $overhaul ? 30 : 13,
            'F' => 14, 'G' => 14, 'H' => 12, 'I' => 14, 'J' => 14, 'K' => 12, 'L' => 13, 'M' => 14, 'N' => 14, 'O' => 11, 'P' => 18,
        ]);
    }

    private function timelineStatus(array $actual, array $delay): string
    {
        if ($actual['start'] === null) {
            return 'Belum Mulai';
        }

        if ($delay['start'] !== null) {
            return $actual['end'] !== null ? 'Selesai Terlambat' : 'Terlambat';
        }

        return $actual['end'] !== null ? 'Selesai' : 'Berjalan';
    }

    // ---------------------------------------------------------------------
    // Tab Kalender (10 tahun)
    // ---------------------------------------------------------------------

    private function buildCalendarGantt(Worksheet $sheet, array $payload, array $rows, array $years): void
    {
        $top = self::HEADER_ROW;
        $bodyStart = $top + 2;
        $firstYear = 5;
        $lastColumn = $this->col($firstYear + max(count($years), 1) - 1);

        $this->writeHeading($sheet, self::TITLES['kalender'], $this->subtitle($payload), $lastColumn);
        $sheet->setCellValue('A3', 'Angka merah: realisasi melebihi rencana.');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->getColor()->setRGB(self::RED_TEXT);

        foreach (['No.', 'Pabrik', 'Area', 'P/A'] as $index => $label) {
            $column = $this->col($index + 1);
            $sheet->setCellValue("{$column}{$top}", $label);
            $sheet->mergeCells("{$column}{$top}:{$column}".($top + 1));
        }
        $this->mergedValue($sheet, $firstYear, $top, max(count($years), 1), 'Tahun');
        foreach ($years as $index => $year) {
            $sheet->setCellValue($this->col($firstYear + $index).($top + 1), $year);
        }

        $sheet->getStyle("A{$top}:{$lastColumn}".($top + 1))->applyFromArray($this->headerStyle(self::NAVY));
        if ($years !== []) {
            $sheet->getStyle($this->col($firstYear).($top + 1).":{$lastColumn}".($top + 1))->applyFromArray($this->headerStyle(self::TEAL_DARK));
            $selected = array_search((int) $payload['year'], $years, true);
            if ($selected !== false) {
                $sheet->getStyle($this->col($firstYear + $selected).($top + 1))->getFill()->getStartColor()->setRGB(self::TEAL);
            }
        }

        $row = $bodyStart;
        $groupStarts = [];

        if ($rows === []) {
            $sheet->setCellValue("A{$row}", 'Belum ada rencana overhaul pada rentang tahun ini.');
            $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
            $row++;
        }

        foreach ($this->groupByPlant($rows) as $plantIndex => [$plant, $areas]) {
            $plantRows = count($areas) * 2;
            $sheet->setCellValue("A{$row}", $plantIndex + 1);
            $sheet->mergeCells("A{$row}:A".($row + $plantRows - 1));
            $this->text($sheet, "B{$row}", $plant);
            $sheet->mergeCells("B{$row}:B".($row + $plantRows - 1));

            foreach ($areas as $item) {
                $groupStarts[] = $row;
                $this->text($sheet, "C{$row}", $item['area']);
                $sheet->mergeCells("C{$row}:C".($row + 1));

                foreach (['plan' => [self::TEAL, 'Plan'], 'actual' => [self::NAVY, 'Actual']] as $mode => [$color, $label]) {
                    $sheet->setCellValue("D{$row}", $label);
                    $sheet->getStyle("D{$row}")->applyFromArray([
                        'font' => ['color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
                    ]);

                    foreach ($years as $index => $year) {
                        $cell = $this->col($firstYear + $index).$row;
                        $period = $item['values'][$year][$mode] ?? $this->emptyPeriod();
                        $days = $this->duration($period);
                        $planDays = $this->duration($item['values'][$year]['plan'] ?? $this->emptyPeriod());

                        if ($days !== null) {
                            $sheet->setCellValue($cell, $days);
                            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('General" HARI"');
                        } elseif ($period['start'] !== null) {
                            $this->text($sheet, $cell, 'Berjalan');
                        }

                        if ($mode === 'plan') {
                            $empty = $days === null && $period['start'] === null;
                            $sheet->getStyle($cell)->applyFromArray([
                                'font' => ['color' => ['rgb' => 'FFFFFF']],
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $empty ? self::PLAN_EMPTY_BG : self::TEAL]],
                            ]);
                        } elseif ($days !== null && $planDays !== null && $days > $planDays) {
                            $sheet->getStyle($cell)->getFont()->getColor()->setRGB(self::RED_TEXT);
                        }
                    }

                    $row++;
                }
            }
        }

        $lastRow = $row - 1;
        if ($lastRow >= $bodyStart) {
            $sheet->getStyle("A{$bodyStart}:{$lastColumn}{$lastRow}")->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRID]]],
            ]);
            foreach ($groupStarts as $start) {
                $sheet->getStyle("A{$start}:{$lastColumn}{$start}")
                    ->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::GROUP_LINE);
            }
            for ($line = $bodyStart; $line <= $lastRow; $line++) {
                $sheet->getRowDimension($line)->setRowHeight(18);
            }
        }

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(16);
        $sheet->getColumnDimension('C')->setWidth(30);
        $sheet->getColumnDimension('D')->setWidth(8);
        foreach (array_keys($years) as $index) {
            $sheet->getColumnDimension($this->col($firstYear + $index))->setWidth(11);
        }

        $sheet->freezePane($this->col($firstYear).$bodyStart);
        $this->pageSetup($sheet, $top, $top + 1);
    }

    private function buildCalendarData(Worksheet $sheet, array $rows, array $years): void
    {
        $headers = [
            'No.', 'Tahun', 'Pabrik', 'Area',
            'Rencana Mulai', 'Rencana Selesai', 'Hari Rencana',
            'Aktual Mulai', 'Aktual Selesai', 'Hari Aktual', 'Deviasi (Hari)', 'Status',
        ];
        $this->writeDataHeader($sheet, $headers);

        $row = 2;
        $number = 1;
        foreach ($this->groupByPlant($rows) as [, $areas]) {
            foreach ($areas as $item) {
                foreach ($years as $year) {
                    $plan = $item['values'][$year]['plan'] ?? $this->emptyPeriod();
                    $actual = $item['values'][$year]['actual'] ?? $this->emptyPeriod();
                    $planDays = $this->duration($plan);
                    $actualDays = $this->duration($actual);

                    if ($planDays === null && $plan['start'] === null && $actualDays === null && $actual['start'] === null) {
                        continue;
                    }

                    $late = $planDays !== null && $actualDays !== null && $actualDays > $planDays;
                    $status = match (true) {
                        $actualDays === null && $actual['start'] === null => 'Belum Ada Realisasi',
                        $actualDays === null => 'Berjalan',
                        $late => 'Melebihi Rencana',
                        default => 'Sesuai Rencana',
                    };

                    $sheet->setCellValue("A{$row}", $number++);
                    $sheet->setCellValue("B{$row}", $year);
                    $this->text($sheet, "C{$row}", $item['plant']);
                    $this->text($sheet, "D{$row}", $item['area']);
                    $this->date($sheet, "E{$row}", $plan['start']);
                    $this->date($sheet, "F{$row}", $plan['end']);
                    $this->number($sheet, "G{$row}", $planDays);
                    $this->date($sheet, "H{$row}", $actual['start']);
                    $this->date($sheet, "I{$row}", $actual['end']);
                    $this->number($sheet, "J{$row}", $actualDays);
                    $this->number($sheet, "K{$row}", $planDays !== null && $actualDays !== null ? $actualDays - $planDays : null);
                    $this->text($sheet, "L{$row}", $status);

                    if ($late) {
                        $sheet->getStyle("J{$row}:L{$row}")->getFont()->getColor()->setRGB(self::RED_TEXT);
                    }
                    $row++;
                }
            }
        }

        $this->finishDataSheet($sheet, $headers, $row - 1, ['E', 'F', 'H', 'I'], [
            'A' => 5, 'B' => 8, 'C' => 16, 'D' => 30, 'E' => 14, 'F' => 14, 'G' => 12, 'H' => 14, 'I' => 14, 'J' => 12, 'K' => 13, 'L' => 20,
        ]);
    }

    // ---------------------------------------------------------------------
    // Normalisasi payload
    // ---------------------------------------------------------------------

    /**
     * @return list<array{plant: string, area: string, name: string, pic: string, plan: array, actual: array}>
     */
    private function timelineRows(array $rows): array
    {
        return array_values(array_map(fn (array $row) => [
            'plant' => $this->cleanText($row['plant'] ?? null),
            'area' => $this->cleanText($row['area'] ?? null),
            'name' => $this->cleanText($row['name'] ?? null),
            'pic' => $this->cleanText($row['pic'] ?? null),
            'plan' => $this->period($row['plan'] ?? null),
            'actual' => $this->period($row['actual'] ?? null),
        ], array_filter($rows, 'is_array')));
    }

    /**
     * @return list<array{plant: string, area: string, values: array<int, array{plan: array, actual: array}>}>
     */
    private function calendarRows(array $rows): array
    {
        return array_values(array_map(function (array $row): array {
            $values = [];
            foreach ((array) ($row['values'] ?? []) as $year => $value) {
                if (is_numeric($year) && is_array($value)) {
                    $values[(int) $year] = [
                        'plan' => $this->period($value['plan'] ?? null),
                        'actual' => $this->period($value['actual'] ?? null),
                    ];
                }
            }

            return [
                'plant' => $this->cleanText($row['plant'] ?? null),
                'area' => $this->cleanText($row['area'] ?? null),
                'values' => $values,
            ];
        }, array_filter($rows, 'is_array')));
    }

    /**
     * @return list<int>
     */
    private function calendarYears(array $years): array
    {
        return array_values(array_unique(array_map('intval', array_filter($years, 'is_numeric'))));
    }

    /**
     * @return list<array{begin: string, end: string, label: string}>
     */
    private function slots(array $slots): array
    {
        return array_values(array_filter(array_map(fn ($slot) => is_array($slot) ? [
            'begin' => $this->dateString($slot['begin'] ?? null),
            'end' => $this->dateString($slot['end'] ?? null),
            'label' => $this->cleanText($slot['label'] ?? null),
        ] : null, $slots), fn ($slot) => $slot !== null && $slot['begin'] !== null && $slot['end'] !== null));
    }

    /**
     * Mengelompokkan baris per pabrik sesuai urutan kemunculan.
     *
     * @return list<array{0: string, 1: list<array>}>
     */
    private function groupByPlant(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['plant']][] = $row;
        }

        return array_map(fn ($plant, $items) => [(string) $plant, $items], array_keys($groups), array_values($groups));
    }

    private function period(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $days = $value['days'] ?? null;

        return [
            'start' => $this->dateString($value['start'] ?? null),
            'end' => $this->dateString($value['end'] ?? null),
            'days' => is_numeric($days) ? $days + 0 : null,
        ];
    }

    private function emptyPeriod(): array
    {
        return ['start' => null, 'end' => null, 'days' => null];
    }

    private function dateString(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function cleanText(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    // ---------------------------------------------------------------------
    // Perhitungan (sama dengan rencana-overhaul.js)
    // ---------------------------------------------------------------------

    private function duration(array $period): int|float|null
    {
        if ($period['start'] !== null && $period['end'] !== null) {
            $days = $this->dayDiff($period['start'], $period['end']) + 1;

            return $days > 0 ? $days : null;
        }

        return $period['days'];
    }

    /**
     * Delay = hari setelah rencana selesai sampai aktual selesai (atau hari ini bila masih berjalan).
     */
    private function delay(array $plan, array $actual): array
    {
        if ($plan['end'] === null || $actual['start'] === null) {
            return $this->emptyPeriod();
        }

        $end = $actual['end'] ?? $this->today;

        return $end > $plan['end']
            ? ['start' => $this->shiftDays($plan['end'], 1), 'end' => $end, 'days' => null]
            : $this->emptyPeriod();
    }

    /**
     * Indeks slot pertama dan terakhir yang tertutup periode, atau null bila tidak ada.
     *
     * @return array{0: int, 1: int}|null
     */
    private function activeSlots(array $period, array $slots): ?array
    {
        if ($period['start'] === null) {
            return null;
        }

        $end = $period['end'] ?? $this->today;
        if ($period['start'] > $end) {
            return null;
        }

        $from = null;
        $to = null;
        foreach ($slots as $index => $slot) {
            if ($slot['begin'] <= $end && $period['start'] <= $slot['end']) {
                $from ??= $index;
                $to = $index;
            }
        }

        return $from === null ? null : [$from, $to];
    }

    private function dayDiff(string $from, string $to): int
    {
        return (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
    }

    private function shiftDays(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify(sprintf('%+d day', $days))->format('Y-m-d');
    }

    private function formattedDate(?string $date): string
    {
        if ($date === null) {
            return '';
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return sprintf('%02d %s %d', $day, self::SHORT_MONTHS[$month - 1], $year);
    }

    private function formattedRange(array $period): string
    {
        return $this->formattedDate($period['start']).' – '.($period['end'] !== null ? $this->formattedDate($period['end']) : 'Berjalan');
    }

    /**
     * @return list<array{0: string, 1: int, 2: int}> [kunci, indeks awal, jumlah]
     */
    private function groups(array $slots, callable $key): array
    {
        $groups = [];
        foreach ($slots as $index => $slot) {
            $value = $key($slot);
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last][0] === $value) {
                $groups[$last][2]++;
            } else {
                $groups[] = [$value, $index, 1];
            }
        }

        return $groups;
    }

    // ---------------------------------------------------------------------
    // Helper penulisan & gaya
    // ---------------------------------------------------------------------

    private function subtitle(array $payload): string
    {
        return implode(' · ', array_filter([
            $this->cleanText($payload['range_label'] ?? null),
            'Revisi '.(int) $payload['revision'],
            'Diekspor '.now()->format('d/m/Y H:i'),
        ]));
    }

    private function writeHeading(Worksheet $sheet, string $title, string $subtitle, string $lastColumn): void
    {
        $sheet->setCellValue('A1', $title);
        $this->text($sheet, 'A2', $subtitle);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::NAVY);
        $sheet->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('526681');
        $sheet->getRowDimension(1)->setRowHeight(22);
    }

    private function writeLegend(Worksheet $sheet, int $row): void
    {
        $sheet->setCellValue("A{$row}", 'Status:');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $column = 2;
        foreach (self::STATUS_ROWS as [$short, $label, $color]) {
            $cell = $this->col($column).$row;
            $sheet->setCellValue($cell, "{$label} ({$short})");
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $column++;
        }
    }

    private function writeDataHeader(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $index => $header) {
            $sheet->setCellValue($this->col($index + 1).'1', $header);
        }
        $lastColumn = $this->col(count($headers));
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray($this->headerStyle(self::NAVY));
        $sheet->getRowDimension(1)->setRowHeight(20);
    }

    private function finishDataSheet(Worksheet $sheet, array $headers, int $lastRow, array $dateColumns, array $widths): void
    {
        $lastColumn = $this->col(count($headers));
        $lastRow = max($lastRow, 1);

        if ($lastRow > 1) {
            $sheet->getStyle("A2:{$lastColumn}{$lastRow}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRID]]],
            ]);
            foreach ($dateColumns as $column) {
                $sheet->getStyle("{$column}2:{$column}{$lastRow}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            }
        }

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
        $sheet->freezePane('A2');
        $this->pageSetup($sheet, 1, 1);
    }

    private function headerStyle(string $color): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '3C5270']]],
        ];
    }

    private function pageSetup(Worksheet $sheet, int $repeatFrom, int $repeatTo): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($repeatFrom, $repeatTo);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.3)->setRight(0.3);
        $sheet->setShowGridlines(false);
    }

    private function mergedValue(Worksheet $sheet, int $column, int $row, int $count, string $value): void
    {
        $start = $this->col($column).$row;
        $this->text($sheet, $start, $value);
        if ($count > 1) {
            $sheet->mergeCells("{$start}:".$this->col($column + $count - 1).$row);
        }
    }

    private function text(Worksheet $sheet, string $cell, ?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private function number(Worksheet $sheet, string $cell, int|float|null $value): void
    {
        if ($value !== null) {
            $sheet->setCellValue($cell, $value);
        }
    }

    private function date(Worksheet $sheet, string $cell, ?string $value): void
    {
        if ($value !== null) {
            $sheet->setCellValue($cell, ExcelDate::PHPToExcel(new DateTimeImmutable($value)));
        }
    }

    private function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }
}
