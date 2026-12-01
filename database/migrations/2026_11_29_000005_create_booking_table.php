<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedInteger('durasi_jam');
            $table->decimal('total_biaya', 12, 2);
            $table->enum('status', ['menunggu_pembayaran', 'dibayar', 'dibatalkan', 'selesai']);
            $table->timestamp('created_at')->nullable();

            // Kolom tambahan (diizinkan soal) untuk bukti booking & alur pembayaran.
            $table->string('kode_booking')->unique();
            $table->text('alasan_pembatalan')->nullable();
            $table->string('bukti_pembayaran')->nullable();
            $table->timestamp('batas_pembayaran')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index(['lapangan_id', 'tanggal', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking');
    }
};
