@extends('layouts.app')

@section('title', 'Rekomendasi')

@php
    if (! $adaData) {
        [$statusUmum, $labelUmum] = ['offline', 'Belum ada data'];
    } elseif (count($peringatan) > 0) {
        [$statusUmum, $labelUmum] = ['waspada', 'Perlu dicek'];
    } else {
        [$statusUmum, $labelUmum] = ['aman', 'Aman'];
    }

    $labelStatus = ['lembab' => 'Terlalu lembab', 'kering' => 'Kering', 'asam' => 'Asam', 'basa' => 'Basa', 'normal' => 'Normal'];
@endphp

@section('content')
    <div class="page-stack">
        <section class="page-hero">
            <h1 class="page-hero__title">Rekomendasi</h1>
            <p class="page-hero__sub">Saran sederhana untuk merawat sawah hari ini.</p>
        </section>

        <p class="page-note">Saran dibuat dari pembacaan sensor dan batas contoh. Batas aman perlu disesuaikan dengan lahan dan arahan penyuluh.</p>

        <div class="saran-grid">
            <article class="panel saran-card">
                <header class="saran-card__head">
                    <h2 class="panel__title panel__title--icon">
                        <x-icon name="clipboard-check" :size="20" />
                        Saran saat ini
                    </h2>
                    <x-status-pill :status="$statusUmum" :label="$labelUmum" />
                </header>

                <div class="chip-row">
                    @foreach ($kondisi as $s)
                        <span @class(['chip', 'chip--offline' => ! $s['online'], 'chip--aman' => $s['online'] && $s['status'] === 'safe', 'chip--waspada' => $s['online'] && $s['status'] !== 'safe'])>
                            <x-icon name="droplet" :size="16" />
                            {{ $s['nama'] }}:
                            {{ $s['online'] ? $s['kelembapan_teks'].' · pH '.$s['ph_teks'] : 'sensor terputus' }}
                        </span>
                    @endforeach
                </div>

                @if (count($peringatan) > 0)
                    @foreach ($peringatan as $p)
                        <section class="saran-alert saran-alert--{{ $p['level'] }}">
                            <h3 class="saran-alert__title">{{ $p['judul'] }}</h3>
                            <p class="saran-alert__pesan">{{ $p['pesan'] }}</p>
                            <p class="saran-card__text">{{ $p['ringkas'] }}</p>

                            <ol class="step-list saran-alert__steps">
                                @foreach ($p['langkah'] as $i => $langkah)
                                    <li class="step-list__item">
                                        <span class="step-list__no">{{ $i + 1 }}</span>
                                        <div>
                                            <p class="step-list__title">{{ $langkah['judul'] }}</p>
                                            <p class="step-list__text">{{ $langkah['teks'] }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>

                            @if ($p['catatan'])
                                <p class="saran-card__meta"><x-icon name="info" :size="14" /> {{ $p['catatan'] }}</p>
                            @endif
                        </section>
                    @endforeach
                @elseif ($adaData)
                    <h3 class="saran-card__title">Kondisi tanah sesuai batas</h3>
                    <p class="saran-card__text">Kelembapan dan pH berada dalam batas. Pertahankan kondisi tanah dan tetap periksa sawah secara langsung.</p>
                @else
                    <h3 class="saran-card__title">Saran belum dapat dibuat</h3>
                    <p class="saran-card__text">Tidak apa-apa, Pak Tani. Sambungkan sensor agar kondisi tanah bisa dibaca.</p>

                    <div class="saran-card__steps">
                        <h4 class="saran-card__steps-title">Dua langkah yang bisa dilakukan</h4>
                        <ol class="step-list">
                            <li class="step-list__item">
                                <span class="step-list__no">1</span>
                                <div>
                                    <p class="step-list__title">Periksa daya sensor</p>
                                    <p class="step-list__text">Pastikan baterai terisi dan sensor menyala.</p>
                                </div>
                            </li>
                            <li class="step-list__item">
                                <span class="step-list__no">2</span>
                                <div>
                                    <p class="step-list__title">Periksa sambungan</p>
                                    <p class="step-list__text">Pasang ulang sambungan, lalu tunggu pembacaan.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                @endif

                <p class="saran-card__meta">
                    <x-icon name="clock" :size="14" />
                    Diperbarui: {{ now()->format('H.i') }} WIB
                </p>
            </article>

            <aside class="panel cuaca-card">
                <header class="cuaca-card__head">
                    <h2 class="panel__title">Cuaca pendukung</h2>
                    <x-icon name="cloud-rain" :size="22" />
                </header>
                <p class="cuaca-card__source">Sumber: BMKG</p>
                <h3 class="cuaca-card__title">Cuaca belum tersedia</h3>
                <p class="cuaca-card__text">Coba lihat prakiraan BMKG kembali nanti.</p>
            </aside>
        </div>

        <section class="panel">
            <div class="panel__row">
                <h2 class="panel__title">Riwayat rekomendasi</h2>
            </div>

            @if ($riwayat->isEmpty())
                <div class="empty-state">
                    <x-icon name="clipboard-check" :size="24" />
                    <h3 class="empty-state__title">Belum ada rekomendasi</h3>
                    <p class="empty-state__text">Rekomendasi akan tercatat di sini saat tanah terlalu lembab atau kering, atau pH di luar batas.</p>
                </div>
            @else
                <div style="overflow-x:auto">
                    <table class="soil-ph-list">
                        <thead>
                            <tr><th>Waktu</th><th>Kelembapan</th><th>pH</th><th>Saran</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayat as $r)
                                <tr>
                                    <td>{{ $r->created_at->format('d/m/Y H.i') }}</td>
                                    <td>{{ $labelStatus[$r->status_kelembapan] ?? $r->status_kelembapan }}</td>
                                    <td>{{ $labelStatus[$r->status_ph] ?? $r->status_ph }}</td>
                                    <td>{{ $r->rekomendasi_pengairan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="callout">
            <x-icon name="info" :size="20" />
            <div>
                <p class="callout__title">Saran bukan perintah</p>
                <p class="callout__text">Keputusan tetap di tangan petani. Tidak ada kendali irigasi otomatis.</p>
            </div>
        </section>
    </div>
@endsection