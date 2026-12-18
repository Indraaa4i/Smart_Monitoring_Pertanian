<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · Smart Sawah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/smart-sawah.css', 'resources/css/smart-sawah-tambahan.css', 'resources/js/smart-sawah.js', 'resources/js/notifikasi.js'])
</head>
@php
    $pageTitle = trim((string) View::getSection('page-title'));
    $pageSubtitle = trim((string) View::getSection('page-subtitle'));
@endphp
<body>
    <div class="shell">
        <div class="shell__inner">
            <x-sidebar />
            <main class="main">
                <x-topbar :daftar-lahan="$daftarLahan ?? collect()" :lahan="$lahan ?? null" :phase="$phase ?? null" :title="$pageTitle ?: null" :subtitle="$pageSubtitle ?: null" />
                @yield('content')
                {{-- Halaman yang punya catatan kaki sendiri mengisi section 'tanpa-catatan'. --}}
                @unless (View::hasSection('tanpa-catatan'))
                    <x-notice />
                @endunless
            </main>
        </div>
    </div>
    @auth
        {{-- Tumpukan notifikasi (muncul dari kanan atas). Diisi oleh resources/js/notifikasi.js --}}
        <div class="toast-stack" data-peringatan
             data-url="{{ route('peringatan', array_filter(['lahan' => isset($lahan) ? $lahan->id : null])) }}"
             aria-live="polite"></div>
    @endauth
</body>
</html>