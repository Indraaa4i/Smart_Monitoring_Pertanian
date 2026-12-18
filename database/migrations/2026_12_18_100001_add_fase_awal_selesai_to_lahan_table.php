<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lahan', function (Blueprint $table) {
            // Tanggal petani menandai "Fase awal tanam" selesai. NULL = belum diselesaikan.
            $table->date('fase_awal_selesai_pada')->nullable()->after('tanggal_tanam');
        });
    }

    public function down(): void
    {
        Schema::table('lahan', function (Blueprint $table) {
            $table->dropColumn('fase_awal_selesai_pada');
        });
    }
};