<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Booking {{ $booking->kode_booking }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1b1b18; }
        .header { text-align: center; border-bottom: 2px solid #1b1b18; padding-bottom: 8px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p { margin: 2px 0; color: #555; }
        .title { font-size: 15px; font-weight: bold; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 8px; vertical-align: top; }
        td.label { width: 160px; color: #555; }
        td.value { font-weight: bold; }
        .total td.value { font-size: 15px; color: #b91c1c; }
        .status { display: inline-block; padding: 2px 8px; border: 1px solid #1b1b18; border-radius: 4px; }
        .footer { margin-top: 24px; font-size: 10px; color: #777; text-align: center; border-top: 1px solid #ddd; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SPORTIFY</h1>
        <p>Bukti Pemesanan Lapangan</p>
    </div>

    <div class="title">Kode Booking: {{ $booking->kode_booking }}</div>

    <table>
        <tr>
            <td class="label">Lapangan</td>
            <td class="value">{{ $booking->lapangan?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jenis</td>
            <td class="value">{{ $booking->lapangan?->jenis?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Penyewa</td>
            <td class="value">{{ $booking->user?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal</td>
            <td class="value">{{ $booking->tanggal?->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="label">Jam</td>
            <td class="value">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }}</td>
        </tr>
        <tr>
            <td class="label">Durasi</td>
            <td class="value">{{ $booking->durasi_jam }} jam</td>
        </tr>
        <tr class="total">
            <td class="label">Total Biaya</td>
            <td class="value">Rp {{ number_format((float) $booking->total_biaya, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label">Status</td>
            <td class="value"><span class="status">{{ str_replace('_', ' ', $booking->status) }}</span></td>
        </tr>
    </table>

    <div class="footer">
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} &middot; Dokumen ini adalah bukti pemesanan sah dari SPORTIFY.
    </div>
</body>
</html>
