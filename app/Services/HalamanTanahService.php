<?php

namespace App\Services;

use App\Models\Lahan;
use App\Models\PhManual;
use App\Models\Sensor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Data bersama halaman Kondisi Tanah dan Rekomendasi.
 * Label, ikon, skala, dan batas aman dibaca dari config('sawah.sensors').
 * Kondisi Tanah dibaca dari data_sensor (ESP32, sama seperti Beranda) dan ph_manual (alat tusuk).
 */
class HalamanTanahService
{
    public function daftarLahan(): Collection
    {
        return Lahan::orderBy('nama_lahan')->get();
    }

    public function lahanTerpilih(int $id): ?Lahan
    {
        return ($id > 0 ? Lahan::find($id) : null) ?? Lahan::orderBy('id')->first();
    }

    /** @return array<string, array<string, mixed>> */
    public function parameterOffline(): array
    {
        $hasil = [];

        foreach (config('sawah.sensors') as $kunci => $s) {
            $min = $s['scale']['min'];
            $maks = $s['scale']['max'];
            $amanMin = $s['safe']['min'];
            $amanMaks = $s['safe']['max'];
            $rentang = $maks - $min;

            $hasil[$kunci] = [
                'kunci'      => $kunci,
                'label'      => $s['label'],
                'ikon'       => $s['icon'],
                'sensor'     => config("sawah.halaman.sensors.$kunci.sensor", 'Sensor '.$s['short']),
                'chip'       => config("sawah.halaman.sensors.$kunci.chip", $s['short']),
                'batas'      => 'Batas aman: '.$this->angka($amanMin, $s['decimals']).'–'
                                .$this->angka($amanMaks, $s['decimals']).$s['suffix'],
                'skala'      => [$this->angkaBulat($min).$s['suffix'], $this->angkaBulat($maks).$s['suffix']],
                'zona_awal'  => round(($amanMin - $min) / $rentang * 100, 1),
                'zona_lebar' => round(($amanMaks - $amanMin) / $rentang * 100, 1),
            ];
        }

        return $hasil;
    }

    public function phase(Lahan $lahan): ?array
    {
        return app(FaseAwalService::class)->status($lahan);
    }

    public function tanggalPanjang(): string
    {
        return CarbonImmutable::now()->locale('id')->translatedFormat('l, j F Y');
    }

    private function angka(float|int $nilai, int $desimal): string
    {
        return number_format($nilai, $desimal, ',', '.');
    }

    /** Angka skala tanpa nol di belakang koma (0, 14, 100). */
    private function angkaBulat(float|int $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',');
    }

    // ------------------------------------------------------------------
    // Kondisi Tanah: dua sisi (barat/timur). Kelembapan dari ESP32,
    // pH dari pencatatan manual (alat tusuk).
    // ------------------------------------------------------------------

    public const SISI = ['barat' => 'Sisi Barat', 'timur' => 'Sisi Timur'];

    private const LABEL_STATUS = ['safe' => 'Aman', 'warning' => 'Perhatian', 'danger' => 'Bahaya'];

    public function dataSisi(Lahan $lahan): array
    {
        $sisi = [];
        $sensorId = [];

        foreach (self::SISI as $kunci => $label) {
            $deviceId = config("sawah.sisi.$kunci");
            $sensor = $deviceId ? $lahan->sensor()->where('device_id', $deviceId)->first() : null;
            $sensorId[$kunci] = $sensor?->id;
            $sisi[$kunci] = $this->bangunSisi($lahan, $kunci, $label, $sensor);
        }

        $hitung = collect($sisi)->countBy('status');

        return [
            'sisi' => array_values($sisi),
            'prioritas' => $this->prioritas($sisi),
            'jumlahAman' => $hitung->get('safe', 0),
            'jumlahPerhatian' => $hitung->get('warning', 0),
            'jumlahBahaya' => $hitung->get('danger', 0),
            'jumlahPerluDitangani' => count($sisi) - $hitung->get('safe', 0),
            'tanggal' => now()->locale('id')->translatedFormat('j M Y · H.i').' WIB',
            'grafikKelembapan' => $this->grafikKelembapan($lahan, $sensorId),
            'grafikPh' => $this->grafikPh($lahan, $sensorId),
            'riwayatPh' => PhManual::where('lahan_id', $lahan->id)->latest('waktu_ukur')->limit(10)->get(),
            'sisiOpsi' => self::SISI,
        ];
    }

    /** Kondisi tiap sisi tanpa grafik/riwayat. Dipakai untuk peringatan dan rekomendasi. */
    public function kondisiSisi(Lahan $lahan): array
    {
        $hasil = [];

        foreach (self::SISI as $kunci => $label) {
            $deviceId = config("sawah.sisi.$kunci");
            $sensor = $deviceId ? $lahan->sensor()->where('device_id', $deviceId)->first() : null;
            $hasil[$kunci] = $this->bangunSisi($lahan, $kunci, $label, $sensor);
        }

        return array_values($hasil);
    }

    private function bangunSisi(Lahan $lahan, string $kunci, string $label, ?Sensor $sensor): array
    {
        $terakhir = $sensor
            ? $lahan->dataSensor()->where('sensor_id', $sensor->id)->latest('waktu')->first()
            : null;

        // Aturan offline sama dengan Beranda (DashboardService).
        $online = $terakhir !== null
            && $terakhir->waktu->gte(now()->subMinutes((int) config('sawah.offline_after_minutes')));

        $lembap = $terakhir?->kelembapan;
        $manual = PhManual::where('lahan_id', $lahan->id)->where('sisi', $kunci)->latest('waktu_ukur')->first();
        $phSensor = $sensor
            ? $lahan->dataSensor()->where('sensor_id', $sensor->id)->where('ph', '>', 0)->where('ph', '<', 14)->latest('waktu')->first()
            : null;

        // pH manual (alat tusuk) didahulukan bila diukur dalam 24 jam terakhir.
        // Jika tidak ada, pakai pH dari sensor ESP32 seperti di Beranda.
        $manualSegar = $manual !== null && $manual->waktu_ukur->gte(now()->subDay());
        if ($phSensor !== null && ! $manualSegar) {
            $nilaiPh = (float) $phSensor->ph;
            $phInfo = 'Sensor · '.$phSensor->waktu->format('d/m H.i');
        } elseif ($manual !== null) {
            $nilaiPh = (float) $manual->ph;
            $phInfo = 'Diukur manual · '.$manual->waktu_ukur->format('d/m H.i');
        } else {
            $nilaiPh = null;
            $phInfo = 'Belum ada data pH';
        }

        $amanL = config('sawah.sensors.kelembapan.safe');
        $amanP = config('sawah.sensors.ph.safe');

        // 0 = aman, 1 = perhatian, 2 = bahaya, null = belum ada data
        $levelL = $lembap === null ? null
            : ($lembap < $amanL['min'] - 20 ? 2 : ($lembap < $amanL['min'] || $lembap > $amanL['max'] ? 1 : 0));
        $levelP = $nilaiPh === null ? null
            : ($nilaiPh < $amanP['min'] - 0.5 || $nilaiPh > $amanP['max'] + 0.5 ? 2
                : ($nilaiPh < $amanP['min'] || $nilaiPh > $amanP['max'] ? 1 : 0));

        $level = $online ? max($levelL ?? 0, $levelP ?? 0) : 2;
        $status = ['safe', 'warning', 'danger'][$level];

        $masalah = [];
        $saran = [];

        if (! $online) {
            $saran[] = $sensor ? 'Periksa sensor dan kondisi lahan.' : 'Daftarkan sensor ESP32 sisi ini di tabel sensor.';
        }
        if ($lembap !== null && $lembap < $amanL['min']) {
            $masalah[] = $lembap < $amanL['min'] - 20 ? 'Tanah sangat kering' : 'Tanah mulai kering';
            $saran[] = 'Periksa aliran air dan atur pengairan.';
        } elseif ($lembap !== null && $lembap > $amanL['max']) {
            $masalah[] = 'Tanah terlalu basah';
            $saran[] = 'Periksa genangan dan saluran air.';
        }
        if ($nilaiPh !== null && $nilaiPh < $amanP['min']) {
            $masalah[] = $nilaiPh < $amanP['min'] - 0.5 ? 'pH terlalu asam' : 'pH mulai asam';
            $saran[] = 'Periksa kondisi keasaman tanah.';
        } elseif ($nilaiPh !== null && $nilaiPh > $amanP['max']) {
            $masalah[] = 'pH cenderung basa';
            $saran[] = 'Periksa ulang pH di beberapa titik petak.';
        }
        if ($nilaiPh === null) {
            $saran[] = 'Catat pH tanah dengan alat tusuk.';
        }

        if ($masalah) {
            $keterangan = implode(', ', $masalah);
        } elseif (! $online) {
            $keterangan = $sensor ? 'Sensor terputus' : 'Sensor belum terdaftar';
        } else {
            $keterangan = 'Kondisi ideal';
            array_unshift($saran, 'Pertahankan kondisi tanah.');
        }

        $jam = $terakhir ? $terakhir->waktu->format('H.i') : null;

        return [
            'kunci' => $kunci,
            'nama' => $label,
            'nilai_kelembapan' => $lembap !== null ? (float) $lembap : null,
            // ADC 4095 = probe tanah tidak merasakan apa pun (di udara/terlepas), bukan tanah kering.
            'tidak_terbaca' => $terakhir !== null && $terakhir->adc_tanah !== null && (int) $terakhir->adc_tanah >= 4095,
            'nilai_ph' => $nilaiPh,
            'kelembapan_teks' => $lembap !== null ? $this->angka($lembap, 0).'%' : '–',
            'ph_teks' => $nilaiPh !== null ? $this->angka($nilaiPh, 1) : '–',
            'ph_info' => $phInfo,
            'status' => $status,
            'level' => $level,
            'label_status' => self::LABEL_STATUS[$status],
            'keterangan' => $keterangan,
            'rekomendasi' => implode(' ', $saran),
            'sensor_status' => $online ? 'Online · '.$jam : ($jam ? 'Terputus · '.$jam : 'Belum ada data'),
            'sensor_id' => $sensor?->device_id ?? config("sawah.sisi.$kunci"),
            'waktu' => $jam ? $jam.' WIB'.($online ? '' : ' (terakhir)') : 'belum ada data',
            'online' => $online,
        ];
    }

    private function prioritas(array $sisi): array
    {
        return collect($sisi)
            ->where('level', '>', 0)
            ->sortByDesc('level')
            ->values()
            ->map(fn (array $s) => [
                'judul' => ($s['level'] === 2 ? 'Periksa ' : 'Tinjau kondisi ').strtolower($s['nama']).($s['level'] === 2 ? ' segera' : ''),
                'deskripsi' => $s['online'] ? $s['keterangan'].'.' : 'Sensor terputus. Periksa kondisi sensor dan lahan.',
                'status' => $s['status'],
            ])
            ->all();
    }

    private function grafikKelembapan(Lahan $lahan, array $sensorId): array
    {
        $seri = [];

        foreach (self::SISI as $kunci => $label) {
            $seri[$kunci] = $sensorId[$kunci]
                ? $lahan->dataSensor()->where('sensor_id', $sensorId[$kunci])->latest('waktu')->limit(60)->get()
                    ->reverse()->map(fn ($r) => [$r->waktu->timestamp, (float) $r->kelembapan])->values()->all()
                : [];
        }

        return $this->buatGrafik($seri, 20, 100, 'H.i');
    }

    private function grafikPh(Lahan $lahan, array $sensorId): array
    {
        $seri = [];

        foreach (self::SISI as $kunci => $label) {
            $manual = PhManual::where('lahan_id', $lahan->id)->where('sisi', $kunci)
                ->latest('waktu_ukur')->limit(20)->get()
                ->map(fn ($r) => [$r->waktu_ukur->timestamp, (float) $r->ph])
                ->toBase(); // koleksi Eloquent kosong tetap bertipe Eloquent; paksa jadi koleksi biasa

            $sensor = $sensorId[$kunci]
                ? $lahan->dataSensor()->where('sensor_id', $sensorId[$kunci])->where('ph', '>', 0)->where('ph', '<', 14)
                    ->latest('waktu')->limit(30)->get()
                    ->map(fn ($r) => [$r->waktu->timestamp, (float) $r->ph])
                    ->toBase()
                : collect();

            $seri[$kunci] = $manual->merge($sensor)->sortBy(fn ($p) => $p[0])->values()->all();
        }

        return $this->buatGrafik($seri, 4, 8, 'd/m H.i');
    }

    /**
     * Ubah deret [timestamp, nilai] per sisi menjadi titik SVG (viewBox 500x190,
     * area plot x 40–480, y 20–160) sesuai kerangka grafik di view.
     */
    private function buatGrafik(array $seri, float $yMin, float $yMaks, string $formatLabel): array
    {
        $semua = collect($seri)->flatten(1);

        if ($semua->isEmpty()) {
            return ['ada' => false];
        }

        $t0 = $semua->min(fn ($p) => $p[0]);
        $t1 = $semua->max(fn ($p) => $p[0]);
        $rentang = max(1, $t1 - $t0);

        $garis = [];
        foreach ($seri as $kunci => $titikAsli) {
            $titik = array_map(fn ($p) => [
                round(40 + ($p[0] - $t0) / $rentang * 440, 1),
                round(160 - (max($yMin, min($yMaks, $p[1])) - $yMin) / ($yMaks - $yMin) * 140, 1),
            ], $titikAsli);

            $garis[$kunci] = [
                'points' => implode(' ', array_map(fn ($t) => $t[0].','.$t[1], $titik)),
                'titik' => $titik,
            ];
        }

        $sumbu = [];
        for ($i = 0; $i < 5; $i++) {
            $sumbu[] = [
                'x' => 40 + $i * 110,
                'label' => Carbon::createFromTimestamp((int) ($t0 + $rentang * $i / 4))->format($formatLabel),
            ];
        }

        $awal = Carbon::createFromTimestamp($t0);
        $akhir = Carbon::createFromTimestamp($t1);

        return [
            'ada' => true,
            'garis' => $garis,
            'sumbu' => $sumbu,
            'periode' => $awal->format('d/m/Y H.i').' – '.$akhir->format('d/m/Y H.i').' WIB',
        ];
    }
}