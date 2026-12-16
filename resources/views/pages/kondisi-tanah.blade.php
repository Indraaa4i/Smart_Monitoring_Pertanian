@extends('layouts.app')

@section('title', 'Kondisi Tanah')

@section('content')
@php
    // Warna garis grafik per sisi (kelas CSS yang sudah ada di smart-sawah.css).
    $warnaGaris = ['barat' => 'safe', 'timur' => 'warning'];
@endphp
<div class="page-stack soil-dashboard">

    {{-- Header halaman --}}
    <section class="soil-heading">
        <div>
            <h1 class="page-hero__title">Kondisi Tanah</h1>
            <p class="page-hero__sub">
                Pantau setiap sisi sawah. Kenali masalah sebelum meluas.
            </p>
        </div>

        <div class="soil-heading__info">
            <span class="soil-sample-label">Sensor ESP32 + pH manual</span>
            <small>{{ $tanggal }}</small>
        </div>
    </section>

    {{-- Ringkasan kondisi --}}
    <section class="soil-overview">
        <div>
            <h2>
                @if ($jumlahPerluDitangani > 0)
                    {{ $jumlahPerluDitangani }} dari {{ count($sisi) }} sisi perlu ditangani
                @else
                    Semua sisi dalam batas aman
                @endif
            </h2>
            <p>Prioritaskan sisi dengan kondisi tanah paling membutuhkan perhatian.</p>
        </div>

        <div class="soil-overview__statuses">
            <span class="soil-count soil-count--safe">{{ $jumlahAman }} Aman</span>
            <span class="soil-count soil-count--warning">{{ $jumlahPerhatian }} Perhatian</span>
            <span class="soil-count soil-count--danger">{{ $jumlahBahaya }} Bahaya</span>
        </div>
    </section>

    {{-- Peta sisi dan prioritas --}}
    <div class="soil-top-grid">

        <section class="panel soil-map-panel">
            <div class="soil-section-heading">
                <div>
                    <h2 class="panel__title">Peta kondisi lahan</h2>
                    <p class="panel__sub">Tampilan atas · {{ count($sisi) }} sisi dipantau</p>
                </div>
                <span class="soil-map-icon">↑</span>
            </div>

            <div class="soil-field-map">
                <div class="soil-field-road"></div>

                <div class="soil-blocks">
                    @foreach ($sisi as $item)
                        <article class="soil-map-block soil-map-block--{{ $item['status'] }}">
                            <div class="soil-map-card">
                                <div class="soil-map-card__heading">
                                    <strong>{{ $item['nama'] }}</strong>
                                    <span class="soil-status soil-status--{{ $item['status'] }}">
                                        {{ $item['label_status'] }}
                                    </span>
                                </div>

                                <div class="soil-map-values">
                                    <strong>{{ $item['kelembapan_teks'] }}</strong>
                                    <span>pH {{ $item['ph_teks'] }}</span>
                                </div>

                                <small class="soil-online">
                                    <span></span>
                                    {{ $item['sensor_status'] }}
                                </small>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="panel soil-priority-panel">
            <h2 class="panel__title">Prioritas hari ini</h2>
            <p class="panel__sub">Tindakan per sisi, bukan nilai rata-rata.</p>

            <div class="soil-priority-list">
                @forelse ($prioritas as $index => $item)
                    <article class="soil-priority soil-priority--{{ $item['status'] }}">
                        <h3>
                            <span>{{ sprintf('%02d', $index + 1) }}</span>
                            {{ $item['judul'] }}
                        </h3>
                        <p>{{ $item['deskripsi'] }}</p>
                    </article>
                @empty
                    <p class="soil-empty">Semua sisi dalam batas aman. Belum ada yang perlu ditangani.</p>
                @endforelse
            </div>
        </section>

    </div>

    {{-- Detail setiap sisi --}}
    <section class="soil-detail-section">
        <h2 class="soil-section-title">Detail setiap sisi</h2>

        <div class="soil-detail-grid">
            @foreach ($sisi as $item)
                <article class="panel soil-detail-card soil-detail-card--{{ $item['status'] }}">

                    <div class="soil-detail-heading">
                        <h3>{{ $item['nama'] }}</h3>
                        <span class="soil-status soil-status--{{ $item['status'] }}">
                            {{ $item['label_status'] }}
                        </span>
                    </div>

                    <p class="soil-condition">{{ $item['keterangan'] }}</p>

                    <div class="soil-measurements">
                        <div>
                            <span>Kelembapan tanah</span>
                            <strong>{{ $item['kelembapan_teks'] }}</strong>
                            <small>Ideal 60–80% · sensor</small>
                        </div>

                        <div>
                            <span>pH tanah</span>
                            <strong>{{ $item['ph_teks'] }}</strong>
                            <small>Ideal 5,5–7,0 · {{ $item['ph_info'] }}</small>
                        </div>
                    </div>

                    <div class="soil-recommendation">
                        <strong>Rekomendasi</strong>
                        <p>{{ $item['rekomendasi'] }}</p>
                    </div>

                    <div class="soil-sensor-status">
                        <span class="soil-sensor-dot
                            {{ $item['online'] ? 'is-online' : 'is-offline' }}"></span>

                        <div>
                            <strong>
                                {{ $item['online'] ? 'Sensor online' : 'Sensor terputus' }}
                            </strong>
                            <small>{{ $item['sensor_id'] }} · {{ $item['waktu'] }}</small>
                        </div>
                    </div>

                </article>
            @endforeach
        </div>
    </section>

    {{-- Pencatatan pH manual (alat tusuk) --}}
    <section class="panel" id="ph-manual" aria-labelledby="ph-manual-judul">
        <h2 class="panel__title" id="ph-manual-judul">Pencatatan pH tanah manual</h2>
        <p class="panel__sub">
            Ukur dengan alat pH tanah tipe tusuk, lalu catat hasilnya di sini.
            Sensor ESP32 hanya membaca kelembapan tanah.
        </p>

        @if (session('success'))
            <div class="notice notice--success" role="status" style="margin-top:12px">
                <p>{{ session('success') }}</p>
            </div>
        @endif

        <form class="soil-ph-form" method="POST" action="{{ route('kondisi-tanah.ph.store') }}">
            @csrf
            <input type="hidden" name="lahan" value="{{ $lahan->id }}">

            <label>
                <span>Sisi</span>
                <select name="sisi" required>
                    @foreach ($sisiOpsi as $kunci => $label)
                        <option value="{{ $kunci }}" @selected(old('sisi') === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span>Nilai pH</span>
                <input type="text" name="ph" inputmode="decimal" placeholder="Contoh: 6,4"
                       value="{{ old('ph') }}" required>
            </label>

            <label>
                <span>Waktu ukur (kosongkan = sekarang)</span>
                <input type="datetime-local" name="waktu_ukur" value="{{ old('waktu_ukur') }}"
                       max="{{ now()->format('Y-m-d\TH:i') }}">
            </label>

            <label class="soil-ph-form__wide">
                <span>Catatan (opsional)</span>
                <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}"
                       placeholder="Contoh: diukur pagi, dekat saluran masuk">
            </label>

            <div class="soil-ph-form__wide">
                <button type="submit" class="btn-fase btn-fase--utama">Simpan pH</button>
            </div>
        </form>

        @if ($errors->any())
            <p class="soil-ph-error" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($riwayatPh->isEmpty())
            <p class="soil-empty" style="margin-top:16px">
                Belum ada catatan pH. Isi form di atas setelah mengukur tanah.
            </p>
        @else
            <table class="soil-ph-list">
                <thead>
                    <tr><th>Waktu</th><th>Sisi</th><th>pH</th><th>Catatan</th></tr>
                </thead>
                <tbody>
                    @foreach ($riwayatPh as $baris)
                        <tr>
                            <td>{{ $baris->waktu_ukur->format('d/m/Y H.i') }}</td>
                            <td>{{ \App\Services\HalamanTanahService::SISI[$baris->sisi] ?? $baris->sisi }}</td>
                            <td><strong>{{ number_format($baris->ph, 1, ',', '.') }}</strong></td>
                            <td>{{ $baris->catatan ?: '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    {{-- Riwayat kondisi tanah --}}
    <section class="panel soil-history">
        <div class="soil-history__heading">
            <div>
                <h2 class="panel__title">Riwayat kondisi tanah</h2>
                <p class="panel__sub">
                    Perbandingan kelembapan (sensor) dan pH (catatan manual) tiap sisi.
                </p>
            </div>
            @if ($grafikKelembapan['ada'])
                <span class="soil-history-date">{{ $grafikKelembapan['periode'] }}</span>
            @endif
        </div>

        <div class="soil-history-grid">

            <div class="soil-chart">
                <h3>Kelembapan tanah (%)</h3>

                @if ($grafikKelembapan['ada'])
                    <svg viewBox="0 0 500 190" role="img"
                         aria-label="Grafik kelembapan tanah sisi barat dan sisi timur">
                        <g class="soil-chart-grid">
                            <line x1="40" y1="20" x2="480" y2="20"/>
                            <line x1="40" y1="55" x2="480" y2="55"/>
                            <line x1="40" y1="90" x2="480" y2="90"/>
                            <line x1="40" y1="125" x2="480" y2="125"/>
                            <line x1="40" y1="160" x2="480" y2="160"/>
                        </g>

                        <g class="soil-chart-label">
                            <text x="4" y="24">100%</text>
                            <text x="10" y="59">80%</text>
                            <text x="10" y="94">60%</text>
                            <text x="10" y="129">40%</text>
                            <text x="10" y="164">20%</text>
                        </g>

                        <rect x="40" y="55" width="440" height="35" class="soil-chart-ideal"/>

                        @foreach ($grafikKelembapan['garis'] as $kunci => $g)
                            @if ($g['points'] !== '')
                                <polyline points="{{ $g['points'] }}"
                                          class="soil-line soil-line--{{ $warnaGaris[$kunci] }}"/>
                            @endif
                        @endforeach

                        <g class="soil-chart-label soil-chart-time" text-anchor="middle">
                            @foreach ($grafikKelembapan['sumbu'] as $t)
                                <text x="{{ $t['x'] }}" y="181">{{ $t['label'] }}</text>
                            @endforeach
                        </g>
                    </svg>
                @else
                    <p class="soil-empty">Belum ada data dari sensor. Grafik muncul setelah ESP32 mengirim data.</p>
                @endif
            </div>

            <div class="soil-chart">
                <h3>Keasaman tanah (pH)</h3>

                @if ($grafikPh['ada'])
                    <svg viewBox="0 0 500 190" role="img"
                         aria-label="Grafik pH tanah dari catatan manual">
                        <g class="soil-chart-grid">
                            <line x1="40" y1="20" x2="480" y2="20"/>
                            <line x1="40" y1="55" x2="480" y2="55"/>
                            <line x1="40" y1="90" x2="480" y2="90"/>
                            <line x1="40" y1="125" x2="480" y2="125"/>
                            <line x1="40" y1="160" x2="480" y2="160"/>
                        </g>

                        <g class="soil-chart-label">
                            <text x="15" y="24">8</text>
                            <text x="15" y="59">7</text>
                            <text x="15" y="94">6</text>
                            <text x="15" y="129">5</text>
                            <text x="15" y="164">4</text>
                        </g>

                        <rect x="40" y="55" width="440" height="53" class="soil-chart-ideal"/>

                        @foreach ($grafikPh['garis'] as $kunci => $g)
                            @if (count($g['titik']) > 1)
                                <polyline points="{{ $g['points'] }}"
                                          class="soil-line soil-line--{{ $warnaGaris[$kunci] }}"/>
                            @endif
                            @foreach ($g['titik'] as $titik)
                                <circle cx="{{ $titik[0] }}" cy="{{ $titik[1] }}" r="3"
                                        class="soil-dot soil-dot--{{ $warnaGaris[$kunci] }}"/>
                            @endforeach
                        @endforeach

                        <g class="soil-chart-label soil-chart-time" text-anchor="middle">
                            @foreach ($grafikPh['sumbu'] as $t)
                                <text x="{{ $t['x'] }}" y="181">{{ $t['label'] }}</text>
                            @endforeach
                        </g>
                    </svg>
                @else
                    <p class="soil-empty">Belum ada catatan pH. Grafik muncul setelah kamu mencatat pH manual.</p>
                @endif
            </div>

        </div>

        <div class="soil-chart-legend">
            <span><i class="legend-safe"></i> Sisi Barat</span>
            <span><i class="legend-warning"></i> Sisi Timur</span>
            <small>Kelembapan dari sensor ESP32. pH dari catatan manual dengan alat tusuk.</small>
        </div>
    </section>

    <p class="soil-footnote">
        Aturan contoh: Aman 60–80% dan pH 5,5–7,0.
        Status dan rekomendasi perlu disesuaikan dengan jenis tanaman,
        fase pertumbuhan, karakteristik lahan, serta arahan penyuluh.
    </p>

</div>
@endsection