<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->enum('tipe_hari', ['weekday', 'weekend']);
            $table->boolean('pakai_lampu')->default(false);
            $table->decimal('harga_per_jam', 12, 2);
            $table->timestamps();

            $table->index(['lapangan_id', 'tipe_hari', 'pakai_lampu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif');
    }
};
