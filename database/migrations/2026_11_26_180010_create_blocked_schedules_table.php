<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->date('block_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->string('status')->default('active'); // active, cancelled
            $table->timestamps();

            $table->index(['lapangan_id', 'block_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_schedules');
    }
};
