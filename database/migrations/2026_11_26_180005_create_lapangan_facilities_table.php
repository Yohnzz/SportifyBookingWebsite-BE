<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapangan_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->string('facility_name');
            $table->timestamps();

            $table->index('lapangan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapangan_facilities');
    }
};
