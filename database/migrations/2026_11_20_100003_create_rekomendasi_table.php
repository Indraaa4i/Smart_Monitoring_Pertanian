<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekomendasi', function (Blueprint $table) {
            $table->id();                              // id_rekomendasi
            $table->foreignId('lahan_id')->constrained('lahan')->cascadeOnDelete();
            $table->string('status_kelembapan', 30)->nullable();
            $table->string('status_ph', 30)->nullable();
            $table->text('rekomendasi_pengairan')->nullable();
            $table->timestamps();

            $table->index(['lahan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekomendasi');
    }
};
