<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ph_manual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lahan_id')->constrained('lahan')->cascadeOnDelete();
            $table->string('sisi', 10); // barat | timur
            $table->decimal('ph', 4, 2);
            $table->timestamp('waktu_ukur')->useCurrent();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['lahan_id', 'sisi', 'waktu_ukur']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ph_manual');
    }
};