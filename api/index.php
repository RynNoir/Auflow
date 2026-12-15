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

require __DIR__.'/../public/index.php';
