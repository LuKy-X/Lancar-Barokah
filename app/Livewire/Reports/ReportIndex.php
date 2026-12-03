<?php

namespace App\Livewire\Reports;

use App\Models\CompanyProfile;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\ReportExcelService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Laporan Bisnis & Rekapitulasi')]
class ReportIndex extends Component
{
    public string $activeTab = 'transaksi'; // transaksi, omzet, kas, piutang, overdue

    public string $startDate = '';

    public string $endDate = '';

    public string $datePreset = 'month'; // today, week, month, last_month, year, custom

    public function mount(): void
    {
        $this->applyPreset('month');
    }

    public function applyPreset(string $preset): void
    {
        $this->datePreset = $preset;

        switch ($preset) {
            case 'today':
                $this->startDate = Carbon::today()->toDateString();
                $this->endDate = Carbon::today()->toDateString();
                break;
            case 'week':
                $this->startDate = Carbon::now()->startOfWeek()->toDateString();
                $this->endDate = Carbon::now()->endOfWeek()->toDateString();
                break;
            case 'month':
                $this->startDate = Carbon::now()->startOfMonth()->toDateString();
                $this->endDate = Carbon::now()->endOfMonth()->toDateString();
                break;
            case 'last_month':
                $this->startDate = Carbon::now()->subMonth()->startOfMonth()->toDateString();
                $this->endDate = Carbon::now()->subMonth()->endOfMonth()->toDateString();
                break;
            case 'year':
                $this->startDate = Carbon::now()->startOfYear()->toDateString();
                $this->endDate = Carbon::now()->endOfYear()->toDateString();
                break;
        }
    }

    public function exportExcel(ReportExcelService $excelService): StreamedResponse
    {
        return $excelService->export($this->activeTab, $this->startDate, $this->endDate);
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = "Laporan-{$this->activeTab}-{$this->startDate}-sd-{$this->endDate}.csv";

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel compatibility

            $company = CompanyProfile::current();
            $companyName = strtoupper($company->nama_usaha ?? 'CV LANCAR BAROKAH');
            $printedBy = auth()->user()?->name ?? 'Admin Operasional';
            $printedAt = Carbon::now()->translatedFormat('d F Y, H:i').' WIB';

            // Calculate KPI Summaries for Metadata Header
            $txQuery = Transaction::query()
                ->whereDate('tanggal_transaksi', '>=', $this->startDate)
                ->whereDate('tanggal_transaksi', '<=', $this->endDate);

            $payQuery = Payment::query()
                ->whereDate('tanggal_bayar', '>=', $this->startDate)
                ->whereDate('tanggal_bayar', '<=', $this->endDate);

            $totalOmzet = (float) $txQuery->sum('total_tagihan');
            $totalOrders = $txQuery->count();
            $totalKas = (float) $payQuery->sum('jumlah_bayar');
            $totalPiutang = (float) Transaction::with('payments')
                ->where('status_pembayaran', '!=', 'lunas')
                ->get()
                ->sum(fn (Transaction $t) => $t->sisa_tagihan);

            // 1. Corporate Header & Metadata
            fputcsv($handle, [$companyName, 'SABLON & KONVEKSI'], ';');
            fputcsv($handle, [$company->alamat ?? ''], ';');
            fputcsv($handle, ['WhatsApp/Telp: '.($company->whatsapp ?? $company->telepon ?? '-'), 'Email: '.($company->email ?? '-')], ';');
            fputcsv($handle, [], ';');

            // 2. Report Title & Filter Info
            $tabTitles = [
                'transaksi' => 'LAPORAN REKAPITULASI TRANSAKSI',
                'omzet' => 'LAPORAN REKAPITULASI OMZET PENJUALAN',
                'kas' => 'LAPORAN PENERIMAAN KAS MASUK',
                'piutang' => 'LAPORAN PIUTANG & TAGIHAN TERTUNGGAK',
                'overdue' => 'LAPORAN KETERLAMBATAN PRODUKSI (OVERDUE)',
            ];
            $title = $tabTitles[$this->activeTab] ?? 'LAPORAN BISNIS';

            fputcsv($handle, [$title], ';');
            fputcsv($handle, ['Periode Tanggal', $this->startDate.' s/d '.$this->endDate], ';');
            fputcsv($handle, ['Waktu Ekspor', $printedAt], ';');
            fputcsv($handle, ['Petugas Ekspor', $printedBy], ';');
            fputcsv($handle, [], ';');

            // 3. Executive KPI Summary Block
            fputcsv($handle, ['RINGKASAN EKSEKUTIF PERIODE INI'], ';');
            fputcsv($handle, ['Total Omzet Pesanan', 'Rp '.number_format($totalOmzet, 0, ',', '.'), 'Total Kas Masuk Terkumpul', 'Rp '.number_format($totalKas, 0, ',', '.')], ';');
            fputcsv($handle, ['Total Transaksi Pesanan', $totalOrders.' Transaksi', 'Total Piutang Berjalan', 'Rp '.number_format($totalPiutang, 0, ',', '.')], ';');
            fputcsv($handle, [], ';');

            // 4. Main Data Table
            if ($this->activeTab === 'kas') {
                fputcsv($handle, ['No', 'Tanggal Bayar', 'No. Invoice', 'Pelanggan', 'Jenis Pembayaran', 'Metode Bayar', 'Keterangan', 'Petugas', 'Jumlah Bayar (Rp)'], ';');

                $payments = Payment::with(['transaction.customer', 'user'])
                    ->whereDate('tanggal_bayar', '>=', $this->startDate)
                    ->whereDate('tanggal_bayar', '<=', $this->endDate)
                    ->orderBy('tanggal_bayar', 'asc')
                    ->get();

                $sumKas = 0;
                foreach ($payments as $idx => $p) {
                    $sumKas += $p->jumlah_bayar;
                    fputcsv($handle, [
                        $idx + 1,
                        $p->tanggal_bayar->format('Y-m-d'),
                        $p->transaction->invoice_no ?? '-',
                        $p->transaction->customer->nama ?? '-',
                        strtoupper($p->jenis_bayar),
                        strtoupper($p->metode_bayar),
                        $p->keterangan ?? '-',
                        $p->user->name ?? '-',
                        $p->jumlah_bayar,
                    ], ';');
                }

                // Summary Row
                fputcsv($handle, ['TOTAL KAS MASUK', '', '', '', '', '', '', '', $sumKas], ';');

            } elseif ($this->activeTab === 'piutang') {
                fputcsv($handle, ['No', 'No. Invoice', 'Tanggal Transaksi', 'Target Deadline', 'Pelanggan', 'No. WhatsApp', 'Total Tagihan (Rp)', 'Telah Dibayar (Rp)', 'Sisa Piutang (Rp)'], ';');

                $unpaid = Transaction::with(['customer', 'payments'])
                    ->where('status_pembayaran', '!=', 'lunas')
                    ->whereDate('tanggal_transaksi', '>=', $this->startDate)
                    ->whereDate('tanggal_transaksi', '<=', $this->endDate)
                    ->orderBy('tanggal_transaksi', 'asc')
                    ->get();

                $sumTagihan = 0;
                $sumBayar = 0;
                $sumSisa = 0;

                foreach ($unpaid as $idx => $t) {
                    $sumTagihan += $t->total_tagihan;
                    $sumBayar += $t->total_bayar;
                    $sumSisa += $t->sisa_tagihan;
                    $phone = $t->customer->no_hp ? "=\"'".$t->customer->no_hp."'\"" : '-';

                    fputcsv($handle, [
                        $idx + 1,
                        $t->invoice_no,
                        $t->tanggal_transaksi->format('Y-m-d'),
                        $t->deadline ? $t->deadline->format('Y-m-d') : '-',
                        $t->customer->nama ?? '-',
                        $phone,
                        $t->total_tagihan,
                        $t->total_bayar,
                        $t->sisa_tagihan,
                    ], ';');
                }

                // Summary Row
                fputcsv($handle, ['TOTAL KESELURUHAN', '', '', '', '', '', $sumTagihan, $sumBayar, $sumSisa], ';');

            } elseif ($this->activeTab === 'overdue') {
                fputcsv($handle, ['No', 'No. Invoice', 'Tanggal Transaksi', 'Target Deadline', 'Pelanggan', 'No. WhatsApp', 'Status Produksi', 'Status Bayar', 'Total Tagihan (Rp)', 'Sisa Piutang (Rp)'], ';');

                $overdue = Transaction::with(['customer', 'payments'])
                    ->where('status_produksi', '!=', 'selesai')
                    ->whereDate('deadline', '<', Carbon::today())
                    ->orderBy('deadline', 'asc')
                    ->get();

                $sumTagihan = 0;
                $sumSisa = 0;

                foreach ($overdue as $idx => $t) {
                    $sumTagihan += $t->total_tagihan;
                    $sumSisa += $t->sisa_tagihan;
                    $phone = $t->customer->no_hp ? "=\"'".$t->customer->no_hp."'\"" : '-';

                    fputcsv($handle, [
                        $idx + 1,
                        $t->invoice_no,
                        $t->tanggal_transaksi->format('Y-m-d'),
                        $t->deadline ? $t->deadline->format('Y-m-d') : '-',
                        $t->customer->nama ?? '-',
                        $phone,
                        strtoupper($t->status_produksi),
                        strtoupper(str_replace('_', ' ', $t->status_pembayaran)),
                        $t->total_tagihan,
                        $t->sisa_tagihan,
                    ], ';');
                }

                // Summary Row
                fputcsv($handle, ['TOTAL KESELURUHAN', '', '', '', '', '', '', '', $sumTagihan, $sumSisa], ';');

            } else { // transaksi & omzet
                fputcsv($handle, [
                    'No',
                    'No. Invoice',
                    'Tanggal Transaksi',
                    'Target Deadline',
                    'Pelanggan',
                    'No. WhatsApp',
                    'Status Produksi',
                    'Status Bayar',
                    'Subtotal (Rp)',
                    'Ongkir (Rp)',
                    'Diskon (Rp)',
                    'Total Tagihan (Rp)',
                    'Total Bayar (Rp)',
                    'Sisa Tagihan (Rp)',
                ], ';');

                $transactions = Transaction::with(['customer', 'payments'])
                    ->whereDate('tanggal_transaksi', '>=', $this->startDate)
                    ->whereDate('tanggal_transaksi', '<=', $this->endDate)
                    ->orderBy('tanggal_transaksi', 'asc')
                    ->get();

                $sumSubtotal = 0;
                $sumOngkir = 0;
                $sumDiskon = 0;
                $sumTagihan = 0;
                $sumBayar = 0;
                $sumSisa = 0;

                foreach ($transactions as $idx => $t) {
                    $sumSubtotal += $t->subtotal;
                    $sumOngkir += $t->biaya_pengiriman;
                    $sumDiskon += ($t->diskon + $t->refund);
                    $sumTagihan += $t->total_tagihan;
                    $sumBayar += $t->total_bayar;
                    $sumSisa += $t->sisa_tagihan;
                    $phone = $t->customer->no_hp ? "=\"'".$t->customer->no_hp."'\"" : '-';

                    fputcsv($handle, [
                        $idx + 1,
                        $t->invoice_no,
                        $t->tanggal_transaksi->format('Y-m-d'),
                        $t->deadline ? $t->deadline->format('Y-m-d') : '-',
                        $t->customer->nama ?? '-',
                        $phone,
                        strtoupper($t->status_produksi),
                        strtoupper(str_replace('_', ' ', $t->status_pembayaran)),
                        $t->subtotal,
                        $t->biaya_pengiriman,
                        ($t->diskon + $t->refund),
                        $t->total_tagihan,
                        $t->total_bayar,
                        $t->sisa_tagihan,
                    ], ';');
                }

                // Summary Row
                fputcsv($handle, [
                    'TOTAL KESELURUHAN',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    $sumSubtotal,
                    $sumOngkir,
                    $sumDiskon,
                    $sumTagihan,
                    $sumBayar,
                    $sumSisa,
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render()
    {
        $transactionsQuery = Transaction::query()
            ->with(['customer', 'payments'])
            ->whereDate('tanggal_transaksi', '>=', $this->startDate)
            ->whereDate('tanggal_transaksi', '<=', $this->endDate);

        $paymentsQuery = Payment::query()
            ->with(['transaction.customer', 'user'])
            ->whereDate('tanggal_bayar', '>=', $this->startDate)
            ->whereDate('tanggal_bayar', '<=', $this->endDate);

        // Metrics for summary
        $totalOmzet = (float) $transactionsQuery->sum('total_tagihan');
        $totalOrders = $transactionsQuery->count();
        $avgOrderValue = $totalOrders > 0 ? ($totalOmzet / $totalOrders) : 0;

        $totalKas = (float) $paymentsQuery->sum('jumlah_bayar');

        $piutangQuery = Transaction::with('customer')->where('status_pembayaran', '!=', 'lunas');
        $totalPiutangCount = $piutangQuery->count();

        $overdueQuery = Transaction::with('customer')
            ->where('status_produksi', '!=', 'selesai')
            ->whereDate('deadline', '<', Carbon::today());
        $totalOverdueCount = $overdueQuery->count();

        // Data collection based on active tab
        if ($this->activeTab === 'kas') {
            $data = $paymentsQuery->latest('tanggal_bayar')->get();
        } elseif ($this->activeTab === 'piutang') {
            $data = $piutangQuery->latest('tanggal_transaksi')->get();
        } elseif ($this->activeTab === 'overdue') {
            $data = $overdueQuery->orderBy('deadline', 'asc')->get();
        } else {
            $data = $transactionsQuery->latest('tanggal_transaksi')->get();
        }

        return view('livewire.reports.report-index', [
            'data' => $data,
            'totalOmzet' => $totalOmzet,
            'totalOrders' => $totalOrders,
            'avgOrderValue' => $avgOrderValue,
            'totalKas' => $totalKas,
            'totalPiutangCount' => $totalPiutangCount,
            'totalOverdueCount' => $totalOverdueCount,
        ]);
    }
}
