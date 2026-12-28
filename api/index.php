<?php

/**
 * Pintu masuk Laravel untuk runtime vercel-php (deploy testing Sprint 1–3).
 *
 * Di Vercel hanya /tmp yang bisa ditulis, jadi folder storage dipindah ke sana.
 * Isi /tmp tidak permanen: file unggahan (misalnya gambar QR) bisa hilang sewaktu-waktu.
 */
// Error PHP yang terjadi sebelum Laravel siap tetap tercatat di tab Logs Vercel.
ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr');
ini_set('display_errors', '0');

$storage = '/tmp/storage';

foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'logs', 'app/public', 'app/private'] as $folder) {
    if (! is_dir("{$storage}/{$folder}")) {
        mkdir("{$storage}/{$folder}", 0755, true);
    }
}

$_ENV['LARAVEL_STORAGE_PATH'] = $storage;
$_SERVER['LARAVEL_STORAGE_PATH'] = $storage;

// Vercel memanggil file ini sebagai /api/index.php. Tanpa baris ini Laravel menganggap /api sebagai base URL dan
// memotongnya dari alamat, sehingga /api/v1/auth/login terbaca /v1/auth/login dan semua endpoint aplikasi Android 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__.'/../public/index.php';
