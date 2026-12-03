<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Payment;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    /**
     * Display a clean, print-optimized report view.
     */
    public function print(Request $request)
    {
        $reportData = $this->getReportData($request);

        return view('reports.print', $reportData);
    }

    /**
     * Download the report as an A4 formatted PDF file using DomPDF.
     */
    public function download(Request $request): Response
    {
        $reportData = $this->getReportData($request);

        $pdf = Pdf::loadView('reports.pdf', $reportData)
            ->setPaper('a4', 'landscape');

        $tab = $reportData['tab'];
        $startDate = $reportData['startDate'];
        $endDate = $reportData['endDate'];

        return $pdf->download("Laporan-{$tab}-{$startDate}-sd-{$endDate}.pdf");
    }

    /**
     * Prepare dataset, metrics, and metadata for printing/PDF.
     *
     * @return array<string, mixed>
     */
    private function getReportData(Request $request): array
    {
        $tab = $request->query('tab', 'transaksi');
        $startDate = $request->query('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', Carbon::now()->endOfMonth()->toDateString());

        $company = CompanyProfile::current();

        $transactionsQuery = Transaction::query()
            ->with(['customer', 'payments'])
            ->whereDate('tanggal_transaksi', '>=', $startDate)
            ->whereDate('tanggal_transaksi', '<=', $endDate);

        $paymentsQuery = Payment::query()
            ->with(['transaction.customer', 'user'])
            ->whereDate('tanggal_bayar', '>=', $startDate)
            ->whereDate('tanggal_bayar', '<=', $endDate);

        $totalOmzet = (float) $transactionsQuery->sum('total_tagihan');
        $totalOrders = $transactionsQuery->count();
        $avgOrderValue = $totalOrders > 0 ? ($totalOmzet / $totalOrders) : 0;
        $totalKas = (float) $paymentsQuery->sum('jumlah_bayar');

        $piutangQuery = Transaction::with(['customer', 'payments'])
            ->where('status_pembayaran', '!=', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $startDate)
            ->whereDate('tanggal_transaksi', '<=', $endDate);

        $overdueQuery = Transaction::with(['customer', 'payments'])
            ->where('status_produksi', '!=', 'selesai')
            ->whereDate('deadline', '<', Carbon::today());

        if ($tab === 'kas') {
            $data = $paymentsQuery->orderBy('tanggal_bayar', 'asc')->get();
            $title = 'Laporan Penerimaan Kas Masuk';
        } elseif ($tab === 'piutang') {
            $data = $piutangQuery->orderBy('tanggal_transaksi', 'asc')->get();
            $title = 'Laporan Piutang & Tagihan Tertunggak';
        } elseif ($tab === 'overdue') {
            $data = $overdueQuery->orderBy('deadline', 'asc')->get();
            $title = 'Laporan Keterlambatan Produksi (Overdue)';
        } elseif ($tab === 'omzet') {
            $data = $transactionsQuery->orderBy('tanggal_transaksi', 'asc')->get();
            $title = 'Laporan Rekapitulasi Omzet Penjualan';
        } else {
            $data = $transactionsQuery->orderBy('tanggal_transaksi', 'asc')->get();
            $title = 'Laporan Rekapitulasi Transaksi';
        }

        $totalPiutang = $tab === 'piutang'
            ? (float) $data->sum(fn ($t) => $t->sisa_tagihan)
            : (float) $piutangQuery->get()->sum(fn ($t) => $t->sisa_tagihan);

        return [
            'tab' => $tab,
            'title' => $title,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'company' => $company,
            'data' => $data,
            'totalOmzet' => $totalOmzet,
            'totalOrders' => $totalOrders,
            'avgOrderValue' => $avgOrderValue,
            'totalKas' => $totalKas,
            'totalPiutang' => $totalPiutang,
            'printedBy' => auth()->user()?->name ?? 'Admin Operasional',
            'printedAt' => Carbon::now()->translatedFormat('d F Y, H:i').' WIB',
        ];
    }
}
