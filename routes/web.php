<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaseAwalController;
use App\Http\Controllers\FaseTanamController;
use App\Http\Controllers\KondisiTanahController;
use App\Http\Controllers\PeringatanController;
use App\Http\Middleware\SinkronSensor;
use App\Http\Controllers\RekomendasiController;
use Illuminate\Support\Facades\Route;

// Login petani (hanya untuk yang belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.proses');
});

// Semua halaman lain wajib login
Route::middleware(['auth', SinkronSensor::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Notifikasi peringatan tanah (JSON, dipanggil berkala oleh toast)
    Route::get('/peringatan', PeringatanController::class)->name('peringatan');

    // Tandai Fase awal tanam selesai
    Route::post('/fase-awal/selesai', FaseAwalController::class)->name('fase-awal.selesai');

    // Beranda
    Route::get('/', DashboardController::class)->name('beranda');

    // Kondisi Tanah
    Route::get('/kondisi-tanah', KondisiTanahController::class)
        ->name('kondisi-tanah');

    // Kondisi Tanah > catat pH manual (alat tusuk)
    Route::post('/kondisi-tanah/ph-manual', [KondisiTanahController::class, 'simpanPh'])
        ->name('kondisi-tanah.ph.store');

    // Fase Tanam
    Route::get('/fase-tanam', FaseTanamController::class)
        ->name('fase-tanam');

    // Fase Tanam > Persiapan Lahan
    Route::post('/fase-tanam/persiapan-lahan', [
        FaseTanamController::class,
        'storePersiapanLahan',
    ])->name('fase-tanam.persiapan.store');

    // Fase Tanam > Penanaman
    Route::get('/fase-tanam/penanaman', [FaseTanamController::class, 'penanaman'])
        ->name('fase-tanam.penanaman');

    // Fase Tanam > Persemaian Bibit
    Route::get('/fase-tanam/persemaian-bibit', [FaseTanamController::class, 'persemaian'])
        ->name('fase-tanam.persemaian');

    Route::post('/fase-tanam/persemaian-bibit', [FaseTanamController::class, 'storePersemaian'])
        ->name('fase-tanam.persemaian.store');

    // Fase Tanam > Pemeliharaan
    Route::get('/fase-tanam/pemeliharaan', [FaseTanamController::class, 'pemeliharaan'])
        ->name('fase-tanam.pemeliharaan');

    // BARU: simpan catatan pemeliharaan
    Route::post('/fase-tanam/pemeliharaan', [FaseTanamController::class, 'storePemeliharaan'])
        ->name('fase-tanam.pemeliharaan.store');

    // BARU: Fase Tanam > Panen & Evaluasi
    Route::get('/fase-tanam/panen', [FaseTanamController::class, 'panen'])
        ->name('fase-tanam.panen');

    Route::post('/fase-tanam/panen', [FaseTanamController::class, 'storePanen'])
        ->name('fase-tanam.panen.store');

    // Fase Tanam > Jadwal & Aktivitas
    Route::post('/fase-tanam/aktivitas', [FaseTanamController::class, 'storeAktivitas'])
        ->name('fase-tanam.aktivitas.store');

    Route::post('/fase-tanam/aktivitas/{aktivitas}/selesai', [
        FaseTanamController::class,
        'selesaikanAktivitas',
    ])->name('fase-tanam.aktivitas.selesai');

    // Rekomendasi
    Route::get('/rekomendasi', RekomendasiController::class)
        ->name('rekomendasi');

    // Riwayat
    Route::view('/riwayat', 'pages.Riwayat', [
        'title' => 'Riwayat',
    ])->name('riwayat');
});