<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('aksi', ['login', 'logout', 'booking', 'bayar', 'batal', 'ekspor', 'setujui']);
            $table->foreignId('booking_id')->nullable()->constrained('booking')->nullOnDelete();
            $table->timestamp('waktu');

            $table->index(['user_id', 'aksi']);
            $table->index('waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
