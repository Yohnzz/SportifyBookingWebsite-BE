<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_checkin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('checked_in_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('checked_in_at')->useCurrent();
            $table->string('validation_result'); // valid, invalid, already_used, cancelled, expired, unauthorized
            $table->timestamps();

            $table->index('ticket_id');
            $table->index('booking_id');
            $table->index('checked_in_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_checkin_logs');
    }
};
