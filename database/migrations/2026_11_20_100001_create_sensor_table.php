<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor', function (Blueprint $table) {
            $table->id();                              // id_sensor
            $table->foreignId('lahan_id')->constrained('lahan')->cascadeOnDelete();
            $table->string('nama_sensor', 100);
            // Pengenal perangkat ESP32 (field "device_id" pada JSON). Dipakai untuk memetakan kiriman ke lahan.
            $table->string('device_id', 50)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor');
    }
};
