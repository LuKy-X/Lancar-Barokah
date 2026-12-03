<?php

namespace App\Services;

use App\Models\CompanyProfile;
use App\Models\Payment;
use App\Models\Transaction;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExcelService
{
    /**
     * Build and stream an official, beautifully styled Excel spreadsheet for reports.
     */
    public function export(string $activeTab, string $startDate, string $endDate): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setShowGridlines(true);

        $company = CompanyProfile::current();
        $companyName = strtoupper($company->nama_usaha ?? 'CV LANCAR BAROKAH');
        $printedBy = auth()->user()?->name ?? 'Admin Operasional';
        $printedAt = Carbon::now()->translatedFormat('d F Y, H:i').' WIB';

        // Calculate Executive KPI Summaries
        $txQuery = Transaction::query()
            ->whereDate('tanggal_transaksi', '>=', $startDate)
            ->whereDate('tanggal_transaksi', '<=', $endDate);

        $payQuery = Payment::query()
            ->whereDate('tanggal_bayar', '>=', $startDate)
            ->whereDate('tanggal_bayar', '<=', $endDate);

        $totalOmzet = (float) $txQuery->sum('total_tagihan');
        $totalOrders = $txQuery->count();
        $totalKas = (float) $payQuery->sum('jumlah_bayar');
        $totalPiutang = (float) Transaction::with('payments')
            ->where('status_pembayaran', '!=', 'lunas')
            ->get()
            ->sum(fn (Transaction $t) => $t->sisa_tagihan);

        // Define tab title & columns
        $tabTitles = [
            'transaksi' => 'LAPORAN REKAPITULASI TRANSAKSI',
            'omzet' => 'LAPORAN REKAPITULASI OMZET PENJUALAN',
            'kas' => 'LAPORAN PENERIMAAN KAS MASUK',
            'piutang' => 'LAPORAN PIUTANG & TAGIHAN TERTUNGGAK',
            'overdue' => 'LAPORAN KETERLAMBATAN PRODUKSI (OVERDUE)',
        ];
        $reportTitle = $tabTitles[$activeTab] ?? 'LAPORAN BISNIS';
        $sheet->setTitle(substr($activeTab, 0, 30));

        // 1. Corporate Header
        $sheet->setCellValue('A1', $companyName.' - SABLON & KONVEKSI');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new Color('0E3F32'));

        $sheet->setCellValue('A2', $company->alamat ?? 'Jl. Imogiri Timur KM 10, Bantul, Yogyakarta');
        $sheet->getStyle('A2')->getFont()->setSize(9)->setColor(new Color('475569'));

        $sheet->setCellValue('A3', 'WhatsApp/Telp: '.($company->whatsapp ?? $company->telepon ?? '-').' | Email: '.($company->email ?? '-'));
        $sheet->getStyle('A3')->getFont()->setSize(9)->setColor(new Color('475569'));

        // 2. Report Title & Meta
        $sheet->setCellValue('A5', $reportTitle);
        $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(12)->setColor(new Color('0F172A'));

        $dateFormatted = Carbon::parse($startDate)->translatedFormat('d/m/Y').' s/d '.Carbon::parse($endDate)->translatedFormat('d/m/Y');
        $sheet->setCellValue('A6', "Periode: {$dateFormatted}   |   Waktu Unduh: {$printedAt}   |   Petugas: {$printedBy}");
        $sheet->getStyle('A6')->getFont()->setSize(9)->setItalic(true)->setColor(new Color('64748B'));

        // 3. Executive KPI Cards Table (Rows 8-10)
        $sheet->setCellValue('A8', 'RINGKASAN EKSEKUTIF PERIODE INI');
        $sheet->getStyle('A8')->getFont()->setBold(true)->setSize(9)->setColor(new Color('0E3F32'));

        $sheet->setCellValue('A9', 'Total Omzet Pesanan');
        $sheet->setCellValue('B9', 'Kas Masuk Terkumpul');
        $sheet->setCellValue('C9', 'Total Piutang Berjalan');
        $sheet->setCellValue('D9', 'Total Transaksi Pesanan');

        $sheet->setCellValue('A10', $totalOmzet);
        $sheet->setCellValue('B10', $totalKas);
        $sheet->setCellValue('C10', $totalPiutang);
        $sheet->setCellValue('D10', $totalOrders.' Pesanan');

        $kpiHeaderStyle = [
            'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '475569']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $sheet->getStyle('A9:D9')->applyFromArray($kpiHeaderStyle);

        $kpiValueStyle = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $sheet->getStyle('A10:D10')->applyFromArray($kpiValueStyle);
        $sheet->getStyle('A10:C10')->getNumberFormat()->setFormatCode('"Rp" #,##0');

        // 4. Main Data Table Header (Row 12)
        $headerRow = 12;
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        if ($activeTab === 'kas') {
            $headers = ['No', 'Tanggal Bayar', 'No. Invoice', 'Pelanggan', 'Jenis Pembayaran', 'Metode Bayar', 'Keterangan', 'Petugas', 'Jumlah Bayar (Rp)'];
            $data = Payment::with(['transaction.customer', 'user'])
                ->whereDate('tanggal_bayar', '>=', $startDate)
                ->whereDate('tanggal_bayar', '<=', $endDate)
                ->orderBy('tanggal_bayar', 'asc')
                ->get();
        } elseif ($activeTab === 'piutang') {
            $headers = ['No', 'No. Invoice', 'Tanggal Transaksi', 'Target Deadline', 'Pelanggan', 'No. WhatsApp', 'Total Tagihan (Rp)', 'Telah Dibayar (Rp)', 'Sisa Piutang (Rp)'];
            $data = Transaction::with(['customer', 'payments'])
                ->where('status_pembayaran', '!=', 'lunas')
                ->whereDate('tanggal_transaksi', '>=', $startDate)
                ->whereDate('tanggal_transaksi', '<=', $endDate)
                ->orderBy('tanggal_transaksi', 'asc')
                ->get();
        } elseif ($activeTab === 'overdue') {
            $headers = ['No', 'No. Invoice', 'Tanggal Transaksi', 'Target Deadline', 'Pelanggan', 'No. WhatsApp', 'Status Produksi', 'Status Bayar', 'Total Tagihan (Rp)', 'Sisa Piutang (Rp)'];
            $data = Transaction::with(['customer', 'payments'])
                ->where('status_produksi', '!=', 'selesai')
                ->whereDate('deadline', '<', Carbon::today())
                ->orderBy('deadline', 'asc')
                ->get();
        } else { // transaksi & omzet
            $headers = ['No', 'No. Invoice', 'Tanggal Transaksi', 'Target Deadline', 'Pelanggan', 'No. WhatsApp', 'Status Produksi', 'Status Bayar', 'Subtotal (Rp)', 'Ongkir (Rp)', 'Diskon (Rp)', 'Total Tagihan (Rp)', 'Total Bayar (Rp)', 'Sisa Tagihan (Rp)'];
            $data = Transaction::with(['customer', 'payments'])
                ->whereDate('tanggal_transaksi', '>=', $startDate)
                ->whereDate('tanggal_transaksi', '<=', $endDate)
                ->orderBy('tanggal_transaksi', 'asc')
                ->get();
        }

        $colCount = count($headers);
        $lastColLetter = Coordinate::stringFromColumnIndex($colCount);

        // Populate Headers
        foreach ($headers as $idx => $title) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $title);
        }

        // Header Styling: Pine Green (#0E3F32) with Bold White Text
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9.5],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0E3F32']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0A2C23']]],
        ];
        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray($headerStyle);

        // 5. Populate Data Rows
        $currentRow = $headerRow + 1;

        if ($activeTab === 'kas') {
            foreach ($data as $idx => $p) {
                $sheet->getRowDimension($currentRow)->setRowHeight(20);
                $isZebra = ($idx % 2 === 1);

                $sheet->setCellValue("A{$currentRow}", $idx + 1);
                $sheet->setCellValue("B{$currentRow}", $p->tanggal_bayar->format('Y-m-d'));
                $sheet->setCellValueExplicit("C{$currentRow}", $p->transaction->invoice_no ?? '-', DataType::TYPE_STRING);
                $sheet->setCellValue("D{$currentRow}", strtoupper($p->transaction->customer->nama ?? '-'));
                $sheet->setCellValue("E{$currentRow}", strtoupper($p->jenis_bayar));
                $sheet->setCellValue("F{$currentRow}", strtoupper($p->metode_bayar));
                $sheet->setCellValue("G{$currentRow}", $p->keterangan ?? '-');
                $sheet->setCellValue("H{$currentRow}", $p->user->name ?? '-');
                $sheet->setCellValue("I{$currentRow}", (float) $p->jumlah_bayar);

                // Alignments
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$currentRow}:F{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("I{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');

                if ($isZebra) {
                    $sheet->getStyle("A{$currentRow}:I{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                }

                $currentRow++;
            }

            // Grand Total Row
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $sheet->setCellValue("A{$currentRow}", 'TOTAL KAS MASUK');
            $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
            $sheet->setCellValue("I{$currentRow}", '=SUM(I'.($headerRow + 1).':I'.($currentRow - 1).')');
            $sheet->getStyle("I{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');

            $totalStyle = [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0F172A']],
                ],
            ];
            $sheet->getStyle("A{$currentRow}:I{$currentRow}")->applyFromArray($totalStyle);
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        } elseif ($activeTab === 'piutang') {
            foreach ($data as $idx => $t) {
                $sheet->getRowDimension($currentRow)->setRowHeight(20);
                $isZebra = ($idx % 2 === 1);

                $sheet->setCellValue("A{$currentRow}", $idx + 1);
                $sheet->setCellValueExplicit("B{$currentRow}", $t->invoice_no, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$currentRow}", $t->tanggal_transaksi->format('Y-m-d'));
                $sheet->setCellValue("D{$currentRow}", $t->deadline ? $t->deadline->format('Y-m-d') : '-');
                $sheet->setCellValue("E{$currentRow}", strtoupper($t->customer->nama ?? '-'));
                $sheet->setCellValueExplicit("F{$currentRow}", $t->customer->no_hp ?? '-', DataType::TYPE_STRING);
                $sheet->setCellValue("G{$currentRow}", (float) $t->total_tagihan);
                $sheet->setCellValue("H{$currentRow}", (float) $t->total_bayar);
                $sheet->setCellValue("I{$currentRow}", (float) $t->sisa_tagihan);

                // Alignments & Number formats
                $sheet->getStyle("A{$currentRow}:D{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$currentRow}:I{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("G{$currentRow}:I{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');

                if ($isZebra) {
                    $sheet->getStyle("A{$currentRow}:I{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                }

                $currentRow++;
            }

            // Grand Total Row
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $sheet->setCellValue("A{$currentRow}", 'TOTAL KESELURUHAN');
            $sheet->mergeCells("A{$currentRow}:F{$currentRow}");
            $sheet->setCellValue("G{$currentRow}", '=SUM(G'.($headerRow + 1).':G'.($currentRow - 1).')');
            $sheet->setCellValue("H{$currentRow}", '=SUM(H'.($headerRow + 1).':H'.($currentRow - 1).')');
            $sheet->setCellValue("I{$currentRow}", '=SUM(I'.($headerRow + 1).':I'.($currentRow - 1).')');

            $sheet->getStyle("G{$currentRow}:I{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("G{$currentRow}:I{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $totalStyle = [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0F172A']],
                ],
            ];
            $sheet->getStyle("A{$currentRow}:I{$currentRow}")->applyFromArray($totalStyle);
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        } elseif ($activeTab === 'overdue') {
            foreach ($data as $idx => $t) {
                $sheet->getRowDimension($currentRow)->setRowHeight(20);
                $isZebra = ($idx % 2 === 1);

                $sheet->setCellValue("A{$currentRow}", $idx + 1);
                $sheet->setCellValueExplicit("B{$currentRow}", $t->invoice_no, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$currentRow}", $t->tanggal_transaksi->format('Y-m-d'));
                $sheet->setCellValue("D{$currentRow}", $t->deadline ? $t->deadline->format('Y-m-d') : '-');
                $sheet->setCellValue("E{$currentRow}", strtoupper($t->customer->nama ?? '-'));
                $sheet->setCellValueExplicit("F{$currentRow}", $t->customer->no_hp ?? '-', DataType::TYPE_STRING);
                $sheet->setCellValue("G{$currentRow}", strtoupper($t->status_produksi));
                $sheet->setCellValue("H{$currentRow}", strtoupper(str_replace('_', ' ', $t->status_pembayaran)));
                $sheet->setCellValue("I{$currentRow}", (float) $t->total_tagihan);
                $sheet->setCellValue("J{$currentRow}", (float) $t->sisa_tagihan);

                // Alignments & Number formats
                $sheet->getStyle("A{$currentRow}:D{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$currentRow}:H{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$currentRow}:J{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("I{$currentRow}:J{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');

                if ($isZebra) {
                    $sheet->getStyle("A{$currentRow}:J{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                }

                $currentRow++;
            }

            // Grand Total Row
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $sheet->setCellValue("A{$currentRow}", 'TOTAL KESELURUHAN');
            $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
            $sheet->setCellValue("I{$currentRow}", '=SUM(I'.($headerRow + 1).':I'.($currentRow - 1).')');
            $sheet->setCellValue("J{$currentRow}", '=SUM(J'.($headerRow + 1).':J'.($currentRow - 1).')');

            $sheet->getStyle("I{$currentRow}:J{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("I{$currentRow}:J{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $totalStyle = [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0F172A']],
                ],
            ];
            $sheet->getStyle("A{$currentRow}:J{$currentRow}")->applyFromArray($totalStyle);
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        } else { // transaksi & omzet
            foreach ($data as $idx => $t) {
                $sheet->getRowDimension($currentRow)->setRowHeight(20);
                $isZebra = ($idx % 2 === 1);

                $sheet->setCellValue("A{$currentRow}", $idx + 1);
                $sheet->setCellValueExplicit("B{$currentRow}", $t->invoice_no, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$currentRow}", $t->tanggal_transaksi->format('Y-m-d'));
                $sheet->setCellValue("D{$currentRow}", $t->deadline ? $t->deadline->format('Y-m-d') : '-');
                $sheet->setCellValue("E{$currentRow}", strtoupper($t->customer->nama ?? '-'));
                $sheet->setCellValueExplicit("F{$currentRow}", $t->customer->no_hp ?? '-', DataType::TYPE_STRING);
                $sheet->setCellValue("G{$currentRow}", strtoupper($t->status_produksi));
                $sheet->setCellValue("H{$currentRow}", strtoupper(str_replace('_', ' ', $t->status_pembayaran)));
                $sheet->setCellValue("I{$currentRow}", (float) $t->subtotal);
                $sheet->setCellValue("J{$currentRow}", (float) $t->biaya_pengiriman);
                $sheet->setCellValue("K{$currentRow}", (float) ($t->diskon + $t->refund));
                $sheet->setCellValue("L{$currentRow}", (float) $t->total_tagihan);
                $sheet->setCellValue("M{$currentRow}", (float) $t->total_bayar);
                $sheet->setCellValue("N{$currentRow}", (float) $t->sisa_tagihan);

                // Alignments & Number formats
                $sheet->getStyle("A{$currentRow}:D{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$currentRow}:H{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$currentRow}:N{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("I{$currentRow}:N{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');

                if ($isZebra) {
                    $sheet->getStyle("A{$currentRow}:N{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                }

                $currentRow++;
            }

            // Grand Total Row
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $sheet->setCellValue("A{$currentRow}", 'TOTAL KESELURUHAN');
            $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
            $sheet->setCellValue("I{$currentRow}", '=SUM(I'.($headerRow + 1).':I'.($currentRow - 1).')');
            $sheet->setCellValue("J{$currentRow}", '=SUM(J'.($headerRow + 1).':J'.($currentRow - 1).')');
            $sheet->setCellValue("K{$currentRow}", '=SUM(K'.($headerRow + 1).':K'.($currentRow - 1).')');
            $sheet->setCellValue("L{$currentRow}", '=SUM(L'.($headerRow + 1).':L'.($currentRow - 1).')');
            $sheet->setCellValue("M{$currentRow}", '=SUM(M'.($headerRow + 1).':M'.($currentRow - 1).')');
            $sheet->setCellValue("N{$currentRow}", '=SUM(N'.($headerRow + 1).':N'.($currentRow - 1).')');

            $sheet->getStyle("I{$currentRow}:N{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("I{$currentRow}:N{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $totalStyle = [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0F172A']],
                ],
            ];
            $sheet->getStyle("A{$currentRow}:N{$currentRow}")->applyFromArray($totalStyle);
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        // Apply Borders to all data cells
        $dataBorderRange = "A{$headerRow}:{$lastColLetter}{$currentRow}";
        $sheet->getStyle($dataBorderRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Freeze Panes (Header Row remains fixed when scrolling down)
        $freezeRow = $headerRow + 1;
        $sheet->freezePane("A{$freezeRow}");

        // Auto-size all columns for perfect readability without manual cell adjustment
        for ($col = 1; $col <= $colCount; $col++) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $filename = "Laporan-{$activeTab}-{$startDate}-sd-{$endDate}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
