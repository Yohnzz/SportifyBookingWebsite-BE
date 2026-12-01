<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapangan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('jenis_id')->constrained('jenis_lapangan')->cascadeOnDelete();
            $table->string('gambar')->nullable();
            $table->time('jam_buka');
            $table->time('jam_tutup');
            $table->time('jam_mulai_lampu');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapangan');
    }
};
