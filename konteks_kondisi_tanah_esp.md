# Konteks Integrasi Sensor ESP32 & Halaman Kondisi Tanah

Dokumen ini memuat ringkasan file, skema database, format payload API, serta titik integrasi kode untuk menghubungkan perangkat ESP32 (MQTT/HTTP API) dengan modul Kondisi Tanah dan Dashboard Smart Sawah.

---

## 1. Daftar Path File Relevan dan Peran Singkatnya

| Path File | Peran / Deskripsi |
|---|---|
| `routes/web.php` | Mendefinisikan rute web aplikasi, termasuk `/kondisi-tanah` (`KondisiTanahController`). |
| `routes/api.php` | Mendefinisikan rute API perangkat, khususnya `POST /api/sensor` (`SensorApiController`). |
| `app/Http/Controllers/KondisiTanahController.php` | Menangani request halaman `/kondisi-tanah` dan memanggil `HalamanTanahService`. |
| `app/Http/Controllers/SensorApiController.php` | Menerima, memvalidasi, dan menyimpan data kiriman perangkat ESP32 ke tabel `data_sensor`. |
| `app/Http/Middleware/VerifyDeviceApiKey.php` | Middleware autentikasi perangkat via header `X-API-KEY`. |
| `app/Services/HalamanTanahService.php` | Menyediakan data untuk halaman Kondisi Tanah (saat ini menggunakan data statis/contoh multi-blok, perlu diubah untuk mengambil data aktual dari database). |
| `app/Models/Sensor.php` | Model Eloquent untuk tabel `sensor` (relasi ke `lahan` dan `data_sensor`, pemetaan `device_id`). |
| `app/Models/DataSensor.php` | Model Eloquent untuk tabel `data_sensor` (menyimpan rekaman parameter kelembapan, pH, suhu, dll.). |
| `database/migrations/2026_11_20_100001_create_sensor_table.php` | Skema migrasi tabel `sensor` (termasuk kolom `device_id`, `lahan_id`, `nama_sensor`). |
| `database/migrations/2026_11_20_100002_create_data_sensor_table.php` | Skema migrasi tabel `data_sensor` (menyimpan kelembapan, ph, suhu, kelembapan_udara, adc_tanah, mv_ph, waktu). |
| `resources/views/pages/kondisi-tanah.blade.php` | Tampilan (Blade view) untuk halaman Kondisi Tanah (peta lahan, status blok, detail, dan grafik riwayat SVG). |
| `config/sawah.php` | Konfigurasi global parameter sensor (skala min/max, batas aman, interval perangkat, API key). |

---

## 2. Skema Tabel / Kolom Database yang Dipakai

### A. Tabel `sensor`
Menyimpan data perangkat sensor fisik yang terpasang pada suatu lahan/blok.
- `id` (Primary Key)
- `lahan_id` (Foreign Key ke tabel `lahan`, `cascadeOnDelete`)
- `nama_sensor` (string, mis. "Sensor Blok A")
- `device_id` (string, unik, pengenal perangkat ESP32 pada payload)
- `created_at`, `updated_at` (Timestamps)

### B. Tabel `data_sensor`
Menyimpan riwayat pembacaan parameter dari perangkat ESP32.
- `id` (Primary Key)
- `lahan_id` (Foreign Key ke tabel `lahan`)
- `sensor_id` (Foreign Key ke tabel `sensor`, nullable)
- `kelembapan` (decimal 5,2, nullable) — Kelembapan tanah (%)
- `ph` (decimal 4,2, nullable) — Keasaman tanah (pH)
- `suhu` (decimal 5,2, nullable) — Suhu udara/lingkungan (°C dari DHT11)
- `kelembapan_udara` (decimal 5,2, nullable) — Kelembapan udara (%)
- `adc_tanah` (unsignedSmallInteger, nullable) — Nilai mentah ADC sensor tanah (0-4095)
- `mv_ph` (unsignedSmallInteger, nullable) — Tegangan sensor pH (mV)
- `waktu` (timestamp, default `useCurrent()`) — Waktu pembacaan sensor

---

## 3. Format Payload / Endpoint Data dari ESP ke Dashboard

### Endpoint
- **URL:** `POST /api/sensor`
- **Header Wajib:**
  - `Content-Type: application/json`
  - `X-API-KEY: <nilai SAWAH_API_KEY dari .env>`

### Format JSON Payload (Request dari ESP32)
```json
{
  "device_id": "ESP32_BLOK_A_01",
  "kelembapan_tanah": 68.5,
  "ph": 6.4,
  "suhu": 28.2,
  "kelembapan_udara": 75.0,
  "adc_tanah": 2450,
  "mv_ph": 1850,
  "rssi": -65
}
```

### Format Response (dari Server)
- **Status 201 Created:**
```json
{
  "status": "ok",
  "interval": 60,
  "data_id": 123
}
```
- **Status 401 Unauthorized:** Header `X-API-KEY` tidak valid.
- **Status 404 Not Found:** `device_id` belum terdaftar di tabel `sensor`.
- **Status 503 Service Unavailable:** `SAWAH_API_KEY` belum dikonfigurasi di server.

---

## 4. Potongan Kode Inti untuk Integrasi ESP & Halaman Kondisi Tanah

### A. Rute API (`routes/api.php`)
```php
use App\Http\Controllers\SensorApiController;
use App\Http\Middleware\VerifyDeviceApiKey;
use Illuminate\Support\Facades\Route;

Route::post('/sensor', [SensorApiController::class, 'store'])
    ->middleware([VerifyDeviceApiKey::class, 'throttle:30,1'])
    ->name('sensor.store');
```

### B. Controller Penerima Data (`app/Http/Controllers/SensorApiController.php`)
```php
public function store(Request $request): JsonResponse
{
    $data = $request->validate([
        'device_id' => ['required', 'string', 'max:50'],
        'kelembapan_tanah' => ['required', 'numeric', 'between:0,100'],
        'ph' => ['nullable', 'numeric', 'between:0,14'],
        'suhu' => ['nullable', 'numeric', 'between:-40,80'],
        'kelembapan_udara' => ['nullable', 'numeric', 'between:0,100'],
        'adc_tanah' => ['nullable', 'integer', 'between:0,4095'],
        'mv_ph' => ['nullable', 'integer', 'between:0,3300'],
        'rssi' => ['nullable', 'integer'],
    ]);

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

    $interval = max(10, min(3600, (int) config('sawah.device_interval', 60)));

    return response()->json([
        'status' => 'ok',
        'interval' => $interval,
        'data_id' => $reading->id,
    ], 201);
}
```

### C. Penyesuaian Service Halaman Tanah (`app/Services/HalamanTanahService.php`)
Untuk beralih dari data contoh (`dataContohMultiBlok()`) ke data sensor aktual di database, method pada service perlu melakukan query ke `DataSensor` berdasarkan `lahan_id` dan pembacaan terbaru (`latestOfMany` atau `latest('waktu')`), serta mengecek status online berdasarkan `offline_after_minutes` dari `config('sawah.offline_after_minutes')`:

```php
// Contoh konsep query data aktual per lahan/blok:
public function dataAktifPerLahan(int $lahanId): array
{
    // Ambil sensor terkait lahan, lalu ambil data_sensor terakhir
    // Cek selisih waktu dengan now() untuk menentukan status online/offline
    // Hitung status (aman, warning, danger) berdasarkan config('sawah.sensors.kelembapan.safe')
}
```

### D. Tampilan Grafik Riwayat & Kartu Blok (`resources/views/pages/kondisi-tanah.blade.php`)
Saat ini grafik SVG dan kartu blok menggunakan data ilustrasi hardcoded (`$blok`, `$periode`). Integrasi nyata memerlukan:
1. Melewatkan koleksi riwayat data sensor (`DataSensor::where('lahan_id', $lahan->id)->latest('waktu')->take(10)->get()`) ke view.
2. Melakukan looping pada titik koordinat SVG (atribut `points` pada `<polyline>`) atau mengganti grafik SVG dengan chart library (mis. Chart.js / ApexCharts) atau dynamic SVG points berdasarkan data array pembacaan aktual.
