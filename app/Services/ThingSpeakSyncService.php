<?php

namespace App\Services;

use App\Models\DataSensor;
use App\Models\Sensor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menarik data sensor dari ThingSpeak ke tabel data_sensor.
 *
 * Dipakai di hosting yang memblokir POST langsung dari ESP32 (mis. InfinityFree):
 * ESP32 mengirim ke ThingSpeak, lalu situs ini mengambilnya (permintaan keluar lewat HTTPS).
 * Tidak ada cron di hosting gratis, jadi sinkron dipicu saat halaman dibuka (lihat SinkronSensor).
 *
 * Pemetaan field ThingSpeak:
 *   field1 kelembapan tanah (%), field2 pH, field3 suhu (C), field4 kelembapan udara (%),
 *   field5 adc_tanah, field6 mv_ph, field7 rssi (diabaikan)
 */
class ThingSpeakSyncService
{
    public function sinkronSemua(): void
    {
        $cfg = config('sawah.thingspeak');

        if (! ($cfg['aktif'] ?? false)) {
            return;
        }

        // Batasi: paling sering sekali per jeda (berlaku untuk semua pengunjung).
        $jeda = (int) ($cfg['jeda_sinkron_detik'] ?? 30);
        if (! Cache::add('thingspeak-sinkron-terakhir', now()->timestamp, $jeda)) {
            return;
        }

        foreach ($cfg['perangkat'] as $deviceId => $p) {
            if (empty($p['channel'])) {
                continue;
            }

            try {
                $this->sinkronPerangkat((string) $deviceId, $p);
            } catch (Throwable $e) {
                Log::warning('ThingSpeak: sinkron gagal', ['device' => $deviceId, 'error' => $e->getMessage()]);
            }
        }
    }

    private function sinkronPerangkat(string $deviceId, array $p): void
    {
        $sensor = Sensor::where('device_id', $deviceId)->first();

        if (! $sensor) {
            return;
        }

        $res = Http::timeout(6)->acceptJson()->get(
            "https://api.thingspeak.com/channels/{$p['channel']}/feeds.json",
            array_filter(['results' => 100, 'api_key' => $p['read_key'] ?? null])
        );

        if (! $res->successful()) {
            return;
        }

        $terakhir = DataSensor::where('sensor_id', $sensor->id)->max('waktu');
        $batas = $terakhir ? Carbon::parse($terakhir) : null;

        foreach ($res->json('feeds', []) as $f) {
            // created_at dari ThingSpeak berformat UTC; simpan dalam zona waktu aplikasi.
            $waktu = Carbon::parse($f['created_at'])->setTimezone(config('app.timezone'));

            if ($batas && $waktu->lte($batas)) {
                continue; // sudah tersimpan
            }

            $lembap = $this->angka($f['field1'] ?? null, 0, 100);

            if ($lembap === null) {
                continue; // kelembapan tanah wajib ada
            }

            DataSensor::create([
                'lahan_id' => $sensor->lahan_id,
                'sensor_id' => $sensor->id,
                'kelembapan' => $lembap,
                'ph' => $this->angka($f['field2'] ?? null, 0, 14),
                'suhu' => $this->angka($f['field3'] ?? null, -40, 80),
                'kelembapan_udara' => $this->angka($f['field4'] ?? null, 0, 100),
                'adc_tanah' => ($v = $this->angka($f['field5'] ?? null, 0, 4095)) !== null ? (int) $v : null,
                'mv_ph' => ($v = $this->angka($f['field6'] ?? null, 0, 3300)) !== null ? (int) $v : null,
                'waktu' => $waktu,
            ]);
        }
    }

    private function angka(mixed $nilai, float $min, float $maks): ?float
    {
        if ($nilai === null || ! is_numeric($nilai)) {
            return null;
        }

        $n = (float) $nilai;

        return ($n < $min || $n > $maks) ? null : $n;
    }
}