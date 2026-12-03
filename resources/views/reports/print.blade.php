<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - {{ $startDate }} sd {{ $endDate }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                color: #0f172a !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            @page {
                margin: 1.2cm 1cm;
                size: A4 landscape;
            }
            .page-break {
                page-break-after: always;
            }
        }
    </style>
</head>
<body class="bg-slate-100 font-sans p-4 sm:p-6 text-slate-900 antialiased" onload="window.print()">

    <!-- Top Action Toolbar (No-Print) -->
    <div class="max-w-6xl mx-auto mb-4 no-print flex flex-wrap items-center justify-between gap-3 bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 text-[#0e3f32]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </span>
            <div>
                <p class="text-xs font-bold text-slate-800">Pratinjau Dokumen Cetak Siap</p>
                <p class="text-[11px] text-slate-500">Format A4 Landscape Resmi untuk Owner / Arsip Pembukuan</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-[#0e3f32] hover:bg-[#124d3e] text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Sekarang (Print)</span>
            </button>
            <a href="{{ route('reports.download', ['tab' => $tab, 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 shadow-xs transition-colors">
                <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Unduh PDF Langsung</span>
            </a>
            <button onclick="window.close()" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-xl transition-colors">
                <span>Tutup</span>
            </button>
        </div>
    </div>

    <!-- Printable Paper Sheet (A4 Landscape styling) -->
    <div class="max-w-6xl mx-auto bg-white p-8 sm:p-10 rounded-2xl border border-slate-900 shadow-none text-[11px] text-slate-900 leading-normal">
        
        <!-- Official Letterhead (Kop Surat) -->
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Lancar Barokah" class="w-12 h-12 object-contain">
                <div>
                    <h1 class="text-lg font-black tracking-tight text-slate-900 leading-none">
                        {{ strtoupper($company->nama_usaha ?? 'LANCAR BAROKAH') }}
                    </h1>
                    <p class="text-[10px] font-bold tracking-widest text-[#0e3f32] uppercase mt-0.5">SABLON & KONVEKSI PROFESIONAL</p>
                    <p class="text-[11px] text-slate-600 mt-1 max-w-lg">{{ $company->alamat }}</p>
                    <p class="text-[11px] text-slate-600">WhatsApp / Telp: {{ $company->whatsapp ?? $company->telepon ?? '085642233904' }} &bull; Email: {{ $company->email ?? 'lancarbarokah.order@gmail.com' }}</p>
                </div>
            </div>

            <!-- Document Meta Block -->
            <div class="text-right shrink-0">
                <span class="inline-block px-3 py-1 bg-slate-100 border border-slate-900 text-slate-900 font-black text-xs uppercase tracking-wider rounded-sm">
                    DOKUMEN LAPORAN RESMI
                </span>
                <table class="mt-2 text-[11px] border-collapse ml-auto">
                    <tr>
                        <td class="text-slate-500 pr-2 py-0.5">Dicetak Oleh:</td>
                        <td class="font-bold text-slate-800">{{ $printedBy }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 pr-2 py-0.5">Waktu Cetak:</td>
                        <td class="font-bold text-slate-800">{{ $printedAt }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Report Title & Parameter Subheader -->
        <div class="mt-4 mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
            <div>
                <h2 class="text-base font-black uppercase tracking-wide text-slate-900">{{ $title }}</h2>
                <p class="text-[11px] text-slate-600 mt-0.5">
                    Periode Data: <span class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }}</span> s/d <span class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</span>
                </p>
            </div>
            <div class="text-right">
                <span class="text-[10px] text-slate-500">Klasifikasi Dokumen: Internal Management</span>
            </div>
        </div>

        <!-- Executive Summary Cards -->
        <div class="grid grid-cols-4 gap-3 mb-5">
            <div class="border border-slate-900 p-2.5 bg-slate-50 rounded-sm">
                <div class="text-[9px] font-bold text-slate-600 uppercase tracking-wider">Total Omzet Pesanan</div>
                <div class="text-sm font-black font-mono text-slate-950 mt-0.5">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">{{ $totalOrders }} transaksi pesanan</div>
            </div>
            <div class="border border-slate-900 p-2.5 bg-slate-50 rounded-sm">
                <div class="text-[9px] font-bold text-slate-600 uppercase tracking-wider">Kas Masuk Terkumpul</div>
                <div class="text-sm font-black font-mono text-[#0e3f32] mt-0.5">Rp {{ number_format($totalKas, 0, ',', '.') }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Uang muka, termin & lunas</div>
            </div>
            <div class="border border-slate-900 p-2.5 bg-slate-50 rounded-sm">
                <div class="text-[9px] font-bold text-slate-600 uppercase tracking-wider">Total Piutang Berjalan</div>
                <div class="text-sm font-black font-mono text-rose-700 mt-0.5">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Tagihan belum tertagih</div>
            </div>
            <div class="border border-slate-900 p-2.5 bg-slate-50 rounded-sm">
                <div class="text-[9px] font-bold text-slate-600 uppercase tracking-wider">Rata-rata Order (AOV)</div>
                <div class="text-sm font-black font-mono text-slate-950 mt-0.5">Rp {{ number_format($avgOrderValue, 0, ',', '.') }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Nilai rata-rata per transaksi</div>
            </div>
        </div>

        <!-- Main Data Table -->
        <div class="overflow-x-auto">
            @if($tab === 'kas')
                <!-- Table Penerimaan Kas -->
                <table class="w-full border-collapse border border-slate-900 text-[10px]">
                    <thead>
                        <tr class="bg-slate-200 border-b border-slate-900 font-bold text-slate-900 text-center">
                            <th class="border border-slate-900 py-1.5 px-2 w-8">No</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Tanggal</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-28">No. Invoice</th>
                            <th class="border border-slate-900 py-1.5 px-3 text-left">Pelanggan</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Jenis</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Metode</th>
                            <th class="border border-slate-900 py-1.5 px-3 text-left">Keterangan / Catatan</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Petugas</th>
                            <th class="border border-slate-900 py-1.5 px-3 w-32 text-right">Jumlah (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $sumKas = 0; @endphp
                        @forelse($data as $idx => $p)
                            @php $sumKas += $p->jumlah_bayar; @endphp
                            <tr class="border-b border-slate-300">
                                <td class="border border-slate-900 py-1 px-2 text-center">{{ $idx + 1 }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center font-mono">{{ $p->tanggal_bayar->format('d/m/Y') }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center font-mono font-bold">{{ $p->transaction->invoice_no ?? '-' }}</td>
                                <td class="border border-slate-900 py-1 px-3 uppercase font-medium">{{ $p->transaction->customer->nama ?? '-' }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center uppercase font-bold text-[9px]">{{ $p->jenis_bayar }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center uppercase font-medium text-[9px]">{{ $p->metode_bayar }}</td>
                                <td class="border border-slate-900 py-1 px-3 text-slate-600">{{ $p->keterangan ?? '-' }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center text-slate-600">{{ $p->user->name ?? '-' }}</td>
                                <td class="border border-slate-900 py-1 px-3 text-right font-mono font-bold">{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="border border-slate-900 py-4 text-center text-slate-500 italic">Tidak ada catatan transaksi penerimaan kas pada rentang tanggal ini.</td>
                            </tr>
                        @endforelse
                        <!-- Grand Total Row -->
                        <tr class="bg-slate-200 border-t-2 border-slate-900 font-bold">
                            <td colspan="8" class="border border-slate-900 py-1.5 px-3 text-right uppercase tracking-wider font-black">TOTAL KAS MASUK :</td>
                            <td class="border border-slate-900 py-1.5 px-3 text-right font-mono font-black text-xs text-slate-950">
                                Rp {{ number_format($sumKas, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            @else
                <!-- Table Transaksi / Omzet / Piutang / Overdue -->
                <table class="w-full border-collapse border border-slate-900 text-[10px]">
                    <thead>
                        <tr class="bg-slate-200 border-b border-slate-900 font-bold text-slate-900 text-center">
                            <th class="border border-slate-900 py-1.5 px-2 w-8">No</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-28">No. Invoice</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Tgl Order</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Deadline</th>
                            <th class="border border-slate-900 py-1.5 px-3 text-left">Pelanggan</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Status Prod</th>
                            <th class="border border-slate-900 py-1.5 px-2 w-24">Status Bayar</th>
                            <th class="border border-slate-900 py-1.5 px-3 w-28 text-right">Subtotal</th>
                            <th class="border border-slate-900 py-1.5 px-3 w-28 text-right">Total Tagihan</th>
                            <th class="border border-slate-900 py-1.5 px-3 w-28 text-right">Sudah Bayar</th>
                            <th class="border border-slate-900 py-1.5 px-3 w-28 text-right">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sumSubtotal = 0;
                            $sumTagihan = 0;
                            $sumBayar = 0;
                            $sumSisa = 0;
                        @endphp
                        @forelse($data as $idx => $t)
                            @php
                                $sumSubtotal += $t->subtotal;
                                $sumTagihan += $t->total_tagihan;
                                $sumBayar += $t->total_bayar;
                                $sumSisa += $t->sisa_tagihan;
                            @endphp
                            <tr class="border-b border-slate-300">
                                <td class="border border-slate-900 py-1 px-2 text-center">{{ $idx + 1 }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center font-mono font-bold">{{ $t->invoice_no }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center font-mono">{{ $t->tanggal_transaksi->format('d/m/Y') }}</td>
                                <td class="border border-slate-900 py-1 px-2 text-center font-mono {{ $t->is_overdue ? 'font-bold text-rose-700' : '' }}">
                                    {{ $t->deadline->format('d/m/Y') }}
                                </td>
                                <td class="border border-slate-900 py-1 px-3 uppercase font-medium">
                                    {{ $t->customer->nama ?? '-' }}
                                    @if($t->customer?->no_hp)
                                        <span class="block text-[9px] text-slate-500 font-normal">({{ $t->customer->no_hp }})</span>
                                    @endif
                                </td>
                                <td class="border border-slate-900 py-1 px-2 text-center uppercase font-bold text-[9px]">
                                    {{ $t->status_produksi }}
                                </td>
                                <td class="border border-slate-900 py-1 px-2 text-center uppercase font-bold text-[9px]">
                                    {{ str_replace('_', ' ', $t->status_pembayaran) }}
                                </td>
                                <td class="border border-slate-900 py-1 px-3 text-right font-mono">{{ number_format($t->subtotal, 0, ',', '.') }}</td>
                                <td class="border border-slate-900 py-1 px-3 text-right font-mono font-bold">{{ number_format($t->total_tagihan, 0, ',', '.') }}</td>
                                <td class="border border-slate-900 py-1 px-3 text-right font-mono">{{ number_format($t->total_bayar, 0, ',', '.') }}</td>
                                <td class="border border-slate-900 py-1 px-3 text-right font-mono font-bold {{ $t->sisa_tagihan > 0 ? 'text-rose-700' : 'text-slate-600' }}">
                                    {{ number_format($t->sisa_tagihan, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="border border-slate-900 py-4 text-center text-slate-500 italic">Tidak ada data transaksi yang sesuai dengan parameter filter.</td>
                            </tr>
                        @endforelse
                        <!-- Grand Total Row -->
                        <tr class="bg-slate-200 border-t-2 border-slate-900 font-bold">
                            <td colspan="7" class="border border-slate-900 py-1.5 px-3 text-right uppercase tracking-wider font-black">TOTAL KESELURUHAN :</td>
                            <td class="border border-slate-900 py-1.5 px-3 text-right font-mono font-black text-slate-950">
                                Rp {{ number_format($sumSubtotal, 0, ',', '.') }}
                            </td>
                            <td class="border border-slate-900 py-1.5 px-3 text-right font-mono font-black text-slate-950">
                                Rp {{ number_format($sumTagihan, 0, ',', '.') }}
                            </td>
                            <td class="border border-slate-900 py-1.5 px-3 text-right font-mono font-black text-emerald-800">
                                Rp {{ number_format($sumBayar, 0, ',', '.') }}
                            </td>
                            <td class="border border-slate-900 py-1.5 px-3 text-right font-mono font-black text-rose-800">
                                Rp {{ number_format($sumSisa, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            @endif
        </div>

        <!-- Official Signatures Block -->
        <div class="grid grid-cols-2 pt-10 text-center text-[11px] font-bold">
            <div>
                <p class="text-slate-600">Dibuat & Diverifikasi Oleh:</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Bagian Administrasi & Keuangan</p>
                <div class="h-16"></div>
                <p class="uppercase font-bold tracking-wider underline">
                    {{ $printedBy }}
                </p>
                <p class="text-[9px] text-slate-500 uppercase mt-0.5 font-normal">Staf Keuangan / Operasional</p>
            </div>
            <div>
                <p class="text-slate-600">Mengetahui & Menyetujui:</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Pimpinan / Pemilik Usaha</p>
                <div class="h-16"></div>
                <p class="uppercase font-bold tracking-wider underline">
                    IRFAN WAHYU INDRAWAN
                </p>
                <p class="text-[9px] text-slate-500 uppercase mt-0.5 font-normal">Owner CV Lancar Barokah</p>
            </div>
        </div>

        <!-- Document Footer Note -->
        <div class="mt-8 pt-3 border-t border-slate-300 flex justify-between items-center text-[9px] text-slate-500">
            <div>
                Dokumen ini merupakan arsip rekapitulasi sah hasil sistem manajemen produksi CV Lancar Barokah.
            </div>
            <div>
                Dicetak pada: {{ $printedAt }}
            </div>
        </div>

    </div>

</body>
</html>
