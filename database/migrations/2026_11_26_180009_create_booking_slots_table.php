<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status')->default('held'); // available, held, booked, blocked
            $table->timestamps();

            $table->index(['lapangan_id', 'slot_date', 'start_time', 'end_time', 'status'], 'idx_slots_lookup');
            $table->unique(['lapangan_id', 'slot_date', 'start_time', 'end_time', 'booking_id'], 'uniq_slot_booking');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};
