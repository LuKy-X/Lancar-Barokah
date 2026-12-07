<?php

namespace App\Livewire\Dashboard;

use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\ProductionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dashboard — Lancar Barokah')]
class DashboardIndex extends Component
{
    public function markAsPickedUp(int $transactionId, ProductionService $service): void
    {
        $transaction = Transaction::find($transactionId);
        if ($transaction) {
            try {
                $service->markAsPickedUp($transaction);
                $this->dispatch('toast', message: "Pesanan {$transaction->invoice_no} berhasil ditandai SUDAH DIAMBIL.", type: 'success');
            } catch (\Exception $e) {
                $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            }
        }
    }

    public function render()
    {
        $user = auth()->user();
        $isAdmin = $user && $user->isAdmin();
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // Common Operational Metrics
        $transaksiHariIniCount = Transaction::whereDate('tanggal_transaksi', $today)->count();
        $inProductionCount = Transaction::where('status_produksi', '!=', 'selesai')->count();
        $readyToPickupCount = Transaction::where('status_produksi', 'selesai')
            ->where('status_pengambilan', 'belum_diambil')
            ->count();

        $overdueCount = Transaction::where('status_produksi', '!=', 'selesai')
            ->whereDate('deadline', '<', $today)
            ->count();

        $urgentOrdersCount = Transaction::where('status_produksi', '!=', 'selesai')
            ->whereDate('deadline', '<=', $today->copy()->addDays(2))
            ->count();

        // Production stage breakdown
        $stageCounts = [
            'cutting' => Transaction::where('status_produksi', 'cutting')->count(),
            'jahit' => Transaction::where('status_produksi', 'jahit')->count(),
            'printing' => Transaction::where('status_produksi', 'printing')->count(),
            'packing' => Transaction::where('status_produksi', 'packing')->count(),
            'selesai' => Transaction::where('status_produksi', 'selesai')->count(),
        ];
        $totalActiveProduction = array_sum(array_slice($stageCounts, 0, 4));

        // Upcoming nearest deadlines (prioritas kerja mendesak)
        $upcomingDeadlines = Transaction::with(['customer', 'details'])
            ->where('status_produksi', '!=', 'selesai')
            ->orderBy('deadline', 'asc')
            ->take(6)
            ->get();

        // Ready to pickup orders (barang sudah selesai, belum diambil pelanggan)
        $readyToPickupOrders = Transaction::with(['customer', 'details'])
            ->where('status_produksi', 'selesai')
            ->where('status_pengambilan', 'belum_diambil')
            ->latest('updated_at')
            ->take(6)
            ->get();

        // Recent Transactions
        $recentTransactions = Transaction::with(['customer', 'user', 'details'])
            ->latest('tanggal_transaksi')
            ->take(6)
            ->get();

        // Admin-Specific Financial & Business Intelligence Data
        $adminData = [];
        if ($isAdmin) {
            $lastMonthStart = Carbon::now()->subMonth()->startOfMonth();
            $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

            $omzetBulanIni = (float) Transaction::whereDate('tanggal_transaksi', '>=', $startOfMonth)->sum('total_tagihan');
            $omzetBulanLalu = (float) Transaction::whereBetween('tanggal_transaksi', [$lastMonthStart, $lastMonthEnd])->sum('total_tagihan');
            $omzetHariIni = (float) Transaction::whereDate('tanggal_transaksi', $today)->sum('total_tagihan');

            $kasBulanIni = (float) Payment::whereDate('tanggal_bayar', '>=', $startOfMonth)->sum('jumlah_bayar');
            $kasHariIni = (float) Payment::whereDate('tanggal_bayar', $today)->sum('jumlah_bayar');

            $growthPercent = 0.0;
            if ($omzetBulanLalu > 0) {
                $growthPercent = round((($omzetBulanIni - $omzetBulanLalu) / $omzetBulanLalu) * 100, 1);
            }

            // Piutang (Total Tagihan - Total Bayar)
            $unpaidTransactions = Transaction::where('status_pembayaran', '!=', 'lunas')->get();
            $totalTagihanUnpaid = (float) $unpaidTransactions->sum('total_tagihan');
            $totalBayarUnpaid = (float) Payment::whereIn('transaction_id', $unpaidTransactions->pluck('id'))->sum('jumlah_bayar');
            $piutangBelumLunas = max(0, $totalTagihanUnpaid - $totalBayarUnpaid);

            // 7-Day Order Volume Activity Bar Chart Data
            $sevenDayStats = $this->buildSevenDayActivity($today);

            // Payment method breakdown (Cash vs Transfer vs QRIS) for this month
            $paymentMethodBreakdown = [
                'cash' => (float) Payment::where('metode_bayar', 'cash')->whereDate('tanggal_bayar', '>=', $startOfMonth)->sum('jumlah_bayar'),
                'transfer' => (float) Payment::where('metode_bayar', 'transfer')->whereDate('tanggal_bayar', '>=', $startOfMonth)->sum('jumlah_bayar'),
                'qris' => (float) Payment::where('metode_bayar', 'qris')->whereDate('tanggal_bayar', '>=', $startOfMonth)->sum('jumlah_bayar'),
            ];

            // Top Selling Products / Services this month
            $topProducts = TransactionDetail::select('nama_produk_snapshot', DB::raw('SUM(jumlah) as total_qty'), DB::raw('SUM(subtotal) as total_nominal'))
                ->whereHas('transaction', fn ($q) => $q->whereDate('tanggal_transaksi', '>=', $startOfMonth))
                ->groupBy('nama_produk_snapshot')
                ->orderByDesc('total_qty')
                ->take(5)
                ->get();

            $adminData = array_merge([
                'omzetBulanIni' => $omzetBulanIni,
                'omzetBulanLalu' => $omzetBulanLalu,
                'omzetHariIni' => $omzetHariIni,
                'growthPercent' => $growthPercent,
                'kasBulanIni' => $kasBulanIni,
                'kasHariIni' => $kasHariIni,
                'piutangBelumLunas' => $piutangBelumLunas,
                'paymentMethodBreakdown' => $paymentMethodBreakdown,
                'topProducts' => $topProducts,
            ], $sevenDayStats);
        }

        return view('livewire.dashboard.dashboard-index', array_merge([
            'isAdmin' => $isAdmin,
            'transaksiHariIniCount' => $transaksiHariIniCount,
            'inProductionCount' => $inProductionCount,
            'readyToPickupCount' => $readyToPickupCount,
            'overdueCount' => $overdueCount,
            'urgentOrdersCount' => $urgentOrdersCount,
            'stageCounts' => $stageCounts,
            'totalActiveProduction' => $totalActiveProduction,
            'upcomingDeadlines' => $upcomingDeadlines,
            'readyToPickupOrders' => $readyToPickupOrders,
            'recentTransactions' => $recentTransactions,
        ], $adminData));
    }

    /**
     * Build 7-day transaction trend chart metrics, Y-axis scale, and daily entries.
     *
     * @return array<string, mixed>
     */
    private function buildSevenDayActivity(Carbon $today): array
    {
        $startDate = $today->copy()->subDays(6);

        $grouped = Transaction::query()
            ->whereDate('tanggal_transaksi', '>=', $startDate->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $today->toDateString())
            ->get(['tanggal_transaksi', 'total_tagihan'])
            ->groupBy(fn (Transaction $tx): string => Carbon::parse($tx->tanggal_transaksi)->toDateString());

        $rawDays = [];
        $maxDayVal = 0.0;
        $total7Days = 0.0;
        $totalOrders7Days = 0;

        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $dateKey = $date->toDateString();
            $dayTransactions = $grouped->get($dateKey, collect());

            $daySum = (float) $dayTransactions->sum('total_tagihan');
            $dayCount = $dayTransactions->count();

            if ($daySum > $maxDayVal) {
                $maxDayVal = $daySum;
            }

            $total7Days += $daySum;
            $totalOrders7Days += $dayCount;

            $rawDays[] = [
                'day' => $date->translatedFormat('D'),
                'date' => $date->format('d/m'),
                'full_date' => $date->translatedFormat('d M Y'),
                'amount' => $daySum,
                'short_amount' => $this->formatCompactRupiah($daySum),
                'count' => $dayCount,
                'is_today' => $i === 0,
            ];
        }

        $chartCeiling = $this->computeNiceCeiling($maxDayVal);
        $avg7Days = $total7Days / 7;
        $avgLinePercent = $avg7Days > 0
            ? min(100.0, round(($avg7Days / $chartCeiling) * 100, 1))
            : 0.0;

        $peakDayLabel = '';
        $activityDays = array_map(function (array $day) use ($chartCeiling, $maxDayVal, &$peakDayLabel): array {
            $isPeak = $maxDayVal > 0 && $day['amount'] === $maxDayVal;
            if ($isPeak) {
                $peakDayLabel = strtoupper($day['day']).' ('.$day['date'].')';
            }

            $day['is_peak'] = $isPeak;
            $day['height_pct'] = $day['amount'] > 0
                ? round(($day['amount'] / $chartCeiling) * 100, 1)
                : 0.0;

            return $day;
        }, $rawDays);

        $yTicks = [];
        foreach ([100, 75, 50, 25, 0] as $pct) {
            $tickVal = ($chartCeiling * $pct) / 100;
            $yTicks[] = [
                'pct' => $pct,
                'label' => $pct === 0 ? '0' : $this->formatCompactRupiah($tickVal),
            ];
        }

        return [
            'activityDays' => $activityDays,
            'maxDayVal' => $maxDayVal,
            'chartCeiling' => $chartCeiling,
            'yTicks' => $yTicks,
            'total7Days' => $total7Days,
            'avg7Days' => $avg7Days,
            'avgLinePercent' => $avgLinePercent,
            'totalOrders7Days' => $totalOrders7Days,
            'peakDayLabel' => $peakDayLabel,
            'rangeLabel' => $startDate->translatedFormat('d M').' – '.$today->translatedFormat('d M Y'),
        ];
    }

    /**
     * Compute a clean Y-axis upper bound divisible neatly into 4 grid intervals.
     */
    private function computeNiceCeiling(float $maxVal): float
    {
        if ($maxVal <= 0) {
            return 1000000.0;
        }

        $magnitude = pow(10, floor(log10($maxVal)));
        $normalized = $maxVal / $magnitude;

        $factor = match (true) {
            $normalized <= 1.0 => 1.0,
            $normalized <= 2.0 => 2.0,
            $normalized <= 4.0 => 4.0,
            $normalized <= 6.0 => 6.0,
            $normalized <= 8.0 => 8.0,
            default => 10.0,
        };

        return $factor * $magnitude;
    }

    /**
     * Format Rupiah values compactly for chart axis ticks and direct bar labels.
     */
    private function formatCompactRupiah(float $amount): string
    {
        if ($amount <= 0) {
            return '0';
        }

        if ($amount >= 1000000000) {
            return rtrim(rtrim(number_format($amount / 1000000000, 1, ',', '.'), '0'), ',').'M';
        }

        if ($amount >= 1000000) {
            return rtrim(rtrim(number_format($amount / 1000000, 1, ',', '.'), '0'), ',').'jt';
        }

        if ($amount >= 1000) {
            return number_format($amount / 1000, 0, ',', '.').'rb';
        }

        return number_format($amount, 0, ',', '.');
    }
}
