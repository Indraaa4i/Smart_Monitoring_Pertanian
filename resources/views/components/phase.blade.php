@props(['phase'])
@php
    $selesai = $phase['status'] === 'selesai';
    $aktif = in_array($phase['status'], ['berjalan', 'siap'], true);
@endphp
<section class="card phase phase--{{ str_replace('_', '-', $phase['status']) }}">
    <div class="phase__top">
        <div>
            <p class="phase__label">{{ $phase['label'] }}</p>
            <h2 class="phase__title">{{ $phase['headline'] }}</h2>
        </div>
        <a href="{{ $selesai ? route('fase-tanam') : route('rekomendasi') }}" class="link">
            {{ $selesai ? 'Lihat Fase Tanam' : 'Lihat saran' }} <x-icon name="arrow-up-right" :size="12" />
        </a>
    </div>
    <p class="phase__tip">{{ $phase['tip'] }}</p>
    <div class="steps" role="img" aria-label="{{ $phase['headline'] }}">
        @for ($i = 1; $i <= $phase['total']; $i++)
            <span @class([
                'steps__dot',
                'is-done' => $selesai || ($aktif && $i < $phase['day']),
                'is-current' => $aktif && $i === $phase['day'],
            ])></span>
        @endfor
    </div>

    @if ($phase['bisa_selesai'])
        <form method="POST" action="{{ route('fase-awal.selesai') }}" class="phase__aksi"
              onsubmit="return confirm('Tandai {{ $phase['label'] }} selesai?')">
            @csrf
            <input type="hidden" name="lahan" value="{{ $phase['lahan_id'] }}">
            <button type="submit" class="btn-fase btn-fase--utama btn-fase--kecil">Tandai fase selesai</button>
        </form>
    @endif
</section>