<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeder Lokal
    |--------------------------------------------------------------------------
    |
    | Akun default untuk pengembangan dan pengujian lokal: Super Admin, Admin
    | Cabang, Kasir, dan Kurir (email ber-domain .test). Password diisi di .env
    | masing-masing developer dan tidak pernah disimpan ke repository; jika
    | kosong, seeder membuat password acak dan menampilkannya sekali.
    | Akun default tidak dibuat di environment production.
    |
    */

    'seed' => [
        'superadmin_email' => env('SEED_SUPERADMIN_EMAIL', 'superadmin@auflow.test'),
        'default_password' => env('SEED_DEFAULT_PASSWORD', env('SEED_SUPERADMIN_PASSWORD')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tarif dan Harga Layanan
    |--------------------------------------------------------------------------
    |
    | Satu-satunya sumber harga aplikasi (PRD §6): tidak ada tabel atau menu harga.
    | Mengubah harga berarti mengubah file ini (atau .env) lalu deploy ulang.
    | - Walk-in: Rp6.000 / galon
    | - COD / Antar-Jemput dan canvassing: Rp7.000 / galon
    | - Galon baru: harga sama untuk walk-in dan diantar (lihat `galon_baru`).
    |
    */
    'harga' => [
        'walk_in' => 6000,
        'cod' => 7000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Katalog Galon Baru
    |--------------------------------------------------------------------------
    |
    | Harga dari mitra (Desember 2026). Kunci disimpan di `detail_transaksi.produk`,
    | jadi jangan mengganti kunci yang sudah pernah dijual.
    |
    */
    'galon_baru' => [
        'galon_tanpa_keran' => ['nama' => 'Galon baru tanpa keran, tanpa air', 'harga' => 145000],
        'galon_tanpa_keran_air' => ['nama' => 'Galon baru tanpa keran + air', 'harga' => 150000],
        'galon_keran' => ['nama' => 'Galon baru dengan keran, tanpa air', 'harga' => 150000],
        'galon_keran_air' => ['nama' => 'Galon baru dengan keran + air', 'harga' => 155000],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengeluaran Depot (US-19)
    |--------------------------------------------------------------------------
    |
    | Kategori tetap agar rekap pengeluaran di laporan (US-20) rapi. Kunci disimpan
    | di kolom `pengeluaran.kategori`; label ditampilkan di layar. "Lain-lain"
    | wajib disertai keterangan.
    |
    */
    'pengeluaran' => [
        'kategori' => [
            'bahan_air_baku' => 'Bahan & air baku',
            'listrik_air' => 'Listrik & air',
            'perawatan_mesin' => 'Perawatan mesin/filter',
            'galon_tutup' => 'Galon & tutup',
            'transportasi' => 'Transportasi/BBM',
            'gaji_upah' => 'Gaji/upah',
            'lain_lain' => 'Lain-lain',
        ],
        'jumlah_maksimal' => 100000000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pantau Kurir (US-27)
    |--------------------------------------------------------------------------
    |
    | Batas durasi (menit) pesanan berstatus `diantar` sebelum ditandai sebagai
    | peringatan pada halaman pantau kurir Admin Cabang.
    |
    */
    'pantau_kurir' => [
        'batas_diantar_menit' => 60,
    ],

];
