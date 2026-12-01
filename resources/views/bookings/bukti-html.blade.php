@extends('layouts.app')

@section('title', 'Bukti Booking '.$booking->kode_booking)

@push('head')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .print-area { box-shadow: none !important; border: none !important; }
        }
    </style>
@endpush

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="no-print flex items-center justify-between mb-4">
            <a href="{{ route('jadwal') }}" class="text-sm text-blue-600 hover:underline">&larr; Kembali</a>
            <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                Cetak Bukti
            </button>
        </div>

        <div class="print-area bg-white rounded-lg border p-8">
            <div class="text-center border-b pb-4 mb-6">
                <div class="text-2xl font-bold">SPORTIFY</div>
                <div class="text-gray-500 text-sm">Bukti Pemesanan Lapangan</div>
            </div>

            <div class="font-semibold text-lg mb-4">Kode Booking: {{ $booking->kode_booking }}</div>

            <table class="w-full text-sm">
                <tr>
                    <td class="py-2 text-gray-500 w-40">Lapangan</td>
                    <td class="py-2 font-semibold">{{ $booking->lapangan?->nama ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Jenis</td>
                    <td class="py-2 font-semibold">{{ $booking->lapangan?->jenis?->nama ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Penyewa</td>
                    <td class="py-2 font-semibold">{{ $booking->user?->nama ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Tanggal</td>
                    <td class="py-2 font-semibold">{{ $booking->tanggal?->translatedFormat('d F Y') }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Jam</td>
                    <td class="py-2 font-semibold">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Durasi</td>
                    <td class="py-2 font-semibold">{{ $booking->durasi_jam }} jam</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Total Biaya</td>
                    <td class="py-2 font-semibold text-red-700 text-lg">Rp {{ number_format((float) $booking->total_biaya, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-gray-500">Status</td>
                    <td class="py-2 font-semibold">{{ str_replace('_', ' ', $booking->status) }}</td>
                </tr>
            </table>

            <div class="text-center text-xs text-gray-400 border-t mt-6 pt-4">
                Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} &middot; Dokumen bukti pemesanan sah dari SPORTIFY.
            </div>
        </div>

        <div class="no-print text-center mt-4">
            <a href="{{ route('bookings.pdf', $booking->id) }}" class="text-sm text-blue-600 hover:underline">
                Unduh sebagai PDF
            </a>
        </div>
    </div>
@endsection
