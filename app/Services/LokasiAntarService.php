<?php

namespace App\Services;

use Closure;

/**
 * Tautan lokasi Google Maps (opsional) untuk pesanan antar, agar kurir mudah menemukan alamat pelanggan.
 *
 * Tautan bisa ditempel pelanggan atau staf, atau dibuat tombol "Gunakan lokasi saya" di browser. Hanya tautan https
 * dari domain Google Maps yang diterima, supaya kolom ini tidak bisa dipakai untuk mengirim tautan lain ke kurir.
 * Lokasi disimpan per pesanan saja, tidak di profil pelanggan.
 */
class LokasiAntarService
{
    public const PANJANG_MAKSIMAL = 500;

    public const PESAN_TIDAK_SAH = 'Tautan lokasi harus berupa tautan Google Maps (contoh: https://maps.app.goo.gl/...).';

    /**
     * Domain yang semua alamatnya adalah Google Maps.
     */
    private const DOMAIN_PETA = ['maps.app.goo.gl', 'maps.google.com', 'maps.google.co.id'];

    /**
     * Domain umum Google yang hanya diterima bila alamatnya diawali /maps.
     */
    private const DOMAIN_DENGAN_JALUR_MAPS = ['goo.gl', 'google.com', 'www.google.com', 'google.co.id', 'www.google.co.id'];

    /**
     * Ambil tautan dari teks yang ditempel. Teks bagikan Google Maps atau WhatsApp sering berisi nama tempat lalu
     * tautannya. Teks tanpa tautan dikembalikan apa adanya supaya validasi menolaknya dengan pesan yang jelas.
     */
    public function normalisasi(?string $teks): ?string
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return null;
        }

        if (preg_match('~https?://\S+~i', $teks, $cocok) === 1) {
            return rtrim($cocok[0], '.,;:!?)]}\'"');
        }

        return $teks;
    }

    public function sah(string $tautan): bool
    {
        if (strlen($tautan) > self::PANJANG_MAKSIMAL || filter_var($tautan, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $bagian = parse_url($tautan);

        if (! is_array($bagian) || strtolower($bagian['scheme'] ?? '') !== 'https' || isset($bagian['user']) || isset($bagian['port'])) {
            return false;
        }

        $host = strtolower($bagian['host'] ?? '');
        $jalur = $bagian['path'] ?? '';

        return in_array($host, self::DOMAIN_PETA, true)
            || (in_array($host, self::DOMAIN_DENGAN_JALUR_MAPS, true) && preg_match('~^/maps(/|$)~', $jalur) === 1);
    }

    /**
     * Aturan validasi untuk kolom lokasi. Normalisasi dulu input dengan {@see normalisasi()}.
     *
     * @return list<mixed>
     */
    public function rules(): array
    {
        return [
            'nullable',
            'string',
            'max:'.self::PANJANG_MAKSIMAL,
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && ! $this->sah($value)) {
                    $fail(__(self::PESAN_TIDAK_SAH));
                }
            },
        ];
    }
}
