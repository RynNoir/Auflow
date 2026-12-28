<?php

namespace App\Concerns;

use Illuminate\Http\Request;

/**
 * Laravel menyimpan halaman yang gagal dibuka tamu (`url.intended`) dan membukanya lagi setelah masuk.
 * Staf dan pelanggan memakai guard berbeda, jadi tujuan milik area lain harus dibuang. Tanpa ini,
 * Kasir yang sempat membuka halaman pelanggan akan dilempar ke form masuk pelanggan setelah login.
 */
trait MengarahkanSetelahMasuk
{
    protected function buangTujuanAreaLain(Request $request, bool $untukPelanggan): void
    {
        $tujuan = $request->session()->get('url.intended');

        if (! is_string($tujuan)) {
            return;
        }

        $path = trim((string) parse_url($tujuan, PHP_URL_PATH), '/');
        $areaPelanggan = $path === 'pelanggan' || str_starts_with($path, 'pelanggan/');

        if ($areaPelanggan !== $untukPelanggan) {
            $request->session()->forget('url.intended');
        }
    }
}
