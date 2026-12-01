<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman wizard pemesanan (pilih slot -> rincian bayar tunai ->
 * persetujuan petugas -> tiket). Semua interaksi memakai API v1.
 */
class BookingWizardController extends Controller
{
    public function index(): View
    {
        return view('booking.wizard');
    }
}
