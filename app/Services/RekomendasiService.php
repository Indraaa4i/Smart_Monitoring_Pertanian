<?php

namespace App\Services;

use App\Models\Lahan;

/**
 * Menyusun rekomendasi per sisi (barat/timur) dari data sensor, pH, cuaca BMKG, dan fase tanam,
 * serta data peta (petak sisi barat dan timur) untuk halaman Rekomendasi.
 */
class RekomendasiService
{
    public function __construct(
        private HalamanTanahService $tanah,
        private PeringatanTanahService $peringatan,
        private WeatherService $cuaca,
        private FaseAwalService $fase,
    ) {
    }

    public function susun(Lahan $lahan): array
    {
        $kondisi = $this->tanah->kondisiSisi($lahan);
        $peringatan = $this->peringatan->dariKondisi($lahan, $kondisi);
        $cuaca = $this->cuaca->forLahan($lahan);
        $fase = $this->fase->status($lahan);

        $sisi = [];
        foreach ($kondisi as $k) {
            $sisi[] = $this->bangunSisi($k, $peringatan, $cuaca);
        }

        $total = count($sisi);
        $perlu = count(array_filter($sisi, fn ($s) => $s['status'] !== 'safe'));

        return [
            'sisi' => $sisi,
            'peringatan' => $peringatan,
            'cuaca' => $cuaca,
            'fase' => $fase,
            'ringkas' => [
                'total' => $total,
                'perlu' => $perlu,
                'teks' => $perlu > 0 ? "{$perlu} dari {$total} sisi perlu perhatian" : 'Semua sisi dalam batas aman',
            ],
            'ada_data' => collect($sisi)->contains('online', true),
            'peta' => $this->bangunPeta($lahan, $sisi),
        ];
    }

    private function bangunSisi(array $k, array $peringatan, ?array $cuaca): array
    {
        $alert = array_values(array_filter($peringatan, fn ($p) => str_ends_with($p['id'], '-'.$k['kunci'])));
        $tindakan = [];

        $tambah = function (string $id, string $judul, string $teks, string $level) use (&$tindakan, $k) {
            $tindakan[] = ['id' => $id.'-'.$k['kunci'], 'judul' => $judul, 'teks' => $teks, 'level' => $level];
        };

        if (! $k['online']) {
            $tambah('sensor', 'Periksa sensor dan koneksi',
                $k['waktu'] === 'belum ada data'
                    ? 'Sensor sisi ini belum mengirim data. Pastikan ESP32 menyala, tersambung WiFi, dan terdaftar.'
                    : 'Sensor berhenti mengirim data. Periksa daya, WiFi, dan kabel sensor di lokasi.',
                'danger');
        }

        foreach ($alert as $a) {
            if ($langkahCuaca = $this->langkahCuaca($a['tipe'], $cuaca)) {
                $tambah('cuaca-'.$a['tipe'], $langkahCuaca[0], $langkahCuaca[1], $a['level']);
            }

            foreach (array_slice($a['langkah'], 0, 3) as $i => $l) {
                $tambah($a['tipe'].'-'.$i, $l['judul'], $l['teks'], $a['level']);
            }
        }

        if ($k['online'] && $k['nilai_ph'] === null) {
            $tambah('ph', 'Catat pH tanah', 'Ukur dengan alat tusuk, lalu catat di halaman Kondisi Tanah.', 'info');
        }

        if ($k['online'] && $alert === []) {
            $tambah('jaga', 'Pertahankan kondisi tanah',
                ($cuaca['akan_hujan'] ?? false)
                    ? 'Kondisi sesuai batas. Hujan diperkirakan, jadi tidak perlu menambah air.'
                    : 'Kelembapan dan pH sesuai batas. Periksa lagi nanti.',
                'safe');
        }

        $judulMasalah = array_map(fn ($a) => mb_strtolower(explode(' · ', $a['judul'])[0]), $alert);

        return [
            'kunci' => $k['kunci'],
            'nama' => $k['nama'],
            'status' => $k['status'],
            'label' => $k['label_status'],
            'online' => $k['online'],
            'kelembapan_teks' => $k['kelembapan_teks'],
            'ph_teks' => $k['ph_teks'],
            'ph_info' => $k['ph_info'],
            'sensor_status' => $k['sensor_status'],
            'waktu' => $k['waktu'],
            'nilai_ph' => $k['nilai_ph'],
            'judul_utama' => $tindakan[0]['judul'] ?? 'Belum ada saran',
            'ringkas' => ! $k['online']
                ? ($k['waktu'] === 'belum ada data' ? 'Sensor belum terdaftar atau belum mengirim data' : 'Sensor terputus')
                : ($judulMasalah ? ucfirst(implode(', ', $judulMasalah)) : 'Kondisi sesuai batas'),
            'tindakan' => $tindakan,
        ];
    }

    /** Saran tambahan yang bergantung pada prakiraan cuaca. @return array{0:string,1:string}|null */
    private function langkahCuaca(string $tipe, ?array $cuaca): ?array
    {
        if ($cuaca === null) {
            return null;
        }

        $hujan = $cuaca['akan_hujan'] ?? false;

        return match ($tipe) {
            'lembab' => $hujan
                ? ['Hujan diperkirakan, jangan tambah air', 'Prakiraan BMKG: '.$cuaca['rain'].'. Pastikan saluran pembuangan lancar sebelum hujan.']
                : null,
            'kering' => $hujan
                ? ['Tunda pengairan dulu', 'Prakiraan BMKG: '.$cuaca['rain'].'. Periksa lagi kelembapan setelah hujan.']
                : ['Pertimbangkan mengairi hari ini', 'Tidak ada hujan diperkirakan hari ini, jadi tanah tidak terbantu hujan.'],
            default => null,
        };
    }

    /**
     * Membaca koordinat dalam bentuk desimal (-6.4735) maupun derajat-menit-detik
     * (6°28'24.6"S, 108°19'16.6"E). Huruf S atau W, atau tanda minus, berarti negatif.
     */
    private function koordinat(mixed $nilai, float $bawaan): float
    {
        if (is_numeric($nilai)) {
            return (float) $nilai;
        }

        $teks = strtoupper(trim((string) $nilai));
        preg_match_all('/\d+(?:[.,]\d+)?/', $teks, $cocok);
        $angka = array_map(fn ($x) => (float) str_replace(',', '.', $x), $cocok[0]);

        if ($angka === []) {
            return $bawaan;
        }

        $hasil = $angka[0] + ($angka[1] ?? 0) / 60 + ($angka[2] ?? 0) / 3600;
        $negatif = str_starts_with($teks, '-') || str_contains($teks, 'S') || str_contains($teks, 'W');

        return $negatif ? -$hasil : $hasil;
    }

    private function bangunPeta(Lahan $lahan, array $sisi): array
    {
        $cfg = config('sawah.peta');
        $lat = $this->koordinat($cfg['pusat'][0] ?? null, -6.4030);
        $lng = $this->koordinat($cfg['pusat'][1] ?? null, 108.2700);

        // Koordinat di luar Indonesia hampir pasti salah ketik (mis. lupa tanda minus pada lintang selatan).
        $catatanKoordinat = null;
        if ($lat < -11.1 || $lat > 6.1 || $lng < 94.9 || $lng > 141.1) {
            $catatanKoordinat = "Koordinat di .env ({$lat}, {$lng}) berada di luar Indonesia, jadi peta memakai titik perkiraan. "
                .'Periksa SAWAH_PETA_LAT dan SAWAH_PETA_LNG. Lintang selatan diawali tanda minus, misalnya -6.40.';
            [$lat, $lng] = [-6.4030, 108.2700];
        }

        // Luas dianggap hektar; dibatasi agar petak tetap terlihat wajar di peta.
        $luasM2 = max(0.1, min(20, (float) ($lahan->luas_lahan ?: 1))) * 10000;
        $lebar = sqrt($luasM2 * 2);   // timur-barat
        $tinggi = $luasM2 / $lebar;   // utara-selatan
        $celah = 4;                   // meter, pemisah antar sisi

        $mLat = 111320.0;
        $mLng = 111320.0 * cos(deg2rad($lat));
        $titik = fn (float $x, float $y) => [round($lat + $y / $mLat, 6), round($lng + $x / $mLng, 6)];

        $otomatis = [
            'barat' => [$titik(-$lebar / 2, $tinggi / 2), $titik(-$celah / 2, $tinggi / 2), $titik(-$celah / 2, -$tinggi / 2), $titik(-$lebar / 2, -$tinggi / 2)],
            'timur' => [$titik($celah / 2, $tinggi / 2), $titik($lebar / 2, $tinggi / 2), $titik($lebar / 2, -$tinggi / 2), $titik($celah / 2, -$tinggi / 2)],
        ];

        $daftar = [];
        foreach ($sisi as $s) {
            $buatan = $cfg['poligon'][$s['kunci']] ?? null;
            $koordinat = (is_array($buatan) && count($buatan) >= 3) ? $buatan : $otomatis[$s['kunci']];

            $daftar[] = [
                'kunci' => $s['kunci'],
                'nama' => $s['nama'],
                'status' => $s['status'],
                'label' => $s['label'],
                'koordinat' => $koordinat,
                'kelembapan' => $s['kelembapan_teks'],
                'ph' => $s['ph_teks'],
                'sensor' => $s['sensor_status'],
                'judul' => $s['judul_utama'],
                'ringkas' => $s['ringkas'],
                'langkah' => array_map(
                    fn ($t) => ['judul' => $t['judul'], 'teks' => $t['teks']],
                    array_slice($s['tindakan'], 0, 3)
                ),
            ];
        }

        return [
            'lahan' => $lahan->nama_lahan,
            'pusat' => [$lat, $lng],
            'zoom' => (int) $cfg['zoom'],
            'catatan_koordinat' => $catatanKoordinat,
            'sisi' => $daftar,
        ];
    }
}