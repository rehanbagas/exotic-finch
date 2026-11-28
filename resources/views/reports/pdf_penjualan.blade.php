@php
    $sigPath = public_path('images/tanda_tangan_indra.jpg');
    $sigType = pathinfo($sigPath, PATHINFO_EXTENSION);
    $sigRaw = file_get_contents($sigPath);
    $base64 = 'data:image/' . $sigType . ';base64,' . base64_encode($sigRaw);

    // Cashier/User Signature
    $userSigBase64 = null;
    if (auth()->user()->signature && file_exists(storage_path('app/public/' . auth()->user()->signature))) {
        $userSigPath = storage_path('app/public/' . auth()->user()->signature);
        $userSigType = pathinfo($userSigPath, PATHINFO_EXTENSION);
        $userSigRaw = file_get_contents($userSigPath);
        $userSigBase64 = 'data:image/' . $userSigType . ';base64,' . base64_encode($userSigRaw);
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .shop-name {
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e293b;
        }
        .shop-address {
            font-size: 10px;
            color: #64748b;
            margin-top: 3px;
        }
        .report-title {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 15px;
            margin-bottom: 5px;
            color: #4f46e5;
            text-decoration: underline;
        }
        .report-date {
            font-size: 10px;
            color: #475569;
            margin-bottom: 15px;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .table-data th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            border: 1px solid #cbd5e1;
            padding: 7px 5px;
            text-align: left;
            text-transform: uppercase;
            font-size: 9px;
        }
        .table-data td {
            border: 1px solid #e2e8f0;
            padding: 6px 5px;
            font-size: 10px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .summary-box {
            margin-top: 25px;
            width: 300px;
            float: right;
            border-collapse: collapse;
        }
        .summary-box td {
            padding: 4px 8px;
            font-size: 10px;
        }
        .summary-title {
            color: #475569;
        }
        .summary-value {
            font-weight: bold;
            text-align: right;
        }
        .summary-total {
            border-top: 2px solid #1e293b;
            font-size: 12px;
            color: #4f46e5;
            font-weight: bold;
        }
        .footer-date {
            margin-top: 40px;
            font-size: 9px;
            color: #94a3b8;
            clear: both;
        }
        .signature-container {
            margin-top: 30px;
            width: 100%;
            clear: both;
        }
        .signature-box {
            width: 200px;
            text-align: left;
        }
        .signature-title {
            margin-bottom: 5px;
            font-size: 11px;
        }
        .signature-image {
            height: 60px;
            margin: 5px 0;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 5px;
            font-size: 11px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
        .print-btn {
            background-color: #4f46e5;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }
        .print-btn:hover {
            background-color: #4338ca;
        }
    </style>
</head>
<body>
    <div class="no-print" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 12px 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; font-family: Arial, sans-serif;">
        <span style="font-size: 12px; font-weight: bold; color: #1e293b;">Pratinjau Cetak Laporan</span>
        <div>
            <button onclick="window.print()" class="print-btn" style="margin-right: 8px;">
                Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" class="print-btn" style="background-color: #64748b;">
                Tutup
            </button>
        </div>
    </div>

    <!-- Shop Branding Header -->
    <div class="header">
        <span class="shop-name">{{ $settings['shop_name'] }}</span>
        @if($settings['shop_address'])
            <div class="shop-address">{{ $settings['shop_address'] }}</div>
        @endif
        @if($settings['shop_phone'])
            <div class="shop-address">Telp/WA: +{{ $settings['shop_phone'] }}</div>
        @endif
        
        <div class="report-title">Laporan Penjualan Transaksi</div>
        <div class="report-date">Rentang Waktu: {{ \Carbon\Carbon::parse($startDate)->isoFormat('D MMMM Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->isoFormat('D MMMM Y') }}</div>
    </div>

    <!-- Data Table -->
    <table class="table-data">
        <thead>
            <tr>
                <th class="text-center" style="width: 25px;">#</th>
                <th style="width: 100px;">No Invoice</th>
                <th style="width: 90px;">Tanggal</th>
                <th>Nama Kasir</th>
                <th>Nama Pembeli</th>
                <th class="text-right" style="width: 75px;">Subtotal</th>
                <th class="text-right" style="width: 65px;">Diskon</th>
                <th class="text-right" style="width: 80px;">Total Bersih</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $sumSubtotal = 0;
                $sumDiscount = 0;
                $sumTotal = 0;
            @endphp
            @forelse($data as $tr)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td class="font-bold" style="color: #4f46e5;">{{ $tr->invoice_number }}</td>
                <td>{{ $tr->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $tr->user->name }}</td>
                <td>{{ $tr->buyer_name }}</td>
                <td class="text-right">Rp {{ number_format($tr->subtotal, 0, ',', '.') }}</td>
                <td class="text-right" style="color: #dc2626;">Rp {{ number_format($tr->discount, 0, ',', '.') }}</td>
                <td class="text-right font-bold">Rp {{ number_format($tr->total_price, 0, ',', '.') }}</td>
            </tr>
            @php 
                $sumSubtotal += $tr->subtotal;
                $sumDiscount += $tr->discount;
                $sumTotal += $tr->total_price;
            @endphp
            @empty
            <tr>
                <td colspan="8" class="text-center" style="color: #64748b; padding: 15px;">Tidak ada transaksi penjualan tercatat pada rentang waktu ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Financial Totals Summary Card -->
    <table class="summary-box">
        <tbody>
            <tr>
                <td class="summary-title">Total Subtotal</td>
                <td class="summary-value">Rp {{ number_format($sumSubtotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="summary-title">Total Potongan Diskon</td>
                <td class="summary-value" style="color:#dc2626;">-Rp {{ number_format($sumDiscount, 0, ',', '.') }}</td>
            </tr>
            <tr class="summary-total">
                <td>Total Bersih (Omset)</td>
                <td class="summary-value">Rp {{ number_format($sumTotal, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Spacer to prevent overlapping with floats -->
    <div style="clear: both; height: 50px;"></div>

    <!-- Signature Section -->
    <table class="signature-container" style="width: 100%; border: none; clear: both;">
        <tr>
            <td style="width: 50%; border: none; padding: 0 0 0 30px; vertical-align: top;">
                <div class="signature-box">
                    <div class="signature-title">Pemilik Toko,</div>
                    <div style="height: 65px; margin-top: 5px;">
                        <img class="signature-image" src="{{ $base64 }}" alt="Tanda Tangan">
                    </div>
                    <div class="signature-name" style="margin-top: 5px;">Indra Mahesa</div>
                </div>
            </td>
            <td style="width: 50%; border: none; padding: 0 30px 0 0; vertical-align: top; text-align: right;">
                <div class="signature-box" style="display: inline-block; text-align: left;">
                    <div class="signature-title">Petugas Jaga,</div>
                    <div style="height: 65px; margin-top: 5px;">
                        @if($userSigBase64)
                            <img class="signature-image" src="{{ $userSigBase64 }}" alt="Tanda Tangan Petugas">
                        @else
                            <!-- Space for manual signature/tanda tangan -->
                        @endif
                    </div>
                    <div class="signature-name" style="margin-top: 5px;">{{ auth()->user()->name }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-date">
        Laporan ini dicetak secara otomatis melalui Sistem Inventory EXOTIC BIRD STORE pada tanggal {{ \Carbon\Carbon::now()->isoFormat('D MMMM Y') }}.
    </div>

</body>
</html>
