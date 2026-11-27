<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('cancelled_by')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->string('cancellation_status')->default('pending'); // pending, approved, rejected, completed
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->timestamp('cancelled_at')->useCurrent();
            $table->timestamps();

            $table->index(['booking_id', 'cancellation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_cancellations');
    }
};
