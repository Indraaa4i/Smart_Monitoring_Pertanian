<?php

return [
    'interval_minutes' => 30,        // interval normal laporan sensor (dipakai untuk mengelompokkan riwayat)
    'offline_after_minutes' => 90,   // tanpa data lebih lama dari ini = sensor offline
    'history_rows' => 3,

    // Perangkat ESP32: kunci wajib diisi di .env, interval kirim dalam detik.
    'api_key' => env('SAWAH_API_KEY'),
    'device_interval' => (int) env('SAWAH_DEVICE_INTERVAL', 60),

    // Kondisi Tanah: dua sisi sawah. Nilainya = device_id ESP32 di tabel sensor (harus sama dengan DEVICE_ID di firmware).
    'sisi' => [
        'barat' => env('SAWAH_DEVICE_BARAT', 'sawah-a'),
        'timur' => env('SAWAH_DEVICE_TIMUR', 'sawah-b'),
    ],

    'weather' => [
        'base_url' => 'https://api.bmkg.go.id/publik',
        'timeout' => 5,          // detik
        'cache_minutes' => 30,
    ],

    'limit_label' => 'batas contoh', // ganti ke 'batas' bila batas sudah baku

    'offline' => [
        'headline' => 'Data belum masuk',
        'description' => 'Sensor belum mengirim data terbaru.',
        'hint' => 'Periksa perangkat sensor di sawah.',
    ],

    // Fase tanam berurutan, dihitung dari tanggal tanam petak.
    'phases' => [
        ['label' => 'Fase awal tanam', 'days' => 15, 'tip' => 'Pastikan tanah tetap lembap dan periksa genangan di petak.'],
    ],

    // Parameter ukur. Kunci = nama kolom di tabel data_sensor.
    // Menambah parameter baru = tambah kolom di data_sensor + satu entri di sini.
    'sensors' => [
        'kelembapan' => [
            'label' => 'Kelembapan tanah', 'short' => 'Kelembapan', 'icon' => 'droplet',
            'unit' => '%', 'suffix' => '%', 'decimals' => 0,
            'scale' => ['min' => 0, 'max' => 100], 'safe' => ['min' => 60, 'max' => 80],
            'messages' => [
                'ok' => ['headline' => 'Tanah cukup lembap', 'hint' => 'Periksa tanah sebelum menambah air.'],
                'low' => ['headline' => 'Tanah mulai kering', 'hint' => 'Periksa tanah; pertimbangkan menambah air.'],
                'high' => ['headline' => 'Tanah terlalu basah', 'hint' => 'Periksa genangan dan saluran air di petak.'],
            ],
        ],
        'ph' => [
            'label' => 'pH tanah', 'short' => 'pH', 'icon' => 'flask',
            'unit' => 'pH', 'suffix' => '', 'decimals' => 1,
            'scale' => ['min' => 0, 'max' => 14], 'safe' => ['min' => 5.5, 'max' => 7.0],
            'messages' => [
                'ok' => ['headline' => 'Keasaman tanah sesuai batas', 'hint' => 'Pantau pH; belum perlu perubahan.'],
                'low' => ['headline' => 'Tanah cenderung asam', 'hint' => 'Periksa ulang pH di beberapa titik petak.'],
                'high' => ['headline' => 'Tanah cenderung basa', 'hint' => 'Periksa ulang pH di beberapa titik petak.'],
            ],
        ],
    ],

    // Saran sesuai status keseluruhan sawah.
    'actions' => [
        'aman' => [
            ['icon' => 'footprints', 'title' => 'Periksa kondisi sawah', 'text' => 'Tanah masih cukup lembap. Cek langsung sebelum menambah air.'],
            ['icon' => 'clock', 'title' => 'Pantau kembali sore ini', 'text' => 'Cek kelembapan dan pH setelah hujan atau saat kondisi berubah.'],
        ],
        'waspada' => [
            ['icon' => 'footprints', 'title' => 'Periksa sawah sekarang', 'text' => 'Ada pembacaan di luar batas. Pastikan kondisi sebenarnya di petak.'],
            ['icon' => 'clock', 'title' => 'Pantau lagi dalam 30 menit', 'text' => 'Lihat apakah nilai kembali ke batas.'],
        ],
        'offline' => [
            ['icon' => 'alert', 'title' => 'Periksa sensor', 'text' => 'Data belum masuk. Pastikan perangkat menyala dan terhubung.'],
            ['icon' => 'footprints', 'title' => 'Cek sawah langsung', 'text' => 'Sambil menunggu data, periksa kondisi sawah secara manual.'],
        ],
    ],

    // Penerimaan data lewat ThingSpeak (untuk hosting yang memblokir POST langsung dari ESP32, mis. InfinityFree).
    // Bila aktif, data dari ThingSpeak ditarik ke data_sensor saat halaman dibuka.
    'thingspeak' => [
        'aktif' => (bool) env('THINGSPEAK_AKTIF', false),
        'jeda_sinkron_detik' => 30,
        'perangkat' => [
            // device_id => channel ThingSpeak (isi di .env)
            env('SAWAH_DEVICE_BARAT', 'sawah-a') => ['channel' => env('TS_BARAT_CHANNEL'), 'read_key' => env('TS_BARAT_READ_KEY')],
            env('SAWAH_DEVICE_TIMUR', 'sawah-b') => ['channel' => env('TS_TIMUR_CHANNEL'), 'read_key' => env('TS_TIMUR_READ_KEY')],
        ],
    ],

    // Peta di halaman Rekomendasi. Sisi barat dan timur digambar sebagai dua petak di sekitar titik pusat.
    // Isi SAWAH_PETA_LAT dan SAWAH_PETA_LNG di .env dengan koordinat sawah sebenarnya
    // (Google Maps: klik kanan di sawah, lalu klik angka koordinatnya untuk menyalin).
    // Boleh berbentuk desimal (-6.4735) atau derajat-menit-detik (6°28'24.6"S); keduanya dibaca otomatis.
    // Ukuran petak diperkirakan dari luas_lahan (hektar). Untuk bentuk persis, isi 'poligon' dengan
    // daftar titik [lat, lng] (minimal 3 titik) untuk tiap sisi.
    'peta' => [
        'pusat' => [env('SAWAH_PETA_LAT', -6.4030), env('SAWAH_PETA_LNG', 108.2700)],
        'zoom' => (int) env('SAWAH_PETA_ZOOM', 18),
        'poligon' => ['barat' => null, 'timur' => null],
    ],

    // Notifikasi (toast kanan atas): cek ke server tiap interval_detik; peringatan yang sama
    // tidak ditampilkan lagi sebelum cooldown_menit lewat (selama masalahnya belum berubah).
    'peringatan' => [
        'interval_detik' => 60,
        'cooldown_menit' => 30,
    ],

    // Rekomendasi per jenis masalah. Saran umum, bukan takaran: petani tetap memutuskan.
    'rekomendasi' => [
        'lembab' => [
            'judul' => 'Tanah terlalu lembab',
            'ringkas' => 'Kelembapan di atas batas. Tanah yang terlalu basah bisa mengganggu akar dan memicu penyakit.',
            'langkah' => [
                ['judul' => 'Periksa genangan dan saluran air', 'teks' => 'Pastikan air tidak menumpuk di petak dan saluran pembuangan lancar.'],
                ['judul' => 'Tunda tambahan air', 'teks' => 'Hentikan pengairan sementara sampai kelembapan kembali ke batas.'],
                ['judul' => 'Atur ketinggian air', 'teks' => 'Buka sebagian pintu air bila petak tergenang berlebihan.'],
                ['judul' => 'Pantau lagi', 'teks' => 'Cek kembali dalam 1–2 jam, terutama bila baru hujan.'],
            ],
            'catatan' => 'Pada tahap tertentu sawah memang perlu tergenang. Sesuaikan dengan tahap tanam dan arahan penyuluh.',
        ],
        'kering' => [
            'judul' => 'Tanah mulai kering',
            'ringkas' => 'Kelembapan di bawah batas. Tanah yang terlalu kering membuat tanaman kekurangan air.',
            'langkah' => [
                ['judul' => 'Periksa tanah langsung', 'teks' => 'Raba atau tusuk tanah di beberapa titik untuk memastikan kondisinya.'],
                ['judul' => 'Alirkan air bertahap', 'teks' => 'Tambah air sedikit demi sedikit, jangan sekaligus.'],
                ['judul' => 'Periksa saluran masuk', 'teks' => 'Pastikan aliran air dari saluran irigasi tidak tersumbat.'],
                ['judul' => 'Pantau lagi', 'teks' => 'Cek kembali dalam 30 menit sampai 1 jam setelah mengairi.'],
            ],
            'catatan' => 'Batas kelembapan masih contoh. Sesuaikan dengan jenis tanah dan tahap tanam.',
        ],
        'asam' => [
            'judul' => 'Tanah terlalu asam',
            'ringkas' => 'pH di bawah batas. Tanah yang terlalu asam bisa menghambat serapan hara oleh tanaman.',
            'langkah' => [
                ['judul' => 'Ukur ulang pH', 'teks' => 'Ukur dengan alat tusuk di beberapa titik petak, lalu catat di halaman Kondisi Tanah.'],
                ['judul' => 'Perbaiki aliran air', 'teks' => 'Pastikan air tidak menggenang lama dan saluran pembuangan lancar.'],
                ['judul' => 'Tambahkan bahan organik', 'teks' => 'Kompos atau jerami yang sudah lapuk membantu memperbaiki tanah.'],
                ['judul' => 'Tanyakan ke penyuluh', 'teks' => 'Pengapuran perlu takaran yang tepat. Konsultasikan jenis dan jumlahnya ke penyuluh pertanian.'],
            ],
            'catatan' => 'Sensor pH bisa belum akurat. Pastikan dengan alat tusuk sebelum bertindak.',
        ],
        'basa' => [
            'judul' => 'Tanah cenderung basa',
            'ringkas' => 'pH di atas batas. Tanah yang terlalu basa bisa membuat sebagian hara sulit diserap.',
            'langkah' => [
                ['judul' => 'Ukur ulang pH', 'teks' => 'Ukur dengan alat tusuk di beberapa titik petak, lalu catat di halaman Kondisi Tanah.'],
                ['judul' => 'Periksa sumber air', 'teks' => 'Pastikan air irigasi tidak membawa kapur atau garam berlebih.'],
                ['judul' => 'Tambahkan bahan organik', 'teks' => 'Kompos atau jerami yang sudah lapuk membantu menyeimbangkan tanah.'],
                ['judul' => 'Tanyakan ke penyuluh', 'teks' => 'Penanganan tanah basa bergantung kondisi lahan. Konsultasikan ke penyuluh pertanian.'],
            ],
            'catatan' => 'Sensor pH bisa belum akurat. Pastikan dengan alat tusuk sebelum bertindak.',
        ],
    ],

    'halaman' => [
        'sensors' => [
            'kelembapan' => ['sensor' => 'Sensor kelembapan · A01', 'chip' => 'Kelembapan'],
            'ph'         => ['sensor' => 'Sensor pH · A02',         'chip' => 'pH tanah'],
        ],
    ],
];