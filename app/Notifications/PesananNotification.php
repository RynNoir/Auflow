<?php

namespace App\Notifications;

use App\Models\Transaksi;
use Illuminate\Notifications\Notification;

/**
 * Dasar notifikasi pesanan COD di tabel `notifications` (US-30, PRD §7.I).
 *
 * Dikirim langsung (tanpa antrean) dari StatusPesananService di dalam transaksi database yang sama,
 * sehingga ikut batal bila perubahan pesanan gagal. Isi sengaja minimal: tanpa nama, nomor HP, atau alamat.
 */
abstract class PesananNotification extends Notification
{
    public readonly int $transaksiId;

    public readonly int $jumlahGalon;

    /**
     * Misalnya "3 galon" atau "2 isi ulang + 1 galon baru".
     */
    public readonly string $isi;

    public readonly string $status;

    public function __construct(Transaksi $pesanan)
    {
        $this->transaksiId = $pesanan->id;
        $this->jumlahGalon = $pesanan->jumlah_galon;
        $this->isi = $pesanan->ringkasanGalon();
        $this->status = $pesanan->status->value;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    abstract protected function judul(): string;

    abstract protected function pesan(): string;

    /**
     * @return array{transaksi_id: int, jumlah_galon: int, status: string, judul: string, pesan: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'transaksi_id' => $this->transaksiId,
            'jumlah_galon' => $this->jumlahGalon,
            'status' => $this->status,
            'judul' => $this->judul(),
            'pesan' => $this->pesan(),
        ];
    }
}
