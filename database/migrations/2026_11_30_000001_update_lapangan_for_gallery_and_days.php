<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            // Foto tambahan yang diunggah admin (selain kolom `gambar` utama).
            $table->json('foto')->nullable()->after('gambar');
            // Hari operasional: ["senin","selasa",...]
            $table->json('hari_operasional')->nullable()->after('jam_tutup');
        });

        Schema::table('lapangan', function (Blueprint $table) {
            $table->dropColumn(['jam_mulai_lampu', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->time('jam_mulai_lampu')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
        });

        Schema::table('lapangan', function (Blueprint $table) {
            $table->dropColumn(['foto', 'hari_operasional']);
        });
    }
};
