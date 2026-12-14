<?php

namespace App\Http\Controllers;

use App\Models\DataSensor;
use App\Models\Sensor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Menerima kiriman data dari firmware ESP32 (POST /api/sensor).
 */
class SensorApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:50'],
            'kelembapan_tanah' => ['required', 'numeric', 'between:0,100'],
            // pH boleh null: probe belum terpasang / belum dikalibrasi. Dashboard menandai pH "belum ada data".
            'ph' => ['nullable', 'numeric', 'between:0,14'],
            // DHT11 bisa gagal dibaca: firmware mengirim null.
            'suhu' => ['nullable', 'numeric', 'between:-40,80'],
            'kelembapan_udara' => ['nullable', 'numeric', 'between:0,100'],
            'adc_tanah' => ['nullable', 'integer', 'between:0,4095'],
            'mv_ph' => ['nullable', 'integer', 'between:0,3300'],
            'rssi' => ['nullable', 'integer'], // hanya info; tidak disimpan
        ]);

        // device_id -> sensor -> lahan
        $sensor = Sensor::with('lahan')->where('device_id', $data['device_id'])->first();

        if (! $sensor || ! $sensor->lahan) {
            return response()->json(['message' => 'Perangkat belum terdaftar.'], 404);
        }

        $reading = DataSensor::create([
            'lahan_id' => $sensor->lahan_id,
            'sensor_id' => $sensor->id,
            'kelembapan' => $data['kelembapan_tanah'],
            'ph' => $data['ph'] ?? null,
            'suhu' => $data['suhu'] ?? null,
            'kelembapan_udara' => $data['kelembapan_udara'] ?? null,
            'adc_tanah' => $data['adc_tanah'] ?? null,
            'mv_ph' => $data['mv_ph'] ?? null,
            'waktu' => now(),
        ]);

        // Firmware hanya menerima interval 10-3600 detik.
        $interval = max(10, min(3600, (int) config('sawah.device_interval', 60)));

        return response()->json([
            'status' => 'ok',
            'interval' => $interval,
            'data_id' => $reading->id,
        ], 201);
    }
}