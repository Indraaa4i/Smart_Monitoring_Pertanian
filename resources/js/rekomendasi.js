// Halaman Rekomendasi: peta sisi barat/timur (Leaflet) dan daftar tindakan yang bisa dicentang.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const WARNA = { safe: '#16a34a', warning: '#d97706', danger: '#dc2626' };

function el(tag, kelas, teks) {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks !== undefined) e.textContent = teks; // textContent: aman dari HTML di data
    return e;
}

function isiPopup(s) {
    const w = el('div', 'rk-popup');
    w.appendChild(el('p', 'rk-popup__judul', `${s.nama} · ${s.label}`));
    w.appendChild(el('p', 'rk-popup__meta', `Kelembapan ${s.kelembapan} · pH ${s.ph}`));
    w.appendChild(el('p', 'rk-popup__saran', s.judul));
    const ol = el('ol');
    s.langkah.forEach((l) => {
        const li = el('li');
        li.appendChild(el('strong', null, `${l.judul}. `));
        li.appendChild(document.createTextNode(l.teks));
        ol.appendChild(li);
    });
    w.appendChild(ol);
    return w;
}

function aktifkanPeta() {
    const kanvas = document.getElementById('peta-rekomendasi');
    if (!kanvas) return;

    let data;
    try {
        data = JSON.parse(kanvas.dataset.peta);
    } catch {
        return;
    }

    const peta = L.map(kanvas, { scrollWheelZoom: false });

    // Citra satelit Esri. Di daerah yang citranya hanya ada sampai zoom 17, ubin diperbesar
    // dari zoom 17 (maxNativeZoom) supaya tidak kosong saat dibuka di zoom 18-19.
    const satelit = L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        { maxZoom: 19, maxNativeZoom: 17, attribution: 'Tiles &copy; Esri' },
    ).addTo(peta);
    const jalan = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    });
    L.control.layers({ Satelit: satelit, 'Peta jalan': jalan }).addTo(peta);

    // Bila citra satelit sama sekali tidak bisa dimuat, otomatis pindah ke peta jalan.
    const catatan = kanvas.parentElement.querySelector('.rk-peta__galat');
    const tampilkanCatatan = (teks) => {
        if (!catatan) return;
        catatan.textContent = teks;
        catatan.hidden = false;
    };
    const dimuat = { satelit: 0, jalan: 0 };
    const gagal = { satelit: 0, jalan: 0 };

    satelit.on('tileload', () => { dimuat.satelit += 1; });
    jalan.on('tileload', () => { dimuat.jalan += 1; });

    satelit.on('tileerror', () => {
        gagal.satelit += 1;
        if (gagal.satelit >= 3 && dimuat.satelit === 0 && peta.hasLayer(satelit)) {
            peta.removeLayer(satelit);
            jalan.addTo(peta);
            tampilkanCatatan('Citra satelit tidak dapat dimuat, jadi memakai peta jalan.');
        }
    });
    jalan.on('tileerror', () => {
        gagal.jalan += 1;
        if (gagal.jalan >= 3 && dimuat.jalan === 0) {
            tampilkanCatatan('Gambar peta tidak dapat dimuat. Periksa koneksi internet atau ekstensi pemblokir iklan.');
        }
    });

    const grup = L.featureGroup().addTo(peta);

    data.sisi.forEach((s) => {
        const warna = WARNA[s.status] || '#64748b';
        const petak = L.polygon(s.koordinat, {
            color: warna, weight: 3, fillColor: warna, fillOpacity: 0.28,
        }).addTo(grup);
        petak.bindPopup(isiPopup(s), { maxWidth: 280 });

        // Label seperti di desain: nama sisi + status + nilai sensor.
        const chip = el('div', `rk-chip rk-chip--${s.kunci}`);
        chip.style.setProperty('--chip-warna', warna);
        chip.appendChild(el('b', null, s.nama));
        chip.appendChild(el('span', null, s.label));
        chip.appendChild(document.createTextNode(`Lembap ${s.kelembapan} · pH ${s.ph}`));

        const pusat = petak.getBounds().getCenter();
        L.marker(pusat, {
            icon: L.divIcon({ className: 'rk-chip-wrap', html: chip, iconSize: [0, 0] }),
            keyboard: false,
        }).on('click', () => petak.openPopup(pusat)).addTo(grup);
    });

    // Zoom jauh (< 17): label kedua sisi dipisah agar tidak bertumpuk.
    const aturLabel = () => kanvas.classList.toggle('rk-rapat', peta.getZoom() < 17);
    peta.on('zoomend', aturLabel);

    const pasUkuran = () => peta.fitBounds(grup.getBounds(), { padding: [50, 50], maxZoom: data.zoom });
    pasUkuran();
    aturLabel();

    document.querySelector('[data-peta-pusat]')?.addEventListener('click', pasUkuran);

    // Roda mouse hanya memperbesar peta setelah diklik, supaya halaman tetap bisa di-scroll.
    peta.on('click', () => peta.scrollWheelZoom.enable());
    peta.on('mouseout', () => peta.scrollWheelZoom.disable());
}

function aktifkanChecklist() {
    const kotak = document.querySelectorAll('[data-tindakan]');
    if (!kotak.length) return;

    const lahan = document.querySelector('[data-lahan-id]')?.dataset.lahanId ?? '0';
    const hari = new Date().toLocaleDateString('sv-SE'); // YYYY-MM-DD (waktu lokal)
    const kunci = `smartSawah.tindakan.${lahan}.${hari}`;

    let selesai = {};
    try {
        selesai = JSON.parse(localStorage.getItem(kunci)) || {};
    } catch { /* abaikan */ }

    const simpan = () => {
        try { localStorage.setItem(kunci, JSON.stringify(selesai)); } catch { /* abaikan */ }
    };

    const perbarui = () => {
        const hitung = {};
        kotak.forEach((k) => {
            const sisi = k.dataset.sisi;
            hitung[sisi] = hitung[sisi] || { total: 0, selesai: 0 };
            hitung[sisi].total += 1;
            if (k.checked) hitung[sisi].selesai += 1;
        });
        Object.entries(hitung).forEach(([sisi, h]) => {
            const t = document.querySelector(`[data-progres="${sisi}"]`);
            if (t) t.textContent = `${h.selesai} dari ${h.total} selesai`;
        });
    };

    kotak.forEach((k) => {
        k.checked = Boolean(selesai[k.dataset.tindakan]);
        k.addEventListener('change', () => {
            if (k.checked) selesai[k.dataset.tindakan] = true;
            else delete selesai[k.dataset.tindakan];
            simpan();
            perbarui();
        });
    });

    perbarui();
}

aktifkanPeta();
aktifkanChecklist();