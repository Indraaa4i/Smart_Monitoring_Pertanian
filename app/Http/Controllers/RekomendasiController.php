<?php

namespace App\Http\Controllers;

use App\Services\HalamanTanahService;
use App\Services\PeringatanTanahService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekomendasiController extends Controller
{
    public function __invoke(Request $request, HalamanTanahService $layanan, PeringatanTanahService $peringatan): View
    {
        $lahan = $layanan->lahanTerpilih($request->integer('lahan'));

        abort_if($lahan === null, 404, 'Lahan belum terdaftar.');

        $kondisi = $layanan->kondisiSisi($lahan);
        $daftar = $peringatan->dariKondisi($lahan, $kondisi);
        $peringatan->catat($lahan, $daftar);

        return view('pages.rekomendasi', [
            // Variabel untuk topbar.
            'lahan'       => $lahan,
            'daftarLahan' => $layanan->daftarLahan(),
            'phase'       => $layanan->phase($lahan),

            'parameter'   => $layanan->parameterOffline(),
            'tanggal'     => $layanan->tanggalPanjang(),

            // Saran dari kondisi terbaru + riwayatnya.
            'kondisi'     => $kondisi,
            'peringatan'  => $daftar,
            'adaData'     => collect($kondisi)->contains('online', true),
            'riwayat'     => $lahan->rekomendasi()->latest('id')->limit(10)->get(),
        ]);
    }
}