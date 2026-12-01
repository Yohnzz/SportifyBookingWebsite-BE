<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Pendapatan GOR Eco Sports</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1b1b18; }
        h1 { font-size: 18px; margin: 0; text-align: center; }
        .subtitle { text-align: center; color: #555; margin-bottom: 16px; }
        .info { width: 100%; margin-bottom: 14px; }
        .info td { padding: 2px 4px; }
        .info td.label { width: 140px; color: #555; }
        .info td.value { font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #C6EFCE; border: 1px solid #1b1b18; padding: 5px 4px; font-size: 10px; text-align: center; }
        table.data td { border: 1px solid #999; padding: 4px; }
        table.data td.center { text-align: center; }
        table.data td.right { text-align: right; }
        tr.total td { background: #E2F0D9; font-weight: bold; }
        .footer { margin-top: 18px; font-size: 9px; color: #777; text-align: center; border-top: 1px solid #ddd; padding-top: 6px; }
    </style>
</head>
<body>
    <h1>REKAP PENDAPATAN GOR ECO SPORTS</h1>
    <p class="subtitle">Laporan pendapatan sewa lapangan</p>

    <table class="info">
        <tr><td class="label">Periode</td><td class="value">{{ $periode }}</td></tr>
        <tr><td class="label">Lapangan</td><td class="value">{{ $lapanganFilter }}</td></tr>
        <tr><td class="label">Total transaksi</td><td class="value">{{ $bookings->count() }}</td></tr>
        <tr><td class="label">Total pendapatan</td><td class="value">Rp {{ number_format($total, 0, ',', '.') }}</td></tr>
        <tr><td class="label">Dicetak pada</td><td class="value">{{ now()->translatedFormat('d F Y H:i') }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 15%;">Kode Booking</th>
                <th style="width: 20%;">Lapangan</th>
                <th style="width: 18%;">Penyewa</th>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 13%;">Jam</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 19%;">Total Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $index => $b)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $b->kode_booking }}</td>
                    <td>{{ $b->lapangan?->nama ?? '-' }}</td>
                    <td>{{ $b->user?->nama ?? '-' }}</td>
                    <td class="center">{{ $b->tanggal?->format('d/m/Y') ?? '-' }}</td>
                    <td class="center">{{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}</td>
                    <td class="center">{{ ucfirst($b->status) }}</td>
                    <td class="right">Rp {{ number_format((float) $b->total_biaya, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Belum ada transaksi pada rentang ini.</td></tr>
            @endforelse
            @if ($bookings->count() > 0)
                <tr class="total">
                    <td colspan="7" class="right">TOTAL</td>
                    <td class="right">Rp {{ number_format($total, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} &middot; Dokumen ini adalah laporan pendapatan resmi dari SPORTIFY.
    </div>
</body>
</html>
