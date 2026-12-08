<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class AdminRencanaOverhaulExcelExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_overhaul_export_is_a_real_xlsx_with_gantt_and_data_sheets(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.export.excel'), $this->overhaulPayload());

        $response->assertOk()
            ->assertDownload('rencana-overhaul-2027-revisi-0.xlsx')
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $book = $this->spreadsheet($response);
        $this->assertSame(['Gantt Chart', 'Data'], $book->getSheetNames());

        $gantt = $book->getSheetByName('Gantt Chart');
        $this->assertSame('Timeline Pekerjaan – Overhaul', $gantt->getCell('A1')->getValue());
        $this->assertSame('Pabrik', $gantt->getCell('B5')->getValue());
        $this->assertSame('2027', $gantt->getCell('E5')->getValue());
        $this->assertSame('MARET', $gantt->getCell('E6')->getValue());
        $this->assertSame('M1', $gantt->getCell('E7')->getValue());
        $this->assertSame('Tonasa 5', $gantt->getCell('B8')->getValue());
        $this->assertSame('Kiln', $gantt->getCell('C8')->getValue());
        $this->assertSame(['P', 'A', 'D'], [$gantt->getCell('D8')->getValue(), $gantt->getCell('D9')->getValue(), $gantt->getCell('D10')->getValue()]);

        // Plan 22 Mar – 18 Apr menutupi slot ke-4 s/d ke-6 (kolom H–J); slot awal tetap kosong.
        $this->assertSame('FBFCFE', $this->fill($gantt, 'E8'));
        $this->assertSame('0E8B83', $this->fill($gantt, 'H8'));
        $this->assertSame('0E8B83', $this->fill($gantt, 'J8'));
        // Delay mulai 19 Apr hanya jatuh di slot terakhir (kolom J).
        $this->assertSame('FBFCFE', $this->fill($gantt, 'I10'));
        $this->assertSame('DF3A40', $this->fill($gantt, 'J10'));
        // Total hari rencana di kolom setelah slot terakhir.
        $this->assertEquals(28, $gantt->getCell('K8')->getValue());
        $this->assertTrue($gantt->getCell('A8')->isMergeRangeValueCell());

        // Teks pengguna yang menyerupai rumus tetap disimpan sebagai teks biasa.
        $this->assertSame('=HYPERLINK("http://evil.test","klik")', $gantt->getCell('C11')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $gantt->getCell('C11')->getDataType());

        $data = $book->getSheetByName('Data');
        $this->assertSame('Pabrik', $data->getCell('D1')->getValue());
        $this->assertSame('Tonasa 5', $data->getCell('D2')->getValue());
        $this->assertSame('Kiln', $data->getCell('E2')->getValue());
        $this->assertSame('2027-03-22', ExcelDate::excelToDateTimeObject($data->getCell('F2')->getValue())->format('Y-m-d'));
        $this->assertEquals(28, $data->getCell('H2')->getValue());
        $this->assertEquals(49, $data->getCell('K2')->getValue());
        $this->assertEquals(21, $data->getCell('L2')->getValue());
        $this->assertEquals(21, $data->getCell('O2')->getValue());
        $this->assertSame('Selesai Terlambat', $data->getCell('P2')->getValue());
        $this->assertSame('Belum Mulai', $data->getCell('P3')->getValue());
        // Baris diurutkan per pabrik seperti tampilan Gantt.
        $this->assertSame('Tonasa 4', $data->getCell('D4')->getValue());
    }

    public function test_procurement_export_shows_description_pic_and_bar_labels(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $payload = $this->overhaulPayload([
            'kind' => 'barang',
            'scale' => 'month',
            'rows' => [[
                'name' => 'Proses pengadaan (tender – PO)',
                'pic' => 'PENGADAAN',
                'plan' => ['start' => '2027-03-01', 'end' => '2027-03-20', 'days' => null],
                'actual' => ['start' => null, 'end' => null, 'days' => null],
            ]],
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.kalender-overhaul.export.excel'), $payload);

        $response->assertOk()->assertDownload('rencana-barang-2027-revisi-0.xlsx');
        $gantt = $this->spreadsheet($response)->getSheetByName('Gantt Chart');

        $this->assertSame('Deskripsi', $gantt->getCell('B5')->getValue());
        $this->assertSame('MAR', $gantt->getCell('E6')->getValue());
        $this->assertSame('Proses pengadaan (tender – PO)', $gantt->getCell('B8')->getValue());
        $this->assertSame('PENGADAAN', $gantt->getCell('C8')->getValue());
        $this->assertSame('0E8B83', $this->fill($gantt, 'G8'));
        $this->assertSame('01 Mar 2027 – 20 Mar 2027', $gantt->getCell('H8')->getValue());
        $this->assertEquals(20, $gantt->getCell('K8')->getValue());
    }

    public function test_calendar_export_lists_ten_year_values_and_flags_overruns(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.kalender-overhaul.export.excel'), [
            'kind' => 'kalender',
            'year' => 2026,
            'revision' => 0,
            'range_label' => '2026 – 2027',
            'years' => [2026, 2027],
            'rows' => [[
                'plant' => 'Tonasa 5',
                'area' => 'Kiln',
                'values' => [
                    '2026' => [
                        'plan' => ['start' => null, 'end' => null, 'days' => 16],
                        'actual' => ['start' => null, 'end' => null, 'days' => 21.95],
                    ],
                    '2027' => [
                        'plan' => ['start' => '2027-03-22', 'end' => '2027-04-18', 'days' => null],
                        'actual' => ['start' => '2027-03-22', 'end' => null, 'days' => null],
                    ],
                ],
            ]],
        ]);

        $response->assertOk()->assertDownload('rencana-kalender-2026-revisi-0.xlsx');
        $book = $this->spreadsheet($response);

        $gantt = $book->getSheetByName('Gantt Chart');
        $this->assertSame('Kalender Overhaul', $gantt->getCell('A1')->getValue());
        $this->assertEquals(2026, $gantt->getCell('E6')->getValue());
        $this->assertEquals(16, $gantt->getCell('E7')->getValue());
        $this->assertEquals(21.95, $gantt->getCell('E8')->getValue());
        $this->assertSame('BF242B', $gantt->getStyle('E8')->getFont()->getColor()->getRGB());
        $this->assertEquals(28, $gantt->getCell('F7')->getValue());
        $this->assertSame('Berjalan', $gantt->getCell('F8')->getValue());

        $data = $book->getSheetByName('Data');
        $this->assertSame('Melebihi Rencana', $data->getCell('L2')->getValue());
        $this->assertSame('Berjalan', $data->getCell('L3')->getValue());
    }

    public function test_export_payload_is_validated(): void
    {
        $admin = User::factory()->create(['usertype' => 'admin', 'role' => 'admin']);

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.export.excel'), $this->overhaulPayload(['kind' => 'capex']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kind');

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.export.excel'), $this->overhaulPayload(['slots' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slots');

        $invalidDate = $this->overhaulPayload();
        $invalidDate['rows'][0]['plan']['start'] = '22-03-2027';

        $this->actingAs($admin)
            ->postJson(route('admin.kalender-overhaul.export.excel'), $invalidDate)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rows.0.plan.start');
    }

    public function test_export_follows_the_rencana_overhaul_menu_permission(): void
    {
        $route = route('admin.kalender-overhaul.export.excel');

        $this->post($route, $this->overhaulPayload())->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->post($route, $this->overhaulPayload())
            ->assertRedirect(route($user->dashboardRouteName()));

        // Role approval tidak memiliki menu Rencana Overhaul secara default.
        $approval = User::factory()->create(['usertype' => 'admin', 'role' => 'approval']);
        $this->actingAs($approval)->postJson($route, $this->overhaulPayload())->assertForbidden();
    }

    private function overhaulPayload(array $overrides = []): array
    {
        return array_replace([
            'kind' => 'overhaul',
            'year' => 2027,
            'revision' => 0,
            'scale' => 'year',
            'range_label' => 'Maret 2027 – April 2027',
            'slots' => [
                ['begin' => '2027-03-01', 'end' => '2027-03-07', 'label' => 'M1'],
                ['begin' => '2027-03-08', 'end' => '2027-03-14', 'label' => 'M2'],
                ['begin' => '2027-03-15', 'end' => '2027-03-21', 'label' => 'M3'],
                ['begin' => '2027-03-22', 'end' => '2027-03-31', 'label' => 'M4'],
                ['begin' => '2027-04-01', 'end' => '2027-04-15', 'label' => 'M1'],
                ['begin' => '2027-04-16', 'end' => '2027-04-30', 'label' => 'M2'],
            ],
            'rows' => [
                [
                    'plant' => 'Tonasa 5',
                    'area' => 'Kiln',
                    'plan' => ['start' => '2027-03-22', 'end' => '2027-04-18', 'days' => null],
                    'actual' => ['start' => '2027-03-22', 'end' => '2027-05-09', 'days' => null],
                ],
                [
                    'plant' => 'Tonasa 4',
                    'area' => 'Finish Mill 419',
                    'plan' => ['start' => '2027-04-01', 'end' => '2027-04-10', 'days' => null],
                    'actual' => ['start' => null, 'end' => null, 'days' => null],
                ],
                [
                    'plant' => 'Tonasa 5',
                    'area' => '=HYPERLINK("http://evil.test","klik")',
                    'plan' => ['start' => '2027-03-01', 'end' => '2027-03-10', 'days' => null],
                    'actual' => ['start' => null, 'end' => null, 'days' => null],
                ],
            ],
        ], $overrides);
    }

    private function spreadsheet(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'rop-export-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($path);
        } finally {
            @unlink($path);
        }
    }

    private function fill(Worksheet $sheet, string $cell): string
    {
        return $sheet->getStyle($cell)->getFill()->getStartColor()->getRGB();
    }
}
