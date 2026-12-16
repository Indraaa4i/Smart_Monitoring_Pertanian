<?php

namespace App\Http\Controllers;

use App\Models\PhManual;
use App\Services\HalamanTanahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KondisiTanahController extends Controller
{
    public function __invoke(Request $request, HalamanTanahService $layanan): View
    {
        $lahan = $layanan->lahanTerpilih($request->integer('lahan'));

        abort_if($lahan === null, 404, 'Lahan belum terdaftar.');

        return view('pages.kondisi-tanah', [
            // Variabel untuk topbar.
            'lahan'       => $lahan,
            'daftarLahan' => $layanan->daftarLahan(),
            'phase'       => $layanan->phase($lahan),

            // Dua sisi (ESP32 + pH manual), prioritas, ringkasan, dan grafik.
            ...$layanan->dataSisi($lahan),
        ]);
    }

    /** Simpan hasil ukur pH manual (alat tusuk). */
    public function simpanPh(Request $request, HalamanTanahService $layanan): RedirectResponse
    {
        // Terima penulisan Indonesia: "6,4".
        if ($request->filled('ph')) {
            $request->merge(['ph' => str_replace(',', '.', (string) $request->input('ph'))]);
        }

        $data = $request->validate([
            'sisi'       => ['required', Rule::in(array_keys(HalamanTanahService::SISI))],
            'ph'         => ['required', 'numeric', 'between:0,14'],
            'waktu_ukur' => ['nullable', 'date', 'before_or_equal:now'],
            'catatan'    => ['nullable', 'string', 'max:255'],
        ], [
            'ph.required'  => 'Isi nilai pH hasil pengukuran.',
            'ph.numeric'   => 'Nilai pH harus berupa angka, misalnya 6,4.',
            'ph.between'   => 'Nilai pH harus antara 0 dan 14.',
            'waktu_ukur.before_or_equal' => 'Waktu ukur tidak boleh lebih dari sekarang.',
        ]);

        $lahan = $layanan->lahanTerpilih($request->integer('lahan'));

        abort_if($lahan === null, 404, 'Lahan belum terdaftar.');

        PhManual::create([
            'lahan_id'   => $lahan->id,
            'sisi'       => $data['sisi'],
            'ph'         => $data['ph'],
            'waktu_ukur' => $data['waktu_ukur'] ?? now(),
            'catatan'    => $data['catatan'] ?? null,
        ]);

        return redirect()
            ->route('kondisi-tanah', ['lahan' => $lahan->id])
            ->withFragment('ph-manual')
            ->with('success', 'pH '.strtolower(HalamanTanahService::SISI[$data['sisi']]).' tersimpan.');
    }
}