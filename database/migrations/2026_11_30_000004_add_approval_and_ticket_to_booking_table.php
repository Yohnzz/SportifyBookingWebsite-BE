<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            // Alur pembayaran tunai: booking dibuat -> menunggu persetujuan petugas
            // -> disetujui (dibayar, tunai diterima) -> tiket diterbitkan.
            $table->enum('status', ['menunggu_pembayaran', 'menunggu_persetujuan', 'dibayar', 'dibatalkan', 'selesai'])
                ->default('menunggu_pembayaran')
                ->change();
            $table->timestamp('disetujui_pada')->nullable()->after('metode_pembayaran');
            $table->foreignId('disetujui_oleh')->nullable()->after('disetujui_pada')->constrained('users')->nullOnDelete();
            $table->string('kode_tiket')->nullable()->unique()->after('kode_booking');
        });
    }

    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            $table->dropColumn(['disetujui_pada', 'disetujui_oleh', 'kode_tiket']);
            $table->enum('status', ['menunggu_pembayaran', 'dibayar', 'dibatalkan', 'selesai'])->change();
        });
    }
};
