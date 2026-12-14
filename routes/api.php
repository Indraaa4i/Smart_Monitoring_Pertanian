<?php

use App\Http\Controllers\SensorApiController;
use App\Http\Middleware\VerifyDeviceApiKey;
use Illuminate\Support\Facades\Route;

// Otomatis berawalan /api  ->  POST /api/sensor  (tanpa CSRF, tanpa sesi)
Route::post('/sensor', [SensorApiController::class, 'store'])
    ->middleware([VerifyDeviceApiKey::class, 'throttle:30,1'])
    ->name('sensor.store');

    