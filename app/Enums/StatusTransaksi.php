<?php

namespace App\Enums;

/**
 * Status TRANSAKSI per kanal (ERD v1.1, "Aturan nilai kolom"):
 * walk-in langsung selesai; COD diproses → dijemput → diantar → selesai (atau dibatalkan dari diproses);
 * canvassing menunggu_verifikasi → tervalidasi / ditolak. Yang diverifikasi hanya pembayarannya, bukan penjualannya,
 * sehingga labelnya menyebut pembayaran (Desember 2026).
 */
enum StatusTransaksi: string
{
    case Diproses = 'diproses';
    case Dijemput = 'dijemput';
    case Diantar = 'diantar';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Tervalidasi = 'tervalidasi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Diproses => 'Diproses',
            self::Dijemput => 'Dijemput',
            self::Diantar => 'Diantar',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
            self::MenungguVerifikasi => 'Menunggu verifikasi pembayaran',
            self::Tervalidasi => 'Pembayaran sesuai',
            self::Ditolak => 'Pembayaran tidak sesuai',
        };
    }

    /**
     * Transisi COD yang diizinkan (ERD v1.1): hanya maju berurutan, dan batal hanya dari `diproses`.
     */
    public function bolehBerubahKe(self $statusBaru): bool
    {
        return $statusBaru === $this->statusBerikutnyaCod()
            || ($this === self::Diproses && $statusBaru === self::Dibatalkan);
    }

    /**
     * Langkah maju COD berikutnya; null bila status sudah berakhir atau bukan status COD yang berjalan.
     */
    public function statusBerikutnyaCod(): ?self
    {
        return match ($this) {
            self::Diproses => self::Dijemput,
            self::Dijemput => self::Diantar,
            self::Diantar => self::Selesai,
            default => null,
        };
    }

    /**
     * Status yang dihitung sebagai pendapatan dan transaksi sah (PRD §6): walk-in/COD selesai, canvassing tervalidasi.
     *
     * @return list<self>
     */
    public static function dihitungDiLaporan(): array
    {
        return [self::Selesai, self::Tervalidasi];
    }
}
