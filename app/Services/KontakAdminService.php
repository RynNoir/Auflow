<?php

namespace App\Services;

use App\Models\Cabang;

/**
 * Nomor WhatsApp bantuan pelanggan (tautan wa.me manual, bukan WhatsApp API).
 *
 * Urutan sumber: `ADMIN_WHATSAPP_NUMBER`, lalu nomor telepon cabang terkait,
 * lalu nomor cabang aktif pertama. Bila tidak ada satu pun, tautan bernilai null
 * sehingga tombol disembunyikan alih-alih mengarah ke nomor contoh.
 */
class KontakAdminService
{
    public function tautan(?string $pesan = null, ?Cabang $cabang = null): ?string
    {
        $nomor = $this->nomor($cabang);

        if ($nomor === null) {
            return null;
        }

        return 'https://wa.me/'.$nomor.($pesan === null ? '' : '?text='.rawurlencode($pesan));
    }

    private function nomor(?Cabang $cabang): ?string
    {
        return Cabang::nomorWhatsappInternasional((string) config('services.admin_whatsapp_number'))
            ?? $this->nomorCabang($cabang)
            ?? $this->nomorCabang(
                Cabang::query()
                    ->where('is_active', true)
                    ->whereNotNull('no_telepon')
                    ->where('no_telepon', '!=', '')
                    ->orderBy('id')
                    ->first()
            );
    }

    private function nomorCabang(?Cabang $cabang): ?string
    {
        if ($cabang === null || blank($cabang->no_telepon)) {
            return null;
        }

        return Cabang::nomorWhatsappInternasional(explode('/', (string) $cabang->no_telepon)[0]);
    }
}
