<?php

namespace App\Services;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Models\Transaksi;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Rincian penjualan per produk untuk dasbor dan laporan, agar isi ulang dan galon baru tidak tercampur.
 *
 * Transaksi tanpa baris `detail_transaksi` (canvassing) dihitung dari `jenis_item` dan `jumlah_galon`-nya.
 */
class PenjualanProdukService
{
    /**
     * Penjualan transaksi selesai per produk, cabang, dan kanal. Null pada `$cabangId` berarti semua cabang.
     *
     * @return Collection<int, array{cabang_id: int, kanal: Kanal, produk: string, jumlah: int, pendapatan: int}>
     */
    public function perProduk(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId = null): Collection
    {
        return $this->denganDetail(
            Transaksi::query()
                ->sah()
                ->antaraTanggal($dari, $sampai)
                ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId)),
        )
            ->toBase()
            ->selectRaw('cabang_id, jenis_kanal, COALESCE(detail_transaksi.produk, jenis_item) as kode_produk,
                SUM(COALESCE(detail_transaksi.jumlah, jumlah_galon)) as total_jumlah,
                SUM(COALESCE(detail_transaksi.subtotal, total_harga)) as total_pendapatan')
            ->groupByRaw('cabang_id, jenis_kanal, COALESCE(detail_transaksi.produk, jenis_item)')
            ->get()
            ->map(fn (object $baris): array => [
                'cabang_id' => (int) $baris->cabang_id,
                'kanal' => Kanal::from($baris->jenis_kanal),
                'produk' => (string) $baris->kode_produk,
                'jumlah' => (int) $baris->total_jumlah,
                'pendapatan' => (int) $baris->total_pendapatan,
            ])
            ->values();
    }

    /**
     * Gabungkan hasil perProduk() menjadi daftar "Produk terjual": isi ulang lebih dulu, lalu galon baru terbanyak.
     *
     * @param  Collection<int, array{cabang_id: int, kanal: Kanal, produk: string, jumlah: int, pendapatan: int}>  $perProduk
     * @return list<array{produk: string, nama: string, jumlah: int, pendapatan: int}>
     */
    public function daftarProduk(Collection $perProduk): array
    {
        return array_values($perProduk
            ->groupBy('produk')
            ->map(fn (Collection $baris, string $kode): array => [
                'produk' => $kode,
                'nama' => $this->namaProduk($kode),
                'jumlah' => (int) $baris->sum('jumlah'),
                'pendapatan' => (int) $baris->sum('pendapatan'),
            ])
            ->sort(fn (array $a, array $b): int => [$b['produk'] === KeranjangService::ISI_ULANG, $b['jumlah'], $a['nama']]
                <=> [$a['produk'] === KeranjangService::ISI_ULANG, $a['jumlah'], $b['nama']])
            ->all());
    }

    /**
     * Pisahkan jumlah isi ulang dan galon baru dari hasil perProduk().
     *
     * @param  Collection<int, array{cabang_id: int, kanal: Kanal, produk: string, jumlah: int, pendapatan: int}>  $perProduk
     * @return array{isiUlang: int, galonBaru: int}
     */
    public function pisahGalon(Collection $perProduk): array
    {
        return [
            'isiUlang' => (int) $perProduk->where('produk', KeranjangService::ISI_ULANG)->sum('jumlah'),
            'galonBaru' => (int) $perProduk->where('produk', '!=', KeranjangService::ISI_ULANG)->sum('jumlah'),
        ];
    }

    /**
     * Jumlah galon baru per kelompok (misalnya per hari atau per kurir) dari query transaksi yang sudah difilter.
     *
     * @param  Builder<Transaksi>  $transaksi
     * @param  'kurir_id'|'DATE(tanggal)'  $kelompok  Ekspresi SQL tetap dari kode, bukan input pengguna
     * @return Collection<array-key, int>
     */
    public function galonBaruPer(Builder $transaksi, string $kelompok): Collection
    {
        return $this->denganDetail($transaksi)
            ->toBase()
            ->selectRaw("{$kelompok} as kelompok, SUM(CASE
                WHEN detail_transaksi.id IS NULL AND jenis_item = ? THEN jumlah_galon
                WHEN detail_transaksi.produk <> ? THEN detail_transaksi.jumlah
                ELSE 0 END) as galon_baru", [JenisItem::GalonBaru->value, KeranjangService::ISI_ULANG])
            ->groupByRaw($kelompok)
            ->get()
            ->mapWithKeys(fn (object $baris): array => [$baris->kelompok => (int) $baris->galon_baru]);
    }

    /**
     * @param  Builder<Transaksi>  $transaksi
     * @return Builder<Transaksi>
     */
    private function denganDetail(Builder $transaksi): Builder
    {
        return $transaksi->leftJoin('detail_transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id');
    }

    private function namaProduk(string $kode): string
    {
        return match ($kode) {
            KeranjangService::ISI_ULANG => JenisItem::IsiUlang->label(),
            JenisItem::GalonBaru->value => __('Galon baru (jenis lama)'),
            default => (string) config("auflow.galon_baru.{$kode}.nama", $kode),
        };
    }
}
