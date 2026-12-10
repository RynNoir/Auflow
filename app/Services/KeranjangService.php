<?php

namespace App\Services;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Katalog produk dan isi keranjang untuk walk-in, COD manual, pesanan online, dan API (PRD §6).
 *
 * Harga selalu dibaca dari config/auflow.php; harga dari browser atau aplikasi tidak pernah dipakai.
 */
class KeranjangService
{
    public const ISI_ULANG = 'isi_ulang';

    /**
     * Batas jumlah galon per transaksi yang dicatat staf.
     */
    public const MAKSIMAL_STAF = 500;

    /**
     * Batas jumlah galon per pesanan online pelanggan.
     */
    public const MAKSIMAL_ONLINE = 20;

    /**
     * Produk yang dijual di sebuah kanal, beserta harganya di kanal itu.
     *
     * @return array<string, array{nama: string, jenis: JenisItem, harga: int}>
     */
    public function katalog(Kanal $kanal): array
    {
        $katalog = [
            self::ISI_ULANG => [
                'nama' => __('Air isi ulang'),
                'jenis' => JenisItem::IsiUlang,
                'harga' => (int) config($kanal === Kanal::WalkIn ? 'auflow.harga.walk_in' : 'auflow.harga.cod'),
            ],
        ];

        /** @var array<string, array{nama: string, harga: int}> $galonBaru */
        $galonBaru = config('auflow.galon_baru', []);

        foreach ($galonBaru as $kode => $produk) {
            $katalog[$kode] = [
                'nama' => $produk['nama'],
                'jenis' => JenisItem::GalonBaru,
                'harga' => $produk['harga'],
            ];
        }

        return $katalog;
    }

    /**
     * Periksa isi keranjang (kode produk => jumlah) lalu hitung harganya. Produk berjumlah 0 atau kosong diabaikan.
     *
     * @param  array<array-key, mixed>  $keranjang
     * @param  string  $kolom  Nama kolom untuk pesan validasi
     * @return list<array{produk: string, nama: string, jenis: JenisItem, jumlah: int, harga_satuan: int, subtotal: int}>
     *
     * @throws ValidationException
     */
    public function hitung(array $keranjang, Kanal $kanal, int $maksimal, string $kolom = 'keranjang'): array
    {
        $katalog = $this->katalog($kanal);
        $rincian = [];

        foreach ($keranjang as $kode => $nilai) {
            if (! isset($katalog[$kode])) {
                throw ValidationException::withMessages([$kolom => __('Produk yang dipilih tidak tersedia.')]);
            }

            if ($nilai === null || $nilai === '') {
                continue;
            }

            $jumlah = is_int($nilai) || is_string($nilai) ? filter_var($nilai, FILTER_VALIDATE_INT) : false;

            if ($jumlah === false || $jumlah < 0) {
                throw ValidationException::withMessages([$kolom => __('Jumlah galon harus berupa bilangan bulat, minimal 0.')]);
            }

            if ($jumlah === 0) {
                continue;
            }

            $rincian[] = [
                'produk' => (string) $kode,
                'nama' => $katalog[$kode]['nama'],
                'jenis' => $katalog[$kode]['jenis'],
                'jumlah' => $jumlah,
                'harga_satuan' => $katalog[$kode]['harga'],
                'subtotal' => $jumlah * $katalog[$kode]['harga'],
            ];
        }

        $total = array_sum(array_column($rincian, 'jumlah'));

        if ($total < 1) {
            throw ValidationException::withMessages([$kolom => __('Pilih minimal 1 galon.')]);
        }

        if ($total > $maksimal) {
            throw ValidationException::withMessages([
                $kolom => __('Jumlah galon maksimal :maks per transaksi.', ['maks' => $maksimal]),
            ]);
        }

        return $rincian;
    }

    /**
     * Isi jumlah, total, dan jenis item transaksi dari keranjang, lalu simpan bersama rinciannya.
     * Harga mengikuti kanal transaksi.
     *
     * @param  array<array-key, mixed>  $keranjang
     *
     * @throws ValidationException
     */
    public function simpan(Transaksi $transaksi, array $keranjang, int $maksimal, string $kolom = 'keranjang'): Transaksi
    {
        $rincian = $this->hitung($keranjang, $transaksi->jenis_kanal, $maksimal, $kolom);
        $jenis = array_unique(array_column($rincian, 'jenis'), SORT_REGULAR);

        $transaksi->jenis_item = count($jenis) === 1 ? reset($jenis) : JenisItem::Campuran;
        $transaksi->jumlah_galon = array_sum(array_column($rincian, 'jumlah'));
        $transaksi->total_harga = array_sum(array_column($rincian, 'subtotal'));

        return DB::transaction(function () use ($transaksi, $rincian): Transaksi {
            $transaksi->save();

            foreach ($rincian as $baris) {
                $detail = new DetailTransaksi;
                $detail->transaksi_id = $transaksi->id;
                $detail->produk = $baris['produk'];
                $detail->nama = $baris['nama'];
                $detail->jumlah = $baris['jumlah'];
                $detail->harga_satuan = $baris['harga_satuan'];
                $detail->subtotal = $baris['subtotal'];
                $detail->save();
            }

            return $transaksi;
        });
    }
}
