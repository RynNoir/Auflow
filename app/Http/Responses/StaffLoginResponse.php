<?php

namespace App\Http\Responses;

use App\Concerns\MengarahkanSetelahMasuk;
use Laravel\Fortify\Http\Responses\LoginResponse;

/**
 * Respons login staf Fortify yang mengabaikan tujuan tersimpan dari area pelanggan.
 */
class StaffLoginResponse extends LoginResponse
{
    use MengarahkanSetelahMasuk;

    public function toResponse($request)
    {
        $this->buangTujuanAreaLain($request, untukPelanggan: false);

        return parent::toResponse($request);
    }
}
