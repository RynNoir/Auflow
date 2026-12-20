<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PelangganFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Akun pelanggan website (ERD: PELANGGAN), terpisah dari akun staf di `users`.
 * Login memakai guard `pelanggan`.
 *
 * @property int $id
 * @property string $nama
 * @property string|null $no_hp
 * @property string|null $email
 * @property string|null $google_id
 * @property string|null $google_avatar
 * @property string|null $password
 * @property bool $wajib_ganti_password
 * @property string|null $alamat
 * @property int|null $disimpan_oleh
 * @property CarbonImmutable|null $nomor_dikonfirmasi_pada
 * @property string|null $kode_konfirmasi
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('pelanggan')]
#[Fillable(['nama', 'no_hp', 'email', 'alamat'])]
#[Hidden(['password', 'remember_token', 'kode_konfirmasi'])]
class Pelanggan extends Authenticatable
{
    /** @use HasFactory<PelangganFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'nomor_dikonfirmasi_pada' => 'datetime',
            'wajib_ganti_password' => 'boolean',
        ];
    }

    /**
     * Apakah akun memiliki kata sandi (akun nomor HP, bukan akun Google murni).
     */
    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    /**
     * Sudah menjadi akun yang bisa login. Data yang baru disimpan staf belum punya password maupun Google.
     */
    public function punyaAkun(): bool
    {
        return $this->hasPassword() || filled($this->google_id);
    }

    /**
     * Staf sudah memastikan bahwa akun ini milik pemilik nomor HP-nya (US-33).
     */
    public function nomorDikonfirmasi(): bool
    {
        return $this->nomor_dikonfirmasi_pada !== null;
    }

    /**
     * Huruf pertama nama untuk avatar inisial.
     */
    public function avatarInitial(): string
    {
        return Str::upper(Str::substr(trim($this->nama), 0, 1)) ?: '?';
    }

    /**
     * URL foto profil Google, atau null jika login bukan via Google.
     */
    public function googleAvatarUrl(): ?string
    {
        return $this->google_avatar ?: null;
    }
}
