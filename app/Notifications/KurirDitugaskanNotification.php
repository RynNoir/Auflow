<?php

namespace App\Notifications;

/**
 * Penugasan pesanan untuk kurir. Kurir tidak memakai website, jadi notifikasi ini dibaca lewat aplikasi Android.
 */
class KurirDitugaskanNotification extends PesananNotification
{
    protected function judul(): string
    {
        return __('Tugas antar baru');
    }

    protected function pesan(): string
    {
        return __('Anda ditugaskan mengantar pesanan #:id (:jumlah galon).', [
            'id' => $this->transaksiId,
            'jumlah' => $this->jumlahGalon,
        ]);
    }
}
