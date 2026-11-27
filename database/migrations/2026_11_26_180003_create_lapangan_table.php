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
            $table->foreignId('jenis_lapangan_id')->constrained('jenis_lapangan')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('location');
            $table->text('address')->nullable();
            $table->time('opening_time')->default('08:00:00');
            $table->time('closing_time')->default('23:00:00');
            $table->unsignedInteger('minimum_booking_duration')->default(60);
            $table->unsignedInteger('maximum_booking_duration')->default(180);
            $table->string('status')->default('active');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['jenis_lapangan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapangan');
    }
};
