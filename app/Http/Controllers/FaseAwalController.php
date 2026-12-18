<?php

namespace App\Http\Controllers;

use App\Models\Lahan;
use App\Services\FaseAwalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FaseAwalController extends Controller
{
    public function __invoke(Request $request, FaseAwalService $fase): RedirectResponse
    {
        $data = $request->validate(['lahan' => ['required', 'integer']]);

        // Lahan sudah dibatasi ke milik petani yang login (global scope di model Lahan).
        $lahan = Lahan::findOrFail($data['lahan']);

        if (! $fase->selesaikan($lahan)) {
            return back()->with('error', 'Fase awal tanam belum bisa diselesaikan. Tunggu sampai hari terakhir.');
        }

        return redirect()
            ->route('beranda', ['lahan' => $lahan->id])
            ->with('success', config('sawah.phases.0.label').' ditandai selesai.');
    }
}