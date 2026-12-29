<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use Illuminate\Contracts\View\View;

class LandingPageController extends Controller
{
    /**
     * Tampilkan landing page Auflow beserta data titik cabang untuk peta Leaflet.
     */
    public function __invoke(): View
    {
        $branchModels = Cabang::query()
            ->where('is_active', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('nama')
            ->get(['id', 'nama', 'alamat', 'latitude', 'longitude', 'no_telepon', 'jam_operasional', 'is_tutup_sementara']);

        $branches = $branchModels->map(function (Cabang $branch): array {
            return [
                'id' => $branch->id,
                'nama' => $branch->nama,
                'alamat' => $branch->alamat,
                'latitude' => (float) $branch->latitude,
                'longitude' => (float) $branch->longitude,
                'no_telepon' => filled($branch->no_telepon) ? $branch->no_telepon : null,
                'no_telepon_label' => filled($branch->no_telepon) ? $branch->no_telepon : 'Belum tersedia',
                'jam_operasional' => filled($branch->jam_operasional) ? $branch->jam_operasional : null,
                'jam_operasional_ringkas' => $branch->jamOperasionalRingkas(),
                'jam_operasional_label' => $branch->jamOperasionalLabel(),
                'is_buka' => $branch->isSedangBuka(),
                'status_label' => $branch->statusOperasionalLabel(),
                'is_tutup_sementara' => (bool) $branch->is_tutup_sementara,
                'whatsapp_url' => $branch->whatsappUrl(),
                'whatsapp_links' => $branch->whatsappLinks(),
            ];
        })->values();

        $hargaWalkIn = (int) config('auflow.harga.walk_in', 6000);
        $hargaCod = (int) config('auflow.harga.cod', 7000);
        $galonBaru = config('auflow.galon_baru', []);

        $adminPhone = (string) config('services.admin_whatsapp_number', '6281200000000');
        $cleanPhone = preg_replace('/\D+/', '', $adminPhone);
        $whatsappMessage = rawurlencode('Halo CV. Aufa, saya ingin memesan air galon Auflow.');
        $whatsappUrl = "https://wa.me/{$cleanPhone}?text={$whatsappMessage}";

        $whatsappGalonBaruMessage = rawurlencode('Halo CV. Aufa, saya ingin menanyakan ketersediaan stok galon baru di depot.');
        $whatsappGalonBaruUrl = "https://wa.me/{$cleanPhone}?text={$whatsappGalonBaruMessage}";

        return view('welcome', [
            'branches' => $branches,
            'hargaWalkIn' => $hargaWalkIn,
            'hargaCod' => $hargaCod,
            'galonBaru' => $galonBaru,
            'whatsappUrl' => $whatsappUrl,
            'whatsappGalonBaruUrl' => $whatsappGalonBaruUrl,
        ]);
    }
}
