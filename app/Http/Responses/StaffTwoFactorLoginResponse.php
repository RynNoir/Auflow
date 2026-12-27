<?php

namespace App\Http\Responses;

use App\Concerns\MengarahkanSetelahMasuk;
use Laravel\Fortify\Http\Responses\TwoFactorLoginResponse;

/**
 * Respons login staf setelah kode dua langkah, dengan aturan tujuan yang sama seperti {@see StaffLoginResponse}.
 */
class StaffTwoFactorLoginResponse extends TwoFactorLoginResponse
{
    use MengarahkanSetelahMasuk;

    public function toResponse($request)
    {
        $this->buangTujuanAreaLain($request, untukPelanggan: false);

        return parent::toResponse($request);
    }
}
