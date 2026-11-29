<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PengeluaranFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ERD v1.1: PENGELUARAN. Dicatat Admin Cabang (PRD §6); `user_id` adalah penginput asli dan tidak berubah saat diedit.
 *
 * @property int $id
 * @property int $cabang_id
 * @property int $user_id
 * @property string $kategori
 * @property int $jumlah
 * @property CarbonImmutable $tanggal
 * @property string|null $keterangan
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('pengeluaran')]
class Pengeluaran extends Model
{
    /** @use HasFactory<PengeluaranFactory> */
    use HasFactory;

    /**
     * Kategori yang wajib disertai keterangan.
     */
    public const KATEGORI_LAIN_LAIN = 'lain_lain';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'tanggal' => 'date',
        ];
    }

    /**
     * Daftar kategori resmi dari `config/auflow.php`, berupa kunci => label.
     *
     * @return array<string, string>
     */
    public static function daftarKategori(): array
    {
        /** @var array<string, string> $kategori */
        $kategori = config('auflow.pengeluaran.kategori', []);

        return $kategori;
    }

    public function labelKategori(): string
    {
        return self::daftarKategori()[$this->kategori] ?? $this->kategori;
    }

    /**
     * Pengeluaran dalam satu bulan kalender.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dalamBulan(Builder $query, CarbonInterface $bulan): void
    {
        // Batas awal/akhir hari agar benar baik di kolom DATE (MariaDB) maupun nilai tanggal-jam (SQLite di tes).
        $query->whereBetween('tanggal', [
            $bulan->copy()->startOfMonth()->startOfDay()->toDateTimeString(),
            $bulan->copy()->endOfMonth()->endOfDay()->toDateTimeString(),
        ]);
    }

    /**
     * @return BelongsTo<Cabang, $this>
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penginput(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
