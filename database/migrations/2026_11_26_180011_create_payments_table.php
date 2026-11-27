<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('payment_reference')->unique();
            $table->string('provider')->default('mock_qris');
            $table->string('payment_method')->default('qris');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pending'); // pending, paid, failed, expired, refunded, partially_refunded
            $table->text('qr_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->string('provider_transaction_id')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index('provider_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
