<?php

namespace App\Notifications;

use App\Enums\StatusTransaksi;
use App\Models\Transaksi;

/**
 * Perubahan status atau pembatalan pesanan oleh depot, untuk pelanggan pemilik pesanan online.
 */
class StatusPesananBerubahNotification extends PesananNotification
{
    public function __construct(Transaksi $pesanan, public readonly ?string $alasan = null)
    {
        parent::__construct($pesanan);
    }

    protected function judul(): string
    {
        return $this->status === StatusTransaksi::Dibatalkan->value
            ? __('Pesanan dibatalkan')
            : __('Status pesanan diperbarui');
    }

    protected function pesan(): string
    {
        $status = StatusTransaksi::from($this->status);

        if ($status === StatusTransaksi::Dibatalkan) {
            return __('Pesanan #:id dibatalkan oleh depot. Alasan: :alasan', [
                'id' => $this->transaksiId,
                'alasan' => $this->alasan ?? '-',
            ]);
        }

        return __('Pesanan #:id (:jumlah galon) kini berstatus :status.', [
            'id' => $this->transaksiId,
            'jumlah' => $this->jumlahGalon,
            'status' => $status->label(),
        ]);
    }
}
