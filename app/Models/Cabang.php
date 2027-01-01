<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\CabangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property string $alamat
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $no_telepon
 * @property string|null $jam_operasional
 * @property bool $is_tutup_sementara
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('cabang')]
#[Fillable(['nama', 'alamat', 'latitude', 'longitude', 'no_telepon', 'jam_operasional', 'is_tutup_sementara', 'is_active'])]
class Cabang extends Model
{
    /** @use HasFactory<CabangFactory> */
    use HasFactory;

    public const ZONA_WAKTU = 'Asia/Jakarta';

    /**
     * @var list<string>
     */
    private const HARI_MINGGU = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_tutup_sementara' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    /**
     * Tentukan status buka/tutup cabang berdasarkan jam operasional di zona waktu Asia/Jakarta.
     * Mengembalikan null jika data jam operasional belum tersedia.
     */
    public function isSedangBuka(?CarbonInterface $waktu = null): ?bool
    {
        if ($this->is_tutup_sementara) {
            return false;
        }

        $rentang = $this->parseJamOperasional();
        if ($rentang === null) {
            return null;
        }

        $sekarang = ($waktu ? CarbonImmutable::instance($waktu) : CarbonImmutable::now(self::ZONA_WAKTU))
            ->setTimezone(self::ZONA_WAKTU);

        $menitSekarang = ((int) $sekarang->format('H')) * 60 + (int) $sekarang->format('i');

        return $menitSekarang >= $rentang['buka'] && $menitSekarang < $rentang['tutup'];
    }

    /**
     * Label status operasional singkat.
     */
    public function statusOperasionalLabel(?CarbonInterface $waktu = null): string
    {
        if ($this->is_tutup_sementara) {
            return 'Tutup';
        }

        return match ($this->isSedangBuka($waktu)) {
            true => 'Buka',
            false => 'Tutup',
            null => 'Belum tersedia',
        };
    }

    /**
     * Label ringkas jam operasional untuk tampilan UI.
     */
    public function jamOperasionalLabel(): string
    {
        if ($this->is_tutup_sementara) {
            return 'Tutup sementara';
        }

        $ringkas = $this->jamOperasionalRingkas();

        if ($ringkas === 'Belum tersedia') {
            return 'Belum tersedia';
        }

        return "Setiap hari, {$ringkas}";
    }

    /**
     * Format jam operasional ringkas (contoh: "08.00 – 22.00 WIB").
     */
    public function jamOperasionalRingkas(): string
    {
        if ($this->is_tutup_sementara) {
            return 'Tutup sementara';
        }

        $buka = $this->jamBuka();
        $tutup = $this->jamTutup();

        if ($buka === null || $tutup === null) {
            return 'Belum tersedia';
        }

        return str_replace(':', '.', $buka).' – '.str_replace(':', '.', $tutup).' WIB';
    }

    /**
     * Jam buka dalam format HH:MM (contoh: "08:00"), atau null jika belum diatur.
     */
    public function jamBuka(): ?string
    {
        $rentang = $this->parseJamOperasional();
        if ($rentang === null) {
            return null;
        }

        return sprintf('%02d:%02d', intdiv($rentang['buka'], 60), $rentang['buka'] % 60);
    }

    /**
     * Jam tutup dalam format HH:MM (contoh: "22:00"), atau null jika belum diatur.
     */
    public function jamTutup(): ?string
    {
        $rentang = $this->parseJamOperasional();
        if ($rentang === null) {
            return null;
        }

        return sprintf('%02d:%02d', intdiv($rentang['tutup'], 60), $rentang['tutup'] % 60);
    }

    /**
     * Jadwal operasional per hari untuk ditampilkan pada detail cabang.
     *
     * @return list<array{hari: string, jam: string, aktif: bool}>
     */
    public function jadwalHarian(): array
    {
        $jam = $this->is_tutup_sementara
            ? 'Tutup sementara'
            : (blank($this->jam_operasional) ? 'Belum tersedia' : str_replace(':', '.', trim((string) $this->jam_operasional)).' WIB');

        $aktif = ! $this->is_tutup_sementara && filled($this->jam_operasional);

        return array_map(
            fn (string $hari): array => [
                'hari' => $hari,
                'jam' => $jam,
                'aktif' => $aktif,
            ],
            self::HARI_MINGGU
        );
    }

    /**
     * Daftar tautan WhatsApp dari nomor telepon cabang (mendukung beberapa nomor dipisah '/').
     *
     * @return list<array{nomor: string, url: string}>
     */
    public function whatsappLinks(): array
    {
        if (blank($this->no_telepon)) {
            return [];
        }

        $pesan = rawurlencode("Halo {$this->nama} CV. Aufa, saya ingin menanyakan layanan air galon Auflow.");
        $hasil = [];

        foreach (explode('/', (string) $this->no_telepon) as $bagian) {
            $label = trim($bagian);
            $internasional = self::nomorWhatsappInternasional($label);

            if ($internasional === null) {
                continue;
            }

            $hasil[] = [
                'nomor' => $label,
                'url' => "https://wa.me/{$internasional}?text={$pesan}",
            ];
        }

        return $hasil;
    }

    /**
     * Ubah nomor telepon Indonesia (0812..., 62812..., +62 812...) menjadi format `wa.me` (62812...).
     */
    public static function nomorWhatsappInternasional(string $nomor): ?string
    {
        $digit = preg_replace('/\D+/', '', $nomor) ?? '';

        if ($digit === '') {
            return null;
        }

        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        return str_starts_with($digit, '62') ? $digit : '62'.$digit;
    }

    /**
     * Tautan WhatsApp utama cabang (nomor pertama).
     */
    public function whatsappUrl(): ?string
    {
        return $this->whatsappLinks()[0]['url'] ?? null;
    }

    /**
     * Tautan petunjuk arah Google Maps menggunakan koordinat cabang.
     */
    public function googleMapsUrl(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        $lat = (float) $this->latitude;
        $lng = (float) $this->longitude;

        return "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}";
    }

    /**
     * @return array{buka: int, tutup: int}|null
     */
    private function parseJamOperasional(): ?array
    {
        if (blank($this->jam_operasional)) {
            return null;
        }

        if (! preg_match('/^\s*(\d{1,2})[:.](\d{2})\s*[-–]\s*(\d{1,2})[:.](\d{2})\s*$/', (string) $this->jam_operasional, $matches)) {
            return null;
        }

        $jamBuka = (int) $matches[1];
        $menitBuka = (int) $matches[2];
        $jamTutup = (int) $matches[3];
        $menitTutup = (int) $matches[4];

        if ($jamBuka > 23 || $menitBuka > 59 || $jamTutup > 24 || $menitTutup > 59) {
            return null;
        }

        return [
            'buka' => $jamBuka * 60 + $menitBuka,
            'tutup' => $jamTutup * 60 + $menitTutup,
        ];
    }
}
