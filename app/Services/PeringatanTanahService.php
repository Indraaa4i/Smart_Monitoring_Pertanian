<?php

namespace App\Services;

use App\Models\Lahan;
use App\Models\Rekomendasi;

/**
 * Peringatan tanah lembab/kering dan pH asam/basa per sisi, untuk notifikasi dan halaman Rekomendasi.
 * Batas dibaca dari config('sawah.sensors'); teks saran dari config('sawah.rekomendasi').
 * Hanya sisi dengan sensor online yang dinilai.
 */
class PeringatanTanahService
{
    public function __construct(private HalamanTanahService $tanah)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function untukLahan(Lahan $lahan): array
    {
        return $this->dariKondisi($lahan, $this->tanah->kondisiSisi($lahan));
    }

    /** Versi yang memakai kondisi sisi yang sudah dihitung (hindari query ganda). */
    public function dariKondisi(Lahan $lahan, array $kondisi): array
    {
        $kel = config('sawah.sensors.kelembapan.safe');
        $ph = config('sawah.sensors.ph.safe');
        $hasil = [];

        foreach ($kondisi as $s) {
            if (! $s['online']) {
                continue;
            }

            // Probe tanah tidak terbaca: jangan memberi peringatan kelembapan palsu.
            $l = $s['tidak_terbaca'] ? null : $s['nilai_kelembapan'];
            $p = $s['nilai_ph'];

            if ($l !== null && $l > $kel['max']) {
                $hasil[] = $this->buat($lahan, 'lembab', $s, $l > $kel['max'] + 15 ? 'danger' : 'warning',
                    'Kelembapan '.$this->angka($l, 0).'%, di atas batas '.$kel['min'].'–'.$kel['max'].'%.');
            } elseif ($l !== null && $l < $kel['min']) {
                $hasil[] = $this->buat($lahan, 'kering', $s, $l < $kel['min'] - 20 ? 'danger' : 'warning',
                    'Kelembapan '.$this->angka($l, 0).'%, di bawah batas '.$kel['min'].'–'.$kel['max'].'%.');
            }

            if ($p !== null && $p < $ph['min']) {
                $hasil[] = $this->buat($lahan, 'asam', $s, $p < $ph['min'] - 0.5 ? 'danger' : 'warning',
                    'pH '.$this->angka($p, 1).', di bawah batas '.$this->angka($ph['min'], 1).'–'.$this->angka($ph['max'], 1).'.');
            } elseif ($p !== null && $p > $ph['max']) {
                $hasil[] = $this->buat($lahan, 'basa', $s, $p > $ph['max'] + 0.5 ? 'danger' : 'warning',
                    'pH '.$this->angka($p, 1).', di atas batas '.$this->angka($ph['min'], 1).'–'.$this->angka($ph['max'], 1).'.');
            }
        }

        return $hasil;
    }

    /**
     * Simpan ke tabel rekomendasi bila isinya berbeda dari catatan terakhir,
     * supaya halaman Rekomendasi punya riwayat tanpa menumpuk baris yang sama.
     */
    public function catat(Lahan $lahan, array $peringatan): void
    {
        if ($peringatan === []) {
            return;
        }

        $koleksi = collect($peringatan);
        $statusL = $koleksi->first(fn ($p) => in_array($p['tipe'], ['lembab', 'kering'], true))['tipe'] ?? 'normal';
        $statusP = $koleksi->first(fn ($p) => in_array($p['tipe'], ['asam', 'basa'], true))['tipe'] ?? 'normal';
        $teks = $koleksi->map(fn ($p) => $p['judul'].': '.$p['pesan'])->implode(' ');

        $terakhir = $lahan->rekomendasi()->latest('id')->first();

        if ($terakhir
            && $terakhir->status_kelembapan === $statusL
            && $terakhir->status_ph === $statusP
            && $terakhir->rekomendasi_pengairan === $teks) {
            return;
        }

        Rekomendasi::create([
            'lahan_id' => $lahan->id,
            'status_kelembapan' => $statusL,
            'status_ph' => $statusP,
            'rekomendasi_pengairan' => $teks,
        ]);
    }

    private function buat(Lahan $lahan, string $tipe, array $sisi, string $level, string $pesan): array
    {
        $r = config("sawah.rekomendasi.$tipe");

        return [
            'id' => $tipe.'-'.$sisi['kunci'],
            'tipe' => $tipe,
            'level' => $level,
            'sisi' => $sisi['nama'],
            'judul' => $r['judul'].' · '.$sisi['nama'],
            'pesan' => $pesan,
            'ringkas' => $r['ringkas'],
            'langkah' => $r['langkah'],
            'catatan' => $r['catatan'] ?? null,
            'url' => route('rekomendasi', ['lahan' => $lahan->id]),
        ];
    }

    private function angka(float $nilai, int $desimal): string
    {
        return number_format($nilai, $desimal, ',', '.');
    }
}