<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 0.8cm 1cm 1cm 1cm;
            size: a4 landscape;
        }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .bordered-table th, 
        .bordered-table td {
            border: 1px solid #1e293b;
            padding: 3.5px 4.5px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        .bg-head { background-color: #e2e8f0; }
        .bg-total { background-color: #cbd5e1; }
        .kpi-card {
            border: 1px solid #1e293b;
            background-color: #f8fafc;
            padding: 5px 8px;
            text-align: left;
        }
        .text-danger { color: #b91c1c; }
        .text-success { color: #047857; }
        .footer-note {
            margin-top: 15px;
            padding-top: 5px;
            border-top: 1px solid #94a3b8;
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <!-- Official Header Table -->
    <table style="margin-bottom: 8px; border-bottom: 1.5px solid #0f172a; padding-bottom: 6px;">
        <tr>
            <!-- Left: Company Logo & Info -->
            <td style="width: 60%; vertical-align: top;">
                <table style="width: auto; border: none; margin-bottom: 2px;">
                    <tr>
                        <td style="border: none; padding: 0 8px 0 0; vertical-align: middle;">
                            @if(file_exists(public_path('images/logo-icon.png')))
                                <img src="{{ public_path('images/logo-icon.png') }}" style="height: 36px; width: auto;" alt="Logo">
                            @endif
                        </td>
                        <td style="border: none; padding: 0; vertical-align: middle;">
                            <div style="font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #0f172a;">
                                {{ $company->nama_usaha ?? 'CV LANCAR BAROKAH' }}
                            </div>
                            <div style="font-size: 8px; font-weight: bold; color: #0e3f32; letter-spacing: 0.5px;">
                                SABLON & KONVEKSI PROFESIONAL
                            </div>
                        </td>
                    </tr>
                </table>
                <div style="font-size: 8px; color: #334155;">
                    {{ $company->alamat }}<br>
                    Telp / WhatsApp : {{ $company->whatsapp ?? $company->telepon ?? '085642233904' }} &bull; Email: {{ $company->email ?? 'lancarbarokah.order@gmail.com' }}
                </div>
            </td>

            <!-- Right: Document Meta -->
            <td style="width: 40%; vertical-align: top; text-align: right;">
                <div style="font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #0f172a; margin-bottom: 4px;">
                    DOKUMEN LAPORAN RESMI
                </div>
                <div style="font-size: 8px; color: #475569;">
                    Periode: <strong>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d/m/Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($endDate)->translatedFormat('d/m/Y') }}</strong><br>
                    Waktu Cetak: <strong>{{ $printedAt }}</strong><br>
                    Petugas: <strong>{{ $printedBy }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <!-- Title Header -->
    <div style="margin: 6px 0 8px 0;">
        <div style="font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; color: #0f172a;">
            {{ $title }}
        </div>
        <div style="font-size: 7.5px; color: #64748b;">
            Klasifikasi: Arsip Pembukuan & Manajemen Bisnis Internal
        </div>
    </div>

    <!-- Executive KPI Summary Table -->
    <table style="margin-bottom: 10px;">
        <tr>
            <td style="width: 25%; padding-right: 5px;">
                <div class="kpi-card">
                    <div style="font-size: 7.5px; font-weight: bold; color: #475569; text-transform: uppercase;">Total Omzet Pesanan</div>
                    <div style="font-size: 10px; font-weight: bold; color: #0f172a; margin-top: 2px;">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
                    <div style="font-size: 7px; color: #64748b;">{{ $totalOrders }} transaksi pesanan</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 2.5px;">
                <div class="kpi-card">
                    <div style="font-size: 7.5px; font-weight: bold; color: #475569; text-transform: uppercase;">Kas Masuk Terkumpul</div>
                    <div style="font-size: 10px; font-weight: bold; color: #047857; margin-top: 2px;">Rp {{ number_format($totalKas, 0, ',', '.') }}</div>
                    <div style="font-size: 7px; color: #64748b;">DP, cicilan, dan pelunasan</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 2.5px;">
                <div class="kpi-card">
                    <div style="font-size: 7.5px; font-weight: bold; color: #475569; text-transform: uppercase;">Total Piutang Berjalan</div>
                    <div style="font-size: 10px; font-weight: bold; color: #b91c1c; margin-top: 2px;">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</div>
                    <div style="font-size: 7px; color: #64748b;">Tagihan belum lunas</div>
                </div>
            </td>
            <td style="width: 25%; padding-left: 5px;">
                <div class="kpi-card">
                    <div style="font-size: 7.5px; font-weight: bold; color: #475569; text-transform: uppercase;">Rata-rata Order (AOV)</div>
                    <div style="font-size: 10px; font-weight: bold; color: #0f172a; margin-top: 2px;">Rp {{ number_format($avgOrderValue, 0, ',', '.') }}</div>
                    <div style="font-size: 7px; color: #64748b;">Rata-rata per transaksi</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Main Data Table -->
    @if($tab === 'kas')
        <!-- Tabel Kas Masuk -->
        <table class="bordered-table" style="font-size: 8px;">
            <thead>
                <tr class="bg-head font-bold text-center">
                    <th style="width: 22px;">No</th>
                    <th style="width: 65px;">Tanggal</th>
                    <th style="width: 75px;">No. Invoice</th>
                    <th style="text-align: left; padding-left: 5px;">Pelanggan</th>
                    <th style="width: 55px;">Jenis</th>
                    <th style="width: 65px;">Metode</th>
                    <th style="text-align: left; padding-left: 5px;">Keterangan</th>
                    <th style="width: 75px;">Petugas</th>
                    <th style="width: 90px; text-align: right;">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @php $sumKas = 0; @endphp
                @forelse($data as $idx => $p)
                    @php $sumKas += $p->jumlah_bayar; @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $p->tanggal_bayar->format('d/m/Y') }}</td>
                        <td class="text-center font-bold">{{ $p->transaction->invoice_no ?? '-' }}</td>
                        <td class="uppercase font-bold" style="padding-left: 5px;">{{ $p->transaction->customer->nama ?? '-' }}</td>
                        <td class="text-center uppercase" style="font-size: 7.5px;">{{ $p->jenis_bayar }}</td>
                        <td class="text-center uppercase" style="font-size: 7.5px;">{{ $p->metode_bayar }}</td>
                        <td style="padding-left: 5px; color: #475569;">{{ $p->keterangan ?? '-' }}</td>
                        <td class="text-center">{{ $p->user->name ?? '-' }}</td>
                        <td class="text-right font-bold">{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 15px; color: #94a3b8; font-style: italic;">
                            Tidak ada catatan transaksi penerimaan kas pada rentang tanggal ini.
                        </td>
                    </tr>
                @endforelse
                <tr class="bg-total font-bold">
                    <td colspan="8" class="text-right uppercase font-bold" style="letter-spacing: 0.5px;">TOTAL KAS MASUK :</td>
                    <td class="text-right font-bold" style="font-size: 9px;">Rp {{ number_format($sumKas, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <!-- Tabel Transaksi / Omzet / Piutang / Overdue -->
        <table class="bordered-table" style="font-size: 8px;">
            <thead>
                <tr class="bg-head font-bold text-center">
                    <th style="width: 22px;">No</th>
                    <th style="width: 80px;">No. Invoice</th>
                    <th style="width: 58px;">Tgl Order</th>
                    <th style="width: 58px;">Deadline</th>
                    <th style="text-align: left; padding-left: 5px;">Pelanggan</th>
                    <th style="width: 60px;">Produksi</th>
                    <th style="width: 60px;">Bayar</th>
                    <th style="width: 75px; text-align: right;">Subtotal</th>
                    <th style="width: 80px; text-align: right;">Total Tagihan</th>
                    <th style="width: 75px; text-align: right;">Telah Bayar</th>
                    <th style="width: 80px; text-align: right;">Sisa Piutang</th>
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
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold">{{ $t->invoice_no }}</td>
                        <td class="text-center">{{ $t->tanggal_transaksi->format('d/m/Y') }}</td>
                        <td class="text-center {{ $t->is_overdue ? 'text-danger font-bold' : '' }}">{{ $t->deadline->format('d/m/Y') }}</td>
                        <td class="uppercase font-bold" style="padding-left: 5px;">
                            {{ $t->customer->nama ?? '-' }}
                            @if($t->customer?->no_hp)
                                <span style="font-size: 7px; color: #64748b; font-weight: normal;">({{ $t->customer->no_hp }})</span>
                            @endif
                        </td>
                        <td class="text-center uppercase" style="font-size: 7px;">{{ $t->status_produksi }}</td>
                        <td class="text-center uppercase" style="font-size: 7px;">{{ str_replace('_', ' ', $t->status_pembayaran) }}</td>
                        <td class="text-right">{{ number_format($t->subtotal, 0, ',', '.') }}</td>
                        <td class="text-right font-bold">{{ number_format($t->total_tagihan, 0, ',', '.') }}</td>
                        <td class="text-right text-success font-bold">{{ number_format($t->total_bayar, 0, ',', '.') }}</td>
                        <td class="text-right font-bold {{ $t->sisa_tagihan > 0 ? 'text-danger' : '' }}">{{ number_format($t->sisa_tagihan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 15px; color: #94a3b8; font-style: italic;">
                            Tidak ada data transaksi pada rentang filter ini.
                        </td>
                    </tr>
                @endforelse
                <tr class="bg-total font-bold">
                    <td colspan="7" class="text-right uppercase font-bold" style="letter-spacing: 0.5px;">TOTAL KESELURUHAN :</td>
                    <td class="text-right font-bold">Rp {{ number_format($sumSubtotal, 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($sumTagihan, 0, ',', '.') }}</td>
                    <td class="text-right font-bold text-success">Rp {{ number_format($sumBayar, 0, ',', '.') }}</td>
                    <td class="text-right font-bold text-danger">Rp {{ number_format($sumSisa, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <!-- Signatures Table -->
    <table style="margin-top: 25px; text-align: center; font-size: 8.5px;">
        <tr>
            <td style="width: 50%;">
                <div class="font-bold">Dibuat & Diverifikasi Oleh:</div>
                <div style="font-size: 7.5px; color: #64748b;">Bagian Keuangan & Administrasi</div>
                <div style="height: 40px;"></div>
                <div class="font-bold uppercase" style="text-decoration: underline;">
                    {{ $printedBy }}
                </div>
                <div style="font-size: 7.5px; color: #64748b;">Staf Operasional / Kasir</div>
            </td>
            <td style="width: 50%;">
                <div class="font-bold">Mengetahui & Menyetujui:</div>
                <div style="font-size: 7.5px; color: #64748b;">Pimpinan CV Lancar Barokah</div>
                <div style="height: 40px;"></div>
                <div class="font-bold uppercase" style="text-decoration: underline;">
                    IRFAN WAHYU INDRAWAN
                </div>
                <div style="font-size: 7.5px; color: #64748b;">Owner / Managing Director</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dibuat otomatis oleh Sistem Manajemen Operasional CV Lancar Barokah pada {{ $printedAt }}. Dokumen ini sah dan dapat dipertanggungjawabkan untuk pembukuan dan analisis bisnis.
    </div>

</body>
</html>
