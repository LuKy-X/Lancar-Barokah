<?php

namespace Tests\Feature;

use App\Livewire\Reports\ReportIndex;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $petugas;

    private Customer $customer;

    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Owner Admin',
            'username' => 'adminowner',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->petugas = User::create([
            'name' => 'Staf Produksi',
            'username' => 'stafproduksi',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'is_active' => true,
        ]);

        CompanyProfile::create([
            'nama_usaha' => 'CV Lancar Barokah',
            'alamat' => 'Jl. Imogiri Timur KM 10, Bantul, Yogyakarta',
            'telepon' => '0274123456',
            'whatsapp' => '085642233904',
            'email' => 'info@lancarbarokah.com',
        ]);

        $this->customer = Customer::create([
            'no_customer' => 'CUST-0001',
            'nama' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'alamat' => 'Yogyakarta',
        ]);

        $this->transaction = Transaction::create([
            'invoice_no' => 'INV-TEST-001',
            'customer_id' => $this->customer->id,
            'user_id' => $this->admin->id,
            'tanggal_transaksi' => Carbon::now()->toDateString(),
            'deadline' => Carbon::now()->addDays(5)->toDateString(),
            'status_produksi' => 'cutting',
            'status_pembayaran' => 'belum_bayar',
            'subtotal' => 500000,
            'biaya_pengiriman' => 20000,
            'diskon' => 0,
            'total_tagihan' => 520000,
            'total_bayar' => 200000,
            'sisa_tagihan' => 320000,
        ]);

        Payment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->admin->id,
            'tanggal_bayar' => Carbon::now()->toDateString(),
            'jumlah_bayar' => 200000,
            'jenis_bayar' => 'dp',
            'metode_bayar' => 'transfer',
            'keterangan' => 'DP awal 40%',
        ]);
    }

    public function test_guest_is_redirected_from_reports(): void
    {
        $response = $this->get(route('reports.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_view_report_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.index'));
        $response->assertOk();
        $response->assertSeeLivewire(ReportIndex::class);
        $response->assertSeeText('Laporan & Rekapitulasi Bisnis');
        $response->assertSeeText('Ekspor Excel (.xlsx)');
        $response->assertSeeText('Cetak Dokumen Resmi');
        $response->assertSeeText('Unduh PDF');
        $response->assertSeeText('CSV');
    }

    public function test_csv_export_produces_clean_structured_file_with_totals(): void
    {
        $startDate = Carbon::now()->startOfMonth()->toDateString();
        $endDate = Carbon::now()->endOfMonth()->toDateString();

        Livewire::actingAs($this->admin)
            ->test(ReportIndex::class)
            ->set('activeTab', 'transaksi')
            ->call('exportCsv')
            ->assertFileDownloaded("Laporan-transaksi-{$startDate}-sd-{$endDate}.csv");

        $reportIndex = new ReportIndex;
        $reportIndex->activeTab = 'transaksi';
        $reportIndex->startDate = $startDate;
        $reportIndex->endDate = $endDate;

        $response = $reportIndex->exportCsv();

        $this->assertInstanceOf(StreamedResponse::class, $response);

        ob_start();
        $response->sendContent();
        $csvContent = ob_get_clean();

        // Check UTF-8 BOM
        $this->assertStringStartsWith(chr(0xEF).chr(0xBB).chr(0xBF), $csvContent);

        // Check Company & Report Title
        $this->assertStringContainsString('CV LANCAR BAROKAH', $csvContent);
        $this->assertStringContainsString('LAPORAN REKAPITULASI TRANSAKSI', $csvContent);

        // Check Delimiter ';'
        $this->assertStringContainsString(';', $csvContent);

        // Check Executive Summary Block
        $this->assertStringContainsString('RINGKASAN EKSEKUTIF PERIODE INI', $csvContent);

        // Check Data and Phone protection
        $this->assertStringContainsString('INV-TEST-001', $csvContent);
        $this->assertStringContainsString('081234567890', $csvContent);

        // Check Grand Total row
        $this->assertStringContainsString('TOTAL KESELURUHAN', $csvContent);
    }

    public function test_admin_can_open_official_print_view(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.print', [
            'tab' => 'transaksi',
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('DOKUMEN LAPORAN RESMI');
        $response->assertSee('CV LANCAR BAROKAH');
        $response->assertSee('INV-TEST-001');
        $response->assertSee('Budi Santoso');
        $response->assertSee('TOTAL KESELURUHAN');
        $response->assertSee('IRFAN WAHYU INDRAWAN');
    }

    public function test_admin_can_download_official_pdf_report(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.download', [
            'tab' => 'transaksi',
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_all_report_tabs_can_export_csv_and_print_without_errors(): void
    {
        $tabs = ['transaksi', 'omzet', 'kas', 'piutang', 'overdue'];

        foreach ($tabs as $tab) {
            // Test Livewire CSV Export
            Livewire::actingAs($this->admin)
                ->test(ReportIndex::class)
                ->set('activeTab', $tab)
                ->call('exportCsv')
                ->assertStatus(200);

            // Test Print Route
            $printResponse = $this->actingAs($this->admin)->get(route('reports.print', [
                'tab' => $tab,
                'start_date' => Carbon::now()->startOfMonth()->toDateString(),
                'end_date' => Carbon::now()->endOfMonth()->toDateString(),
            ]));
            $printResponse->assertOk();

            // Test PDF Route
            $pdfResponse = $this->actingAs($this->admin)->get(route('reports.download', [
                'tab' => $tab,
                'start_date' => Carbon::now()->startOfMonth()->toDateString(),
                'end_date' => Carbon::now()->endOfMonth()->toDateString(),
            ]));
            $pdfResponse->assertOk();
        }
    }

    public function test_excel_export_produces_valid_xlsx_file_for_all_tabs(): void
    {
        $startDate = Carbon::now()->startOfMonth()->toDateString();
        $endDate = Carbon::now()->endOfMonth()->toDateString();
        $tabs = ['transaksi', 'omzet', 'kas', 'piutang', 'overdue'];

        foreach ($tabs as $tab) {
            Livewire::actingAs($this->admin)
                ->test(ReportIndex::class)
                ->set('activeTab', $tab)
                ->call('exportExcel')
                ->assertFileDownloaded("Laporan-{$tab}-{$startDate}-sd-{$endDate}.xlsx");
        }
    }
}
