<?php

namespace App\Notifications;

use App\Models\Transaksi;

/**
 * Pesanan COD baru untuk Kasir dan Admin Cabang aktif di cabang pesanan, selain pembuatnya.
 */
class PesananBaruNotification extends PesananNotification
{
    public readonly bool $dariPelanggan;

    public function __construct(Transaksi $pesanan)
    {
        parent::__construct($pesanan);

        $this->dariPelanggan = $pesanan->pelanggan_id !== null;
    }

    protected function judul(): string
    {
        return $this->dariPelanggan ? __('Pesanan online baru') : __('Pesanan COD baru');
    }

    protected function pesan(): string
    {
        return __('Pesanan #:id (:jumlah galon) menunggu diproses dan ditugaskan ke kurir.', [
            'id' => $this->transaksiId,
            'jumlah' => $this->jumlahGalon,
        ]);
    }
}
