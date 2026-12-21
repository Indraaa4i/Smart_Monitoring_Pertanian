<?php

namespace App\Http\Controllers;

use App\Services\HalamanTanahService;
use App\Services\PeringatanTanahService;
use App\Services\RekomendasiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekomendasiController extends Controller
{
    public function __invoke(
        Request $request,
        HalamanTanahService $layanan,
        RekomendasiService $rekomendasi,
        PeringatanTanahService $peringatan,
    ): View {
        $lahan = $layanan->lahanTerpilih($request->integer('lahan'));

        abort_if($lahan === null, 404, 'Lahan belum terdaftar.');

        $data = $rekomendasi->susun($lahan);

        // Catat ke riwayat bila isi rekomendasinya berubah.
        $peringatan->catat($lahan, $data['peringatan']);

        return view('pages.rekomendasi', [
            // Variabel untuk topbar.
            'lahan'       => $lahan,
            'daftarLahan' => $layanan->daftarLahan(),
            'phase'       => $data['fase'],

            ...$data,
            'riwayat'     => $lahan->rekomendasi()->latest('id')->limit(10)->get(),
        ]);
    }
}