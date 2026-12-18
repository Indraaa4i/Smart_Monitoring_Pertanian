// Notifikasi peringatan tanah: toast yang meluncur dari kanan atas.
// Mengambil /peringatan (JSON) saat halaman dibuka lalu berkala. Peringatan yang sama
// tidak muncul lagi sebelum cooldown lewat (disimpan di sessionStorage per tab).
// Tambahkan ?uji-notif=1 di URL untuk melihat contoh tampilan.

const wadah = document.querySelector('[data-peringatan]');

if (wadah) {
    const KUNCI = 'smartSawah.peringatanDilihat';
    const MAKS_TAMPIL = 3;
    const DURASI = 10000;
    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const IKON = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>';

    const baca = () => {
        try { return JSON.parse(sessionStorage.getItem(KUNCI)) || {}; } catch { return {}; }
    };
    const simpan = (data) => {
        try { sessionStorage.setItem(KUNCI, JSON.stringify(data)); } catch { /* abaikan */ }
    };
    const kunciDari = (p) => `${p.id}|${p.level}`;

    function tutup(el) {
        if (el.dataset.menutup) return;
        el.dataset.menutup = '1';
        clearTimeout(el._timer);
        el.classList.remove('is-masuk');
        el.classList.add('is-keluar');
        setTimeout(() => el.remove(), kurangiGerak ? 220 : 450);
    }

    function jadwalkanTutup(el, sisa) {
        el._mulai = Date.now();
        el._sisa = sisa;
        el._timer = setTimeout(() => tutup(el), sisa);
    }

    function munculkan(p) {
        if (wadah.querySelector(`[data-kunci="${CSS.escape(kunciDari(p))}"]`)) return;

        const el = document.createElement('article');
        el.className = `toast toast--${p.level === 'danger' ? 'danger' : 'warning'}`;
        el.dataset.kunci = kunciDari(p);
        el.setAttribute('role', p.level === 'danger' ? 'alert' : 'status');
        el.style.setProperty('--durasi', `${DURASI}ms`);
        el.innerHTML = `
            <span class="toast__ikon">${IKON}</span>
            <div class="toast__isi">
                <p class="toast__judul"></p>
                <p class="toast__pesan"></p>
                <p class="toast__saran"></p>
                <a class="toast__link">Lihat rekomendasi →</a>
            </div>
            <button type="button" class="toast__tutup" aria-label="Tutup notifikasi">×</button>
            <span class="toast__waktu"></span>`;

        // Isi lewat textContent supaya aman dari HTML di data.
        el.querySelector('.toast__judul').textContent = p.judul;
        el.querySelector('.toast__pesan').textContent = p.pesan;

        const saran = el.querySelector('.toast__saran');
        if (p.langkah && p.langkah[0]) {
            saran.textContent = `Saran: ${p.langkah[0].judul}.`;
        } else {
            saran.remove();
        }

        const tautan = el.querySelector('.toast__link');
        try {
            const url = new URL(p.url, window.location.href);
            if (url.origin === window.location.origin) {
                tautan.href = url.href;
            } else {
                tautan.remove();
            }
        } catch {
            tautan.remove();
        }

        el.querySelector('.toast__tutup').addEventListener('click', () => tutup(el));

        // Jeda saat disorot/difokus supaya sempat dibaca.
        const jeda = () => {
            clearTimeout(el._timer);
            el._sisa = Math.max(1500, el._sisa - (Date.now() - el._mulai));
        };
        const lanjut = () => jadwalkanTutup(el, el._sisa);
        el.addEventListener('mouseenter', jeda);
        el.addEventListener('mouseleave', lanjut);
        el.addEventListener('focusin', jeda);
        el.addEventListener('focusout', lanjut);

        wadah.appendChild(el);
        // Frame berikutnya: pasang kelas agar transisi geser dari kanan berjalan.
        requestAnimationFrame(() => requestAnimationFrame(() => el.classList.add('is-masuk')));
        jadwalkanTutup(el, DURASI);
    }

    function tampilkan(daftar, cooldownMenit) {
        const dilihat = baca();
        const sekarang = Date.now();
        const cooldown = cooldownMenit * 60 * 1000;
        const aktif = new Set(daftar.map(kunciDari));

        // Masalah yang sudah hilang dilupakan, jadi bila muncul lagi langsung diberitahu.
        Object.keys(dilihat).forEach((k) => { if (!aktif.has(k)) delete dilihat[k]; });

        const baru = daftar.filter((p) => {
            const t = dilihat[kunciDari(p)];
            return !t || sekarang - t > cooldown;
        });

        baru.slice(0, MAKS_TAMPIL).forEach((p, i) => {
            dilihat[kunciDari(p)] = sekarang;
            setTimeout(() => munculkan(p), i * 250);
        });

        simpan(dilihat);
    }

    async function periksa() {
        let interval = 60;
        try {
            const res = await fetch(wadah.dataset.url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (res.ok) {
                const data = await res.json();
                interval = data.interval_detik || interval;
                tampilkan(data.peringatan || [], data.cooldown_menit ?? 30);
            }
        } catch { /* jaringan putus: coba lagi nanti */ }
        setTimeout(periksa, interval * 1000);
    }

    if (new URLSearchParams(window.location.search).has('uji-notif')) {
        munculkan({
            id: 'uji-lembab', level: 'warning', judul: 'Tanah terlalu lembab · Sisi Barat',
            pesan: 'Kelembapan 84%, di atas batas 60–80%.', url: '/rekomendasi',
            langkah: [{ judul: 'Periksa genangan dan saluran air' }],
        });
        setTimeout(() => munculkan({
            id: 'uji-asam', level: 'danger', judul: 'Tanah terlalu asam · Sisi Timur',
            pesan: 'pH 4,5, di bawah batas 5,5–7,0.', url: '/rekomendasi',
            langkah: [{ judul: 'Ukur ulang pH' }],
        }), 300);
    }

    periksa();
}