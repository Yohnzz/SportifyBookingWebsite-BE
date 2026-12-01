<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tarif', function (Blueprint $table) {
            // Tarif kini per hari: senin..minggu. Lampu dihapus karena sudah include harga.
            $table->string('hari', 12)->nullable()->after('lapangan_id');
        });

        // Index lama memakai kolom yang akan dihapus; lepas FK dulu agar MySQL
        // mengizinkan drop index, lalu hapus index dan kolomnya.
        Schema::table('tarif', function (Blueprint $table) {
            $table->dropForeign(['lapangan_id']);
        });

        Schema::table('tarif', function (Blueprint $table) {
            $table->dropIndex(['lapangan_id', 'tipe_hari', 'pakai_lampu']);
        });

        Schema::table('tarif', function (Blueprint $table) {
            $table->dropColumn(['tipe_hari', 'pakai_lampu']);
        });

        Schema::table('tarif', function (Blueprint $table) {
            $table->foreign('lapangan_id')->references('id')->on('lapangan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tarif', function (Blueprint $table) {
            $table->enum('tipe_hari', ['weekday', 'weekend'])->default('weekday');
            $table->boolean('pakai_lampu')->default(false);
        });

        Schema::table('tarif', function (Blueprint $table) {
            $table->dropColumn('hari');
        });
    }
};
