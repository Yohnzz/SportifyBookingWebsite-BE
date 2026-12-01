<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Halaman bukti booking milik penyewa, dapat dicetak lewat browser.
     */
    public function show(Request $request, Booking $booking): View
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->load(['lapangan.jenis', 'user']);

        return view('bookings.bukti-html', ['booking' => $booking]);
    }

    /**
     * Unduh bukti booking milik penyewa sebagai file PDF.
     */
    public function pdf(Request $request, Booking $booking): Response
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->load(['lapangan.jenis', 'user']);

        $pdf = Pdf::loadView('bookings.bukti', ['booking' => $booking]);

        return $pdf->download('bukti-'.$booking->kode_booking.'.pdf');
    }
}
