<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Semua petugas memegang semua lapangan, sehingga penugasan per lapangan
     * (tabel pivot lapangan_petugas) tidak lagi diperlukan. Dihapus aman: tabel
     * ini sudah tidak dibuat lagi pada instalasi baru.
     */
    public function up(): void
    {
        Schema::dropIfExists('lapangan_petugas');
    }

    public function down(): void
    {
        // Tidak dikembalikan: penugasan per lapangan sudah tidak dipakai.
    }
};
