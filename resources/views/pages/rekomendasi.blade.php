@extends('layouts.app')

@section('title', 'Rekomendasi')

@php
    $kelas = ['safe' => 'aman', 'warning' => 'perhatian', 'danger' => 'bahaya'];
    $labelStatus = ['lembab' => 'Terlalu lembab', 'kering' => 'Kering', 'asam' => 'Asam', 'basa' => 'Basa', 'normal' => 'Normal'];
@endphp

@section('content')
    @vite(['resources/css/rekomendasi.css', 'resources/js/rekomendasi.js'])

    <div class="page-stack rk" data-lahan-id="{{ $lahan->id }}">

        <section class="page-hero rk-hero">
            <div>
                <h1 class="page-hero__title">Rekomendasi</h1>
                <p class="page-hero__sub">Saran tindakan untuk sisi barat dan sisi timur, dari data sensor, pH, cuaca, dan tahap tanam.</p>
            </div>
            <span @class(['rk-ringkas', 'rk-ringkas--aman' => $ringkas['perlu'] === 0, 'rk-ringkas--perhatian' => $ringkas['perlu'] > 0])>
                {{ $ringkas['teks'] }}
            </span>
        </section>

        <div class="rk-utama">

            {{-- Kolom kiri: ringkasan per sisi, cuaca, tahap tanam --}}
            <div class="rk-kiri">
                @foreach ($sisi as $s)
                    <article class="card rk-sisi rk-sisi--{{ $kelas[$s['status']] }}">
                        <header class="rk-sisi__head">
                            <h2 class="rk-sisi__nama">{{ $s['nama'] }}</h2>
                            <span class="rk-badge rk-badge--{{ $kelas[$s['status']] }}">{{ $s['label'] }}</span>
                        </header>

                        <div class="rk-nilai">
                            <div>
                                <span class="rk-nilai__label">Kelembapan</span>
                                <strong class="rk-nilai__angka">{{ $s['kelembapan_teks'] }}</strong>
                            </div>
                            <div>
                                <span class="rk-nilai__label">pH tanah</span>
                                <strong class="rk-nilai__angka">{{ $s['ph_teks'] }}</strong>
                                <small class="rk-nilai__info">{{ $s['ph_info'] }}</small>
                            </div>
                        </div>

                        <div class="rk-utama-saran">
                            <span class="rk-nilai__label">Saran utama</span>
                            <p class="rk-utama-saran__judul">{{ $s['judul_utama'] }}</p>
                            <p class="rk-utama-saran__teks">{{ $s['ringkas'] }}</p>
                        </div>

                        <p class="rk-sensor">
                            <span @class(['rk-dot', 'is-online' => $s['online']])></span>
                            {{ $s['sensor_status'] }}
                        </p>
                    </article>
                @endforeach

                <x-weather-card :weather="$cuaca" />

                @if ($fase)
                    <article class="card rk-fase">
                        <p class="rk-nilai__label">Tahap tanam</p>
                        <h2 class="rk-fase__judul">{{ $fase['headline'] }}</h2>
                        <p class="muted">{{ $fase['tip'] }}</p>
                    </article>
                @endif
            </div>

            {{-- Kolom kanan: peta --}}
            <section class="card rk-peta-kartu" aria-labelledby="judul-peta">
                <header class="rk-peta-kartu__head">
                    <div>
                        <h2 class="card__title" id="judul-peta">Peta rekomendasi lahan</h2>
                        <p class="muted">{{ $peta['lahan'] }} · klik petak untuk melihat saran</p>
                    </div>
                    <button type="button" class="rk-tombol" data-peta-pusat>Pusatkan</button>
                </header>

                <div class="rk-peta">
                    <div class="rk-peta__ringkas" aria-live="polite">
                        {{ $ringkas['teks'] }}
                    </div>
                    <div id="peta-rekomendasi" class="rk-peta__kanvas"
                         data-peta="{{ json_encode($peta, JSON_UNESCAPED_UNICODE) }}"
                         role="img"
                         aria-label="Peta lahan dengan sisi barat dan sisi timur beserta statusnya"></div>
                    <p class="rk-peta__galat" hidden>Gambar peta tidak dapat dimuat. Periksa koneksi internet.</p>
                </div>

                <ul class="rk-legend">
                    <li><i class="rk-legend__kotak rk-legend__kotak--aman"></i> Aman</li>
                    <li><i class="rk-legend__kotak rk-legend__kotak--perhatian"></i> Perlu perhatian</li>
                    <li><i class="rk-legend__kotak rk-legend__kotak--bahaya"></i> Perlu ditangani</li>
                </ul>
                <p class="rk-catatan">Posisi dan ukuran petak pada peta adalah perkiraan dari titik pusat dan luas lahan. Atur koordinat sebenarnya di pengaturan situs.</p>
                @if (! empty($peta['catatan_koordinat']))
                    <p class="rk-catatan rk-catatan--galat" role="alert">{{ $peta['catatan_koordinat'] }}</p>
                @endif
            </section>
        </div>

        {{-- Rencana tindakan --}}
        <section class="card" aria-labelledby="judul-tindakan">
            <header class="card__head">
                <div>
                    <h2 class="card__title" id="judul-tindakan">Rencana tindakan hari ini</h2>
                    <p class="muted">Centang yang sudah dilakukan. Catatan ini hanya tersimpan di perangkat ini untuk hari ini.</p>
                </div>
            </header>

            <div class="rk-rencana">
                @foreach ($sisi as $s)
                    <div class="rk-rencana__kolom">
                        <div class="rk-rencana__head">
                            <h3>{{ $s['nama'] }}</h3>
                            <span class="muted" data-progres="{{ $s['kunci'] }}"></span>
                        </div>

                        <ul class="rk-daftar">
                            @forelse ($s['tindakan'] as $t)
                                <li @class(['rk-tindakan', 'rk-tindakan--'.$t['level']])>
                                    <label>
                                        <input type="checkbox" data-tindakan="{{ $t['id'] }}" data-sisi="{{ $s['kunci'] }}">
                                        <span>
                                            <strong>{{ $t['judul'] }}</strong>
                                            <small>{{ $t['teks'] }}</small>
                                        </span>
                                    </label>
                                </li>
                            @empty
                                <li class="muted">Belum ada tindakan untuk sisi ini.</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Riwayat --}}
        <section class="card">
            <header class="card__head">
                <div>
                    <h2 class="card__title">Riwayat rekomendasi</h2>
                    <p class="muted">Tercatat otomatis saat kondisi tanah berubah.</p>
                </div>
            </header>

            @if ($riwayat->isEmpty())
                <div class="empty-state">
                    <x-icon name="check-circle" :size="24" />
                    <h3 class="empty-state__title">Belum ada rekomendasi</h3>
                    <p class="empty-state__text">Rekomendasi tercatat di sini saat tanah terlalu lembab atau kering, atau pH di luar batas.</p>
                </div>
            @else
                <div class="rk-tabel-bungkus">
                    <table class="rk-tabel">
                        <thead>
                            <tr><th>Waktu</th><th>Kelembapan</th><th>pH</th><th>Saran</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayat as $r)
                                <tr>
                                    <td>{{ $r->created_at->format('d/m/Y H.i') }}</td>
                                    <td><span class="rk-badge rk-badge--{{ $r->status_kelembapan === 'normal' ? 'aman' : 'perhatian' }}">{{ $labelStatus[$r->status_kelembapan] ?? $r->status_kelembapan }}</span></td>
                                    <td><span class="rk-badge rk-badge--{{ $r->status_ph === 'normal' ? 'aman' : 'perhatian' }}">{{ $labelStatus[$r->status_ph] ?? $r->status_ph }}</span></td>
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
                <p class="callout__text">Keputusan tetap di tangan petani. Tidak ada kendali irigasi otomatis. Batas dan saran perlu disesuaikan dengan jenis tanaman, kondisi lahan, dan arahan penyuluh.</p>
            </div>
        </section>
    </div>
@endsection