<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('lahan', 'kode_wilayah')) {
            return;
        }

        Schema::table('lahan', function (Blueprint $table) {
            $table->string('kode_wilayah', 20)->nullable()->after('lokasi');
        });
    }

    public function down(): void
    {
        // Sengaja kosong: kolom dimiliki oleh create_lahan_table.
    }
};