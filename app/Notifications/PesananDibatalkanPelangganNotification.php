<?php

namespace App\Notifications;

use App\Models\Transaksi;

/**
 * Pembatalan oleh pelanggan untuk Kasir dan Admin Cabang aktif, agar pesanan tidak tetap disiapkan.
 */
class PesananDibatalkanPelangganNotification extends PesananNotification
{
    public function __construct(Transaksi $pesanan, public readonly string $alasan)
    {
        parent::__construct($pesanan);
    }

    protected function judul(): string
    {
        return __('Pesanan dibatalkan pelanggan');
    }

    protected function pesan(): string
    {
        return __('Pesanan #:id (:jumlah galon) dibatalkan oleh pelanggan. Alasan: :alasan', [
            'id' => $this->transaksiId,
            'jumlah' => $this->jumlahGalon,
            'alasan' => $this->alasan,
        ]);
    }
}
