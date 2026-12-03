<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\TransactionStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();
        $petugas = User::where('role', 'petugas')->first() ?? $admin;

        $customers = Customer::all();
        $products = Product::all();
        $paymentMethods = PaymentMethod::all();

        if ($customers->isEmpty() || $products->isEmpty()) {
            return;
        }

        // Clean previous transaction records to ensure clean, non-duplicated seeding
        TransactionStatusHistory::query()->delete();
        Payment::query()->delete();
        TransactionDetail::query()->delete();
        Transaction::query()->delete();

        $now = Carbon::now();
        $today = Carbon::today();

        // 16 Structured, highly realistic transactions for client demonstration
        $orderTemplates = [
            // ==========================================
            // TRANSAKSI BULAN LALU (Baseline Omzet Pembanding)
            // ==========================================
            [
                'customer_code' => 'CUST-0001', // Komunitas Gowes Solo
                'user' => $admin,
                'created_at' => $now->copy()->subDays(35),
                'deadline' => $now->copy()->subDays(25),
                'status_produksi' => 'selesai',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'diambil',
                'catatan' => 'Jersey event fun bike 100 peserta. Sablon plastisol full color.',
                'items' => [
                    ['kode' => 'PRD-001', 'ukuran' => 'L', 'qty' => 60, 'harga' => 45000],
                    ['kode' => 'PRD-001', 'ukuran' => 'XL', 'qty' => 40, 'harga' => 45000],
                    ['kode' => 'SRV-001', 'ukuran' => null, 'qty' => 100, 'harga' => 15000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 3000000, 'date' => $now->copy()->subDays(35)],
                    ['jenis' => 'pelunasan', 'metode' => 'transfer', 'amount' => 3000000, 'date' => $now->copy()->subDays(25)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing', 'selesai'],
            ],
            [
                'customer_code' => 'CUST-0003', // PT Maju Bersama Logistik
                'user' => $petugas,
                'created_at' => $now->copy()->subDays(30),
                'deadline' => $now->copy()->subDays(20),
                'status_produksi' => 'selesai',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'diambil',
                'catatan' => 'Polo shirt seragam driver dan staff operasional gudang.',
                'items' => [
                    ['kode' => 'PRD-003', 'ukuran' => 'M', 'qty' => 30, 'harga' => 68000],
                    ['kode' => 'PRD-003', 'ukuran' => 'L', 'qty' => 20, 'harga' => 68000],
                    ['kode' => 'SRV-004', 'ukuran' => null, 'qty' => 50, 'harga' => 12000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 2000000, 'date' => $now->copy()->subDays(30)],
                    ['jenis' => 'pelunasan', 'metode' => 'cash', 'amount' => 2000000, 'date' => $now->copy()->subDays(20)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing', 'selesai'],
            ],
            [
                'customer_code' => 'CUST-0004', // SMA Negeri 1 Sukoharjo (OSIS)
                'user' => $admin,
                'created_at' => $now->copy()->subDays(25),
                'deadline' => $now->copy()->subDays(15),
                'status_produksi' => 'selesai',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'diambil',
                'catatan' => 'Hoodie jumper panitia pensi tahunan.',
                'items' => [
                    ['kode' => 'PRD-004', 'ukuran' => 'L', 'qty' => 30, 'harga' => 125000],
                    ['kode' => 'SRV-003', 'ukuran' => null, 'qty' => 30, 'harga' => 25000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'qris', 'amount' => 2500000, 'date' => $now->copy()->subDays(25)],
                    ['jenis' => 'pelunasan', 'metode' => 'transfer', 'amount' => 2000000, 'date' => $now->copy()->subDays(15)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing', 'selesai'],
            ],
            [
                'customer_code' => 'CUST-0005', // Kedai Kopi Senja Teduh
                'user' => $petugas,
                'created_at' => $now->copy()->subDays(22),
                'deadline' => $now->copy()->subDays(12),
                'status_produksi' => 'selesai',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'diambil',
                'catatan' => 'Tote bag kanvas merchandise pembukaan cabang baru.',
                'items' => [
                    ['kode' => 'PRD-005', 'ukuran' => '30x40', 'qty' => 60, 'harga' => 25000],
                    ['kode' => 'SRV-002', 'ukuran' => null, 'qty' => 60, 'harga' => 8000],
                ],
                'payments' => [
                    ['jenis' => 'pelunasan', 'metode' => 'qris', 'amount' => 1980000, 'date' => $now->copy()->subDays(22)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing', 'selesai'],
            ],

            // ==========================================
            // TRANSAKSI BULAN INI (Aktif & Berjalan)
            // ==========================================
            // Selesai & Diambil (2 minggu lalu)
            [
                'customer_code' => 'CUST-0003', // PT Maju Bersama Logistik
                'user' => $admin,
                'created_at' => $now->copy()->subDays(14),
                'deadline' => $now->copy()->subDays(4),
                'status_produksi' => 'selesai',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'diambil',
                'catatan' => 'Kemeja PDL dinas lapangan bordir nama dada dan logo punggung.',
                'items' => [
                    ['kode' => 'PRD-006', 'ukuran' => 'M', 'qty' => 40, 'harga' => 110000],
                    ['kode' => 'PRD-006', 'ukuran' => 'L', 'qty' => 40, 'harga' => 110000],
                    ['kode' => 'SRV-004', 'ukuran' => null, 'qty' => 80, 'harga' => 12000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 5000000, 'date' => $now->copy()->subDays(14)],
                    ['jenis' => 'pelunasan', 'metode' => 'transfer', 'amount' => 4760000, 'date' => $now->copy()->subDays(4)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing', 'selesai'],
            ],
            // Selesai & Siap Diambil (Belum Diambil - Mengisi Widget Dashboard "Siap Diambil")
            [
                'customer_code' => 'CUST-0004', // SMA Negeri 1 Sukoharjo (OSIS)
                'user' => $petugas,
                'created_at' => $now->copy()->subDays(10),
                'deadline' => $now->copy()->subDays(2),
                'status_produksi' => 'selesai',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Barang sudah dipacking rapi di gudang depan. Menunggu penjemputan oleh ketua panitia OSIS.',
                'items' => [
                    ['kode' => 'PRD-004', 'ukuran' => 'M', 'qty' => 20, 'harga' => 125000],
                    ['kode' => 'PRD-004', 'ukuran' => 'L', 'qty' => 25, 'harga' => 125000],
                    ['kode' => 'SRV-003', 'ukuran' => null, 'qty' => 45, 'harga' => 25000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 3500000, 'date' => $now->copy()->subDays(10)],
                    ['jenis' => 'pelunasan', 'metode' => 'transfer', 'amount' => 3250000, 'date' => $now->copy()->subDays(2)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing', 'selesai'],
            ],
            // OVERDUE / TELAT (Sengaja dibuat untuk mendemonstrasikan peringatan badge merah Overdue!)
            [
                'customer_code' => 'CUST-0008', // Bengkel Motor Rejeki Lancar
                'user' => $admin,
                'created_at' => $now->copy()->subDays(8),
                'deadline' => $now->copy()->subDays(1), // Deadline kemarin!
                'status_produksi' => 'printing',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Perhatian: Approval warna sablon rubber dari pihak mekanik sempat tertunda. Segera diprioritaskan!',
                'items' => [
                    ['kode' => 'PRD-002', 'ukuran' => 'L', 'qty' => 25, 'harga' => 52000],
                    ['kode' => 'PRD-002', 'ukuran' => 'XL', 'qty' => 15, 'harga' => 52000],
                    ['kode' => 'SRV-002', 'ukuran' => null, 'qty' => 40, 'harga' => 8000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'cash', 'amount' => 1200000, 'date' => $now->copy()->subDays(8)],
                ],
                'history' => ['cutting', 'jahit', 'printing'],
            ],
            // Packing #1: Deadline Hari Ini (Prioritas Mendesak Hari Ini!)
            [
                'customer_code' => 'CUST-0005', // Kedai Kopi Senja Teduh
                'user' => $petugas,
                'created_at' => $now->copy()->subDays(6),
                'deadline' => $today->copy(), // Deadline hari ini!
                'status_produksi' => 'packing',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Finishing setrika uap dan masukkan ke plastik OPP berperekat seal. Rencana diambil sore hari.',
                'items' => [
                    ['kode' => 'PRD-005', 'ukuran' => '30x40', 'qty' => 100, 'harga' => 25000],
                    ['kode' => 'SRV-002', 'ukuran' => null, 'qty' => 100, 'harga' => 8000],
                    ['kode' => 'MAT-001', 'ukuran' => null, 'qty' => 100, 'harga' => 1500],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'qris', 'amount' => 2000000, 'date' => $now->copy()->subDays(6)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing'],
            ],
            // Packing #2: Deadline Besok (Mendekati Deadline!)
            [
                'customer_code' => 'CUST-0006', // BEM FK UNS
                'user' => $admin,
                'created_at' => $now->copy()->subDays(5),
                'deadline' => $today->copy()->addDays(1), // Deadline besok!
                'status_produksi' => 'packing',
                'status_pembayaran' => 'cicilan',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Kaos bakti sosial mahasiswa FK. Sedang proses pelipatan dan quality control benang.',
                'items' => [
                    ['kode' => 'PRD-001', 'ukuran' => 'M', 'qty' => 30, 'harga' => 45000],
                    ['kode' => 'PRD-001', 'ukuran' => 'L', 'qty' => 30, 'harga' => 45000],
                    ['kode' => 'SRV-001', 'ukuran' => null, 'qty' => 60, 'harga' => 15000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 1500000, 'date' => $now->copy()->subDays(5)],
                    ['jenis' => 'cicilan', 'metode' => 'transfer', 'amount' => 1000000, 'date' => $now->copy()->subDays(2)],
                ],
                'history' => ['cutting', 'jahit', 'printing', 'packing'],
            ],
            // Printing #1: 4 hari lalu
            [
                'customer_code' => 'CUST-0002', // Karang Taruna Merdeka
                'user' => $petugas,
                'created_at' => $now->copy()->subDays(4),
                'deadline' => $today->copy()->addDays(3),
                'status_produksi' => 'printing',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Sablon plastisol warna merah cabe dan putih pada kaos hitam combed 30s.',
                'items' => [
                    ['kode' => 'PRD-001', 'ukuran' => 'L', 'qty' => 50, 'harga' => 45000],
                    ['kode' => 'PRD-001', 'ukuran' => 'XL', 'qty' => 25, 'harga' => 45000],
                    ['kode' => 'SRV-001', 'ukuran' => null, 'qty' => 75, 'harga' => 15000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'qris', 'amount' => 2500000, 'date' => $now->copy()->subDays(4)],
                ],
                'history' => ['cutting', 'jahit', 'printing'],
            ],
            // Printing #2: 3 hari lalu
            [
                'customer_code' => 'CUST-0007', // CV Berkah Abadi Transport
                'user' => $admin,
                'created_at' => $now->copy()->subDays(3),
                'deadline' => $today->copy()->addDays(4),
                'status_produksi' => 'printing',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Polo shirt lacoste CVC dengan sablon DTF gradasi logo perusahaan di dada kiri dan punggung.',
                'items' => [
                    ['kode' => 'PRD-003', 'ukuran' => 'L', 'qty' => 20, 'harga' => 68000],
                    ['kode' => 'PRD-003', 'ukuran' => 'XL', 'qty' => 15, 'harga' => 68000],
                    ['kode' => 'SRV-003', 'ukuran' => null, 'qty' => 35, 'harga' => 25000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 1800000, 'date' => $now->copy()->subDays(3)],
                ],
                'history' => ['cutting', 'jahit', 'printing'],
            ],
            // Jahit #1: 2 hari lalu
            [
                'customer_code' => 'CUST-0009', // Pondok Pesantren Al-Barokah
                'user' => $petugas,
                'created_at' => $now->copy()->subDays(2),
                'deadline' => $today->copy()->addDays(5),
                'status_produksi' => 'jahit',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Kemeja seragam pengurus pesantren bahan American Drill warna hijau botol.',
                'items' => [
                    ['kode' => 'PRD-006', 'ukuran' => 'M', 'qty' => 25, 'harga' => 110000],
                    ['kode' => 'PRD-006', 'ukuran' => 'L', 'qty' => 25, 'harga' => 110000],
                    ['kode' => 'SRV-004', 'ukuran' => null, 'qty' => 50, 'harga' => 12000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 3000000, 'date' => $now->copy()->subDays(2)],
                ],
                'history' => ['cutting', 'jahit'],
            ],
            // Jahit #2: Kemarin (1 hari lalu)
            [
                'customer_code' => 'CUST-0010', // Alumni SMANSA Solo
                'user' => $admin,
                'created_at' => $now->copy()->subDays(1),
                'deadline' => $today->copy()->addDays(6),
                'status_produksi' => 'jahit',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Kaos reuni akbar combed 24s hitam solid jahit rantai pundak standar distro.',
                'items' => [
                    ['kode' => 'PRD-002', 'ukuran' => 'L', 'qty' => 45, 'harga' => 52000],
                    ['kode' => 'PRD-002', 'ukuran' => 'XL', 'qty' => 40, 'harga' => 52000],
                    ['kode' => 'SRV-001', 'ukuran' => null, 'qty' => 85, 'harga' => 15000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'transfer', 'amount' => 3000000, 'date' => $now->copy()->subDays(1)],
                ],
                'history' => ['cutting', 'jahit'],
            ],
            // Cutting #1: Hari Ini Pagi (Baru Masuk - DP QRIS)
            [
                'customer_code' => 'CUST-0001', // Komunitas Gowes Solo
                'user' => $petugas,
                'created_at' => $today->copy()->addHours(8)->addMinutes(30),
                'deadline' => $today->copy()->addDays(7),
                'status_produksi' => 'cutting',
                'status_pembayaran' => 'dp',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Kaos gowes edisi night ride. Bahan katun combed 30s navy.',
                'items' => [
                    ['kode' => 'PRD-001', 'ukuran' => 'M', 'qty' => 20, 'harga' => 45000],
                    ['kode' => 'PRD-001', 'ukuran' => 'L', 'qty' => 30, 'harga' => 45000],
                    ['kode' => 'SRV-001', 'ukuran' => null, 'qty' => 50, 'harga' => 15000],
                ],
                'payments' => [
                    ['jenis' => 'dp', 'metode' => 'qris', 'amount' => 1500000, 'date' => $today->copy()],
                ],
                'history' => ['cutting'],
            ],
            // Cutting #2: Hari Ini Siang (Baru Masuk - Lunas Cash Workshop)
            [
                'customer_code' => 'CUST-0005', // Kedai Kopi Senja Teduh
                'user' => $admin,
                'created_at' => $today->copy()->addHours(11)->addMinutes(15),
                'deadline' => $today->copy()->addDays(5),
                'status_produksi' => 'cutting',
                'status_pembayaran' => 'lunas',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Kaos polo seragam barista kedai kopi. Bordir logo dada kiri. Pembayaran lunas di kasir.',
                'items' => [
                    ['kode' => 'PRD-003', 'ukuran' => 'S', 'qty' => 10, 'harga' => 68000],
                    ['kode' => 'PRD-003', 'ukuran' => 'M', 'qty' => 20, 'harga' => 68000],
                    ['kode' => 'SRV-004', 'ukuran' => null, 'qty' => 30, 'harga' => 12000],
                ],
                'payments' => [
                    ['jenis' => 'pelunasan', 'metode' => 'cash', 'amount' => 2400000, 'date' => $today->copy()],
                ],
                'history' => ['cutting'],
            ],
            // Cutting #3: Hari Ini Sore (Baru Masuk - Belum Bayar / Menunggu PO)
            [
                'customer_code' => 'CUST-0003', // PT Maju Bersama Logistik
                'user' => $petugas,
                'created_at' => $today->copy()->addHours(13)->addMinutes(45),
                'deadline' => $today->copy()->addDays(8),
                'status_produksi' => 'cutting',
                'status_pembayaran' => 'belum_bayar',
                'status_pengambilan' => 'belum_diambil',
                'catatan' => 'Goodie bag seminar logistik nasional. Desain sablon sudah fix, invoice penagihan telah dikirim ke finance.',
                'items' => [
                    ['kode' => 'PRD-005', 'ukuran' => '30x40', 'qty' => 100, 'harga' => 25000],
                    ['kode' => 'SRV-002', 'ukuran' => null, 'qty' => 100, 'harga' => 8000],
                ],
                'payments' => [],
                'history' => ['cutting'],
            ],
        ];

        // Group invoice numbers by date to generate realistic dynamic sequences e.g. INV-20261023-001
        $dateCounters = [];

        foreach ($orderTemplates as $orderData) {
            $customer = $customers->firstWhere('no_customer', $orderData['customer_code']) ?? $customers->first();
            $orderDate = Carbon::parse($orderData['created_at']);
            $dateKey = $orderDate->format('Ymd');

            if (! isset($dateCounters[$dateKey])) {
                $dateCounters[$dateKey] = 1;
            } else {
                $dateCounters[$dateKey]++;
            }

            $seq = str_pad((string) $dateCounters[$dateKey], 3, '0', STR_PAD_LEFT);
            $invoiceNo = "INV-{$dateKey}-{$seq}";

            // Calculate item subtotals
            $subtotal = 0;
            $itemsToInsert = [];
            foreach ($orderData['items'] as $item) {
                $product = $products->firstWhere('kode_produk', $item['kode']) ?? $products->first();
                $itemSubtotal = $item['qty'] * $item['harga'];
                $subtotal += $itemSubtotal;

                $itemsToInsert[] = [
                    'product_id' => $product->id,
                    'nama_produk_snapshot' => $product->nama_produk,
                    'ukuran' => $item['ukuran'],
                    'jumlah' => $item['qty'],
                    'harga_snapshot' => $item['harga'],
                    'subtotal' => $itemSubtotal,
                    'catatan' => 'Item produksi sesuai pesanan.',
                ];
            }

            $transaction = Transaction::create([
                'invoice_no' => $invoiceNo,
                'customer_id' => $customer->id,
                'user_id' => $orderData['user']->id,
                'tanggal_transaksi' => $orderDate->toDateString(),
                'deadline' => Carbon::parse($orderData['deadline'])->toDateString(),
                'alamat_pengiriman' => $customer->alamat,
                'biaya_pengiriman' => 0,
                'diskon' => 0,
                'refund' => 0,
                'subtotal' => $subtotal,
                'total_tagihan' => $subtotal,
                'status_produksi' => $orderData['status_produksi'],
                'status_pembayaran' => $orderData['status_pembayaran'],
                'status_pengambilan' => $orderData['status_pengambilan'],
                'catatan' => $orderData['catatan'],
                'created_at' => $orderDate,
                'updated_at' => $orderDate,
            ]);

            // Insert Transaction Details
            foreach ($itemsToInsert as $detail) {
                $transaction->details()->create($detail);
            }

            // Insert Payments
            foreach ($orderData['payments'] as $payment) {
                $payMethod = $paymentMethods->firstWhere('tipe', $payment['metode']) ?? $paymentMethods->first();
                Payment::create([
                    'transaction_id' => $transaction->id,
                    'user_id' => $orderData['user']->id,
                    'payment_method_id' => $payMethod?->id,
                    'tanggal_bayar' => Carbon::parse($payment['date'])->toDateString(),
                    'jenis_bayar' => $payment['jenis'],
                    'metode_bayar' => $payment['metode'],
                    'jumlah_bayar' => $payment['amount'],
                    'keterangan' => 'Pembayaran '.strtoupper($payment['jenis']).($payMethod ? ' via '.$payMethod->nama_metode : ''),
                    'created_at' => Carbon::parse($payment['date']),
                    'updated_at' => Carbon::parse($payment['date']),
                ]);
            }

            // Insert Timeline Status Histories
            $histTime = $orderDate->copy()->startOfDay()->addHours(8);
            foreach ($orderData['history'] as $status) {
                TransactionStatusHistory::create([
                    'transaction_id' => $transaction->id,
                    'user_id' => $orderData['user']->id,
                    'status' => $status,
                    'waktu' => $histTime->copy(),
                    'catatan' => 'Tahapan pengerjaan beralih ke divisi '.strtoupper($status).'.',
                    'created_at' => $histTime->copy(),
                    'updated_at' => $histTime->copy(),
                ]);
                $histTime->addHours(18); // progressive status update spacing
            }
        }
    }
}
