<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_sensor', function (Blueprint $table) {
            $table->id();                              // id_data
            $table->foreignId('lahan_id')->constrained('lahan')->cascadeOnDelete();
            $table->foreignId('sensor_id')->nullable()->constrained('sensor')->nullOnDelete();

            // Parameter utama (kunci sama dengan config/sawah.php > sensors)
            $table->decimal('kelembapan', 5, 2)->nullable();        // kelembapan tanah, %
            $table->decimal('ph', 4, 2)->nullable();

            // Tambahan dari ESP32 (opsional)
            $table->decimal('suhu', 5, 2)->nullable();              // °C (DHT11)
            $table->decimal('kelembapan_udara', 5, 2)->nullable();  // % (DHT11)
            $table->unsignedSmallInteger('adc_tanah')->nullable();  // nilai mentah ADC, untuk kalibrasi
            $table->unsignedSmallInteger('mv_ph')->nullable();      // tegangan sensor pH (mV)

            $table->timestamp('waktu')->useCurrent();               // waktu pembacaan; tanpa created_at/updated_at

            $table->index(['lahan_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_sensor');
    }
};
