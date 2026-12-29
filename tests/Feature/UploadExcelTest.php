<?php

namespace Tests\Feature;

use App\Models\BaaOpen;
use App\Models\ImportBatch;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\PotensiPublik;
use App\Models\PublikAktif;
use App\Models\SoOpen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UploadExcelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_original_multisheet_workbook_imports_and_reuploads_without_duplicates(): void
    {
        $workbookPath = $this->createWorkbook();
        $expectedFileSize = filesize($workbookPath);

        try {
            $upload = $this->uploadedWorkbook($workbookPath);
            $this->post('/admin/upload-excel', ['file' => $upload])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->post('/admin/upload-excel', ['file' => $upload])
                ->assertRedirect()
                ->assertSessionHas('success');
        } finally {
            if (file_exists($workbookPath)) {
                unlink($workbookPath);
            }
        }

        $this->assertSame(3, LkTransaction::count());
        $this->assertSame(1, PlnAktif::count());
        $this->assertSame(1, PublikAktif::count());
        $this->assertSame(1, BaaOpen::count());
        $this->assertSame(1, SoOpen::count());
        $this->assertSame(1, PotensiPublik::count());
        $this->assertDatabaseHas('lk_transactions', [
            'segmen' => 'PLN',
            'grand_total' => '1234.56',
            'sales' => 'ELIO CESAR HUTAGAOL',
        ]);
        $this->assertDatabaseHas('lk_transactions', [
            'segmen' => 'PUBLIK',
            'grand_total' => '-100.50',
            'sales' => 'SITA SALES',
        ]);
        $this->assertSame(1, ImportBatch::where('status', 'completed')->count());
        $this->assertSame($expectedFileSize, ImportBatch::where('status', 'completed')->firstOrFail()->file_size);
        $this->assertDatabaseHas('publik_aktifs', [
            'konfirm_2027' => 'YES',
            'sales' => 'ELIO CESAR HUTAGAOL',
        ]);
        $this->assertDatabaseHas('baa_opens', [
            'selisih' => '75.25',
            'sales' => 'ELIO CESAR HUTAGAOL',
        ]);
    }

    public function test_incomplete_workbook_rolls_back_replacement_of_existing_data(): void
    {
        $completeWorkbook = $this->createWorkbook();
        $incompleteWorkbook = $this->createWorkbook(includeSoSheet: false);

        try {
            $this->post('/admin/upload-excel', ['file' => $this->uploadedWorkbook($completeWorkbook)])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->post('/admin/upload-excel', ['file' => $this->uploadedWorkbook($incompleteWorkbook)])
                ->assertRedirect()
                ->assertSessionHasErrors([
                    'file' => 'Sheet wajib "SO Open" tidak ditemukan atau namanya ambigu. Sheet terbaca: LK Jan-Nov, PLN Aktif, Publik Aktif, List BAA Open, Potensi Publik, Pivot, Summary Publik, MARDONI, Picture.',
                ]);
        } finally {
            foreach ([$completeWorkbook, $incompleteWorkbook] as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }
        }

        $this->assertSame(3, LkTransaction::count());
        $this->assertSame(1, BaaOpen::count());
        $this->assertSame(1, SoOpen::count());
        $this->assertSame(1, ImportBatch::where('status', 'failed')->count());
    }

    public function test_import_accepts_normalized_sheet_names_and_headers_below_title_rows(): void
    {
        $workbookPath = $this->createWorkbook();

        try {
            $workbook = IOFactory::load($workbookPath);
            $renamedSheets = [
                'LK Jan-Nov' => 'lk   2026',
                'PLN Aktif' => 'pln   AKTIF',
                'Publik Aktif' => 'publik   AKTIF',
                'List BAA Open' => 'list   BAA open',
                'SO Open' => 'so   OPEN',
                'Potensi Publik' => 'potensi   PUBLIK',
            ];

            foreach ($renamedSheets as $originalName => $normalizedName) {
                $sheet = $workbook->getSheetByName($originalName);
                $sheet->setTitle($normalizedName);
                $sheet->insertNewRowBefore(1, 2);
                $sheet->setCellValue('A1', 'Judul laporan');
                $sheet->setCellValue('A2', 'Diperbarui');
            }

            $workbook->getSheetByName('pln   AKTIF')->setCellValue('E4', '#N/A');
            (new Xlsx($workbook))->save($workbookPath);
            $workbook->disconnectWorksheets();

            $this->post('/admin/upload-excel', ['file' => $this->uploadedWorkbook($workbookPath)])
                ->assertRedirect()
                ->assertSessionHas('success');
        } finally {
            if (file_exists($workbookPath)) {
                unlink($workbookPath);
            }
        }

        $this->assertSame(3, LkTransaction::count());
        $this->assertDatabaseHas('pln_aktifs', ['sales' => null]);
    }

    public function test_data_parse_error_reports_sheet_and_row_and_rolls_back_the_batch(): void
    {
        $completeWorkbook = $this->createWorkbook();
        $invalidWorkbook = $this->createWorkbook(invalidRevenue: true);

        try {
            $this->post('/admin/upload-excel', ['file' => $this->uploadedWorkbook($completeWorkbook)])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->post('/admin/upload-excel', ['file' => $this->uploadedWorkbook($invalidWorkbook)])
                ->assertRedirect()
                ->assertSessionHasErrors([
                    'file' => 'Sheet Potensi Publik, baris 2: Format nilai nominal kolom Nominal Revenue tidak valid.',
                ]);
        } finally {
            foreach ([$completeWorkbook, $invalidWorkbook] as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }
        }

        $this->assertSame(1, ImportBatch::where('status', 'completed')->count());
        $this->assertSame(1, ImportBatch::where('status', 'failed')->count());
        $this->assertSame(3, LkTransaction::count());
        $this->assertSame(1, BaaOpen::count());
        $this->assertSame(1, SoOpen::count());
    }

    public function test_upload_rejects_non_excel_files(): void
    {
        $this->post('/admin/upload-excel', [
            'file' => UploadedFile::fake()->create('data.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('file');
    }

    private function createWorkbook(bool $includeSoSheet = true, bool $invalidRevenue = false): string
    {
        $workbook = new Spreadsheet;
        $transaction = $workbook->getActiveSheet();
        $transaction->setTitle('LK Jan-Nov');
        $transaction->fromArray([
            ['BULAN POSTING', 'SEGMEN', 'ID Customer', 'Customer Name', 'SBU Name', 'KP Name', 'SBU CODE', 'Grand Total', 'SEGMENICON', 'Org.dev', 'Kode VP', 'Service ID', 'Text/ ID Pel', 'Tanggal Aktivasi', 'CO/NR', 'ICON+ Product', 'SALES'],
            ['Jan-2026', 'UNIT PLN', '001', 'Customer PLN', 'SBU A', 'KP A', '01', '1.234,56', 'PLN', 'ORG', 'VP-01', 'S-01', 'P-01', '2026-01-05', 'CO', 'Internet', ' Elio Caesar '],
            ['Jan-2026', 'UNIT PLN', '001', 'Customer PLN', 'SBU A', 'KP A', '01', '1.234,56', 'PLN', 'ORG', 'VP-01', 'S-01', 'P-01', '2026-01-05', 'CO', 'Internet', ' Elio Caesar '],
            ['Feb-2026', 'Publik', '002', 'Customer Publik', 'SBU B', 'KP B', '02', '(100,50)', 'PUBLIK', 'ORG', 'VP-02', 'S-02', 'P-02', '2026-02-05', 'NR', 'Internet', 'Sita Sales'],
            ['TOTAL', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null],
            ['SUBTOTAL', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null],
            ['GRAND TOTAL', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null],
        ]);

        $pln = $workbook->createSheet()->setTitle('PLN Aktif');
        $pln->fromArray([
            ['serviceId', 'idCustomer', 'customerName', 'hargaPelanggan', 'Sales', 'namaProduk', 'tanggalAktivasi', 'tanggalAkhirKontrak', 'segmenCustomer'],
            ['PLN-001', '001', 'Customer PLN', 1000, 'Elio Caesar', 'Internet', '2026-01-01', '----/--/--', 'PLN'],
        ]);

        $publik = $workbook->createSheet()->setTitle('Publik Aktif');
        $publik->fromArray([
            ['serviceId', 'idCustomer', 'customerName', 'hargaPelanggan', 'Sales', 'namaProduk', 'tanggalAktivasi', 'tanggalAkhirKontrak', 'segmenCustomer', 'KONFIRM 2027'],
            ['PUB-001', '002', 'Customer Publik', 2000, 'ELIO CAESAR', 'Internet', '2026-01-01', '2027-12-31', 'Publik', 'YES'],
        ]);

        $baa = $workbook->createSheet()->setTitle('List BAA Open');
        $openHeaders = ['ID PA', 'NAMA PELANGGAN', 'LAYANAN', 'HARGA LAMA', 'HARGA BARU', 'SELISIH', 'SEGMEN', 'SALES'];
        $baa->fromArray([
            $openHeaders,
            ['BAA-01', 'Customer PLN', 'Internet', 100, 175.25, 75.25, 'PLN SBU', 'Elio Caesar'],
        ]);

        if ($includeSoSheet) {
            $so = $workbook->createSheet()->setTitle('SO Open');
            $so->fromArray([
                $openHeaders,
                ['SO-01', 'Customer Publik', 'Internet', 100, 150, 50, 'Publik', 'Sita Sales'],
            ]);
        }

        $potential = $workbook->createSheet()->setTitle('Potensi Publik');
        $potential->fromArray([
            ['No', 'PIC', 'Segmen / Lokasi', 'Project', 'Target', 'Priority', 'Potensi Revenue (Teks Asli)', 'Nominal Revenue (Rp)', 'Satuan Periode', 'Estimasi Revenue 2027', 'Report Date', 'Next Report', 'Progress Status', 'Next to do', 'Issue'],
            [1, 'Elio Caesar', 'Publik / Palembang', 'Project 2027', '2027', 'High', 'Rp 1.000.000 per bulan', $invalidRevenue ? 'bukan angka' : 1000000, 'Bulanan', 12000000, '2026-10-01', '2026-11-01', 'Prospek', 'Follow up', ''],
        ]);

        foreach (['Pivot', 'Summary Publik', 'MARDONI', 'Picture'] as $ignoredSheet) {
            $workbook->createSheet()->setTitle($ignoredSheet)->setCellValue('A1', 'Abaikan');
        }

        $path = tempnam(sys_get_temp_dir(), 'pendapatan-icon-');
        $xlsxPath = $path.'.xlsx';
        unlink($path);
        (new Xlsx($workbook))->save($xlsxPath);
        $workbook->disconnectWorksheets();

        return $xlsxPath;
    }

    private function uploadedWorkbook(string $path): UploadedFile
    {
        return new UploadedFile(
            $path,
            'Realisasi Pendapatan Jan-Nov 2026_Final.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
