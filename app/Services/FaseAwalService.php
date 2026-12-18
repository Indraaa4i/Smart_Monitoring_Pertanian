<?php

namespace App\Services;

use App\Models\Lahan;

/**
 * Status "Fase awal tanam" (15 hari) per lahan, dihitung dari lahan.tanggal_tanam.
 *
 * Status:
 *  - belum_mulai : tanggal tanam masih di depan
 *  - berjalan    : hari ke-1 sampai sebelum hari terakhir
 *  - siap        : sudah mencapai hari terakhir (atau lewat), menunggu petani menandai selesai
 *  - selesai     : sudah ditandai selesai (lahan.fase_awal_selesai_pada)
 */
class FaseAwalService
{
    public function status(Lahan $lahan): ?array
    {
        if ($lahan->tanggal_tanam === null) {
            return null;
        }

        $fase = config('sawah.phases.0');
        $total = (int) $fase['days'];
        $label = $fase['label'];

        // Hari tanam = hari ke-1. Selisih bertanda: negatif bila tanggal tanam di masa depan.
        $selisih = (int) $lahan->tanggal_tanam->copy()->startOfDay()->diffInDays(today(), false);
        $hari = $selisih + 1;
        $selesaiPada = $lahan->fase_awal_selesai_pada;

        if ($hari < 1) {
            $status = 'belum_mulai';
        } elseif ($selesaiPada !== null) {
            $status = 'selesai';
        } elseif ($hari >= $total) {
            $status = 'siap';
        } else {
            $status = 'berjalan';
        }

        $hariTampil = min(max($hari, 1), $total);
        $lewat = max(0, $hari - $total);
        $mulaiDalam = max(0, 1 - $hari);

        [$judul, $tip, $pill] = match ($status) {
            'belum_mulai' => [
                'Tanam dimulai '.$lahan->tanggal_tanam->locale('id')->translatedFormat('j F Y'),
                "Fase awal tanam dimulai dalam {$mulaiDalam} hari. Siapkan petak sebelum tanam.",
                "Mulai tanam dalam {$mulaiDalam} hari",
            ],
            'berjalan' => [
                "Hari ke-{$hariTampil} dari {$total}",
                $fase['tip'],
                "Hari ke-{$hariTampil} dari {$total} · {$label}",
            ],
            'siap' => [
                "Hari ke-{$total} dari {$total}",
                $lewat === 0
                    ? 'Hari terakhir fase awal tanam. Bila petak sudah baik, tandai fase ini selesai.'
                    : "Fase awal tanam sudah lewat {$lewat} hari dari batas. Tandai selesai bila petak sudah siap ke tahap berikutnya.",
                "Hari ke-{$total} dari {$total} · Siap diselesaikan",
            ],
            'selesai' => [
                $label.' selesai',
                'Selesai pada '.$selesaiPada->locale('id')->translatedFormat('j F Y').'. Lanjutkan ke tahap berikutnya di halaman Fase Tanam.',
                $label.' · Selesai',
            ],
        };

        return [
            // Kunci lama (dipakai komponen lain)
            'label' => $label,
            'tip' => $tip,
            'day' => $hariTampil,
            'total' => $total,
            // Kunci baru
            'status' => $status,
            'headline' => $judul,
            'pill' => $pill,
            'bisa_selesai' => $status === 'siap',
            'hari_lewat' => $lewat,
            'lahan_id' => $lahan->id,
        ];
    }

    /** Tandai fase awal selesai. Hanya berhasil bila statusnya "siap". */
    public function selesaikan(Lahan $lahan): bool
    {
        $status = $this->status($lahan);

        if ($status === null || ! $status['bisa_selesai']) {
            return false;
        }

        $lahan->forceFill(['fase_awal_selesai_pada' => today()])->save();

        return true;
    }
}