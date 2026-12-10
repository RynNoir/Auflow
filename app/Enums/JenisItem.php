<?php

namespace App\Enums;

/**
 * Ringkasan isi transaksi; rinciannya per produk ada di DetailTransaksi.
 */
enum JenisItem: string
{
    case IsiUlang = 'isi_ulang';
    case GalonBaru = 'galon_baru';
    case Campuran = 'campuran';

    public function label(): string
    {
        return match ($this) {
            self::IsiUlang => 'Air isi ulang',
            self::GalonBaru => 'Galon baru',
            self::Campuran => 'Campuran',
        };
    }
}
