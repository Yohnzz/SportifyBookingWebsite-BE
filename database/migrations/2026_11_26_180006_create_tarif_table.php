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
            $table->string('day_type')->default('all'); // all, weekday, weekend
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();

            $table->index(['lapangan_id', 'is_active', 'day_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif');
    }
};
