<?php

namespace App\Http\Controllers;

use App\Services\HalamanTanahService;
use App\Services\PeringatanTanahService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeringatanController extends Controller
{
    public function __invoke(Request $request, HalamanTanahService $tanah, PeringatanTanahService $peringatan): JsonResponse
    {
        $lahan = $tanah->lahanTerpilih($request->integer('lahan'));
        $daftar = $lahan ? $peringatan->untukLahan($lahan) : [];

        if ($lahan) {
            $peringatan->catat($lahan, $daftar);
        }

        return response()
            ->json([
                'peringatan' => $daftar,
                'interval_detik' => (int) config('sawah.peringatan.interval_detik', 60),
                'cooldown_menit' => (int) config('sawah.peringatan.cooldown_menit', 30),
            ])
            ->header('Cache-Control', 'no-store');
    }
}