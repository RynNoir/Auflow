<?php

namespace App\Enums;

/**
 * Peran akun staf (ERD: USER_STAFF.role). Pelanggan memakai tabel dan guard terpisah.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case AdminCabang = 'admin_cabang';
    case Kasir = 'kasir';
    case Kurir = 'kurir';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminCabang => 'Admin Cabang',
            self::Kasir => 'Kasir',
            self::Kurir => 'Kurir',
        };
    }

    /**
     * Super Admin bekerja lintas cabang; peran lain wajib terikat pada satu cabang.
     */
    public function requiresCabang(): bool
    {
        return $this !== self::SuperAdmin;
    }

    /**
     * Website staf untuk Super Admin, Admin Cabang, dan Kasir (PRD v1.2 §4). Kurir hanya memakai aplikasi Android.
     */
    public function canAccessWeb(): bool
    {
        return $this !== self::Kurir;
    }

    /**
     * Aplikasi Android (REST API) hanya untuk Kasir dan Kurir (PRD v1.2 §4, §7.J).
     */
    public function canAccessApi(): bool
    {
        return in_array($this, [self::Kasir, self::Kurir], true);
    }
}
