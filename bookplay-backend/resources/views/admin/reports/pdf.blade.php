<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan pendapatan {{ $startDate->format('Y-m-d') }} — {{ $endDate->format('Y-m-d') }}</title>
    <style>
        /* dompdf ignores most modern CSS: keep this document plain and table-based. */
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5px;
            color: #182433;
            line-height: 1.45;
        }
        h1 { font-size: 17px; margin: 0 0 2px; letter-spacing: -0.2px; }
        .muted { color: #64748B; font-size: 9.5px; }
        .header { border-bottom: 1px solid #CBD5E1; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: #FF725E; font-weight: bold; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary td {
            width: 33.33%;
            border: 1px solid #E9EEF5;
            padding: 9px 10px;
            vertical-align: top;
        }
        .summary .label { font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748B; }
        .summary .value { font-size: 14px; font-weight: bold; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th {
            background: #F1F5F9;
            border-bottom: 1px solid #CBD5E1;
            text-align: left;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #475569;
            padding: 6px 7px;
        }
        table.data td { border-bottom: 1px solid #E9EEF5; padding: 6px 7px; }
        table.data tfoot td { border-top: 1.5px solid #102A43; border-bottom: none; font-weight: bold; padding-top: 8px; }
        .right { text-align: right; }
        .nowrap { white-space: nowrap; }
        .empty { padding: 22px; text-align: center; color: #64748B; border: 1px dashed #CBD5E1; }
        .footer { margin-top: 18px; font-size: 8.5px; color: #94A3B8; border-top: 1px solid #E9EEF5; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">PlayBook · {{ $branchName ?? 'Semua cabang' }}</div>
        <h1>Laporan pendapatan</h1>
        <p class="muted">
            Periode {{ $startDate->copy()->locale('id')->translatedFormat('d F Y') }}
            – {{ $endDate->copy()->locale('id')->translatedFormat('d F Y') }}
            · Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }}
        </p>
    </div>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Total pendapatan</div>
                <div class="value">Rp{{ number_format($revenueTotal, 0, ',', '.') }}</div>
                <div class="muted">Transaksi lunas pada periode ini</div>
            </td>
            <td>
                <div class="label">Jumlah booking</div>
                <div class="value">{{ number_format($bookings->count()) }}</div>
                <div class="muted">Semua status pada rentang</div>
            </td>
            <td>
                <div class="label">Rata-rata transaksi</div>
                <div class="value">Rp{{ number_format($bookings->count() > 0 ? $revenueTotal / max(1, $bookings->count()) : 0, 0, ',', '.') }}</div>
                <div class="muted">Per booking</div>
            </td>
        </tr>
    </table>

    @if (($branchRows ?? collect())->isNotEmpty())
        <table class="data" style="margin-bottom:16px;">
            <thead>
                <tr>
                    <th>Rekap per cabang</th>
                    <th class="right">Booking</th>
                    <th class="right">Lunas</th>
                    <th class="right">Pendapatan room</th>
                    <th class="right">F&amp;B</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($branchRows as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="right">{{ $row['bookings'] }}</td>
                        <td class="right">{{ $row['paid'] }}</td>
                        <td class="right nowrap">Rp{{ number_format($row['revenue'], 0, ',', '.') }}</td>
                        <td class="right nowrap">Rp{{ number_format($row['fnb'], 0, ',', '.') }}</td>
                        <td class="right nowrap">Rp{{ number_format($row['revenue'] + $row['fnb'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total keseluruhan</strong></td>
                    <td class="right"><strong>{{ $branchRows->sum('bookings') }}</strong></td>
                    <td class="right"><strong>{{ $branchRows->sum('paid') }}</strong></td>
                    <td class="right nowrap"><strong>Rp{{ number_format($branchRows->sum('revenue'), 0, ',', '.') }}</strong></td>
                    <td class="right nowrap"><strong>Rp{{ number_format($branchRows->sum('fnb'), 0, ',', '.') }}</strong></td>
                    <td class="right nowrap"><strong>Rp{{ number_format($branchRows->sum('revenue') + $branchRows->sum('fnb'), 0, ',', '.') }}</strong></td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if ($bookings->isEmpty())
        <div class="empty">Tidak ada transaksi pada periode ini.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Cabang</th>
                    <th>Kode booking</th>
                    <th>Pelanggan</th>
                    <th>Ruangan</th>
                    <th class="right">Jumlah</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $booking)
                    @php $paid = $booking->transaction?->payment_status === 'paid'; @endphp
                    <tr>
                        <td class="nowrap">{{ $booking->booking_date?->format('d M Y') ?? '—' }}</td>
                        <td class="nowrap">{{ $booking->branch?->name ?? '—' }}</td>
                        <td class="nowrap">{{ $booking->booking_code }}</td>
                        <td>{{ $booking->user?->name ?? '—' }}</td>
                        <td>{{ $booking->room?->name ?? '—' }}</td>
                        <td class="right nowrap">Rp{{ number_format($booking->transaction?->amount ?? 0, 0, ',', '.') }}</td>
                        <td>{{ $paid ? 'Lunas' : 'Belum dibayar' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="right">Total pendapatan</td>
                    <td class="right nowrap">Rp{{ number_format($revenueTotal, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="footer">
        PlayBook Admin · Laporan digenerate otomatis dari data booking dan transaksi.
    </div>
</body>
</html>
