<?php

namespace App\Http\Controllers\Api;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCanvassingRequest;
use App\Http\Requests\Api\StoreCodRequest;
use App\Http\Requests\Api\StoreWalkInRequest;
use App\Http\Resources\Api\TransaksiResource;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\DataPelangganService;
use App\Services\KeranjangService;
use App\Services\StatusPesananService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly StatusPesananService $statusPesananService,
        private readonly KeranjangService $keranjangService,
        private readonly DataPelangganService $dataPelanggan,
    ) {}

    /**
     * Katalog produk beserta harga walk-in dan COD untuk form di aplikasi Android.
     */
    public function katalog(): JsonResponse
    {
        $cod = $this->keranjangService->katalog(Kanal::Cod);

        return response()->json([
            'data' => collect($this->keranjangService->katalog(Kanal::WalkIn))
                ->map(fn (array $produk, string $kode): array => [
                    'produk' => $kode,
                    'nama' => $produk['nama'],
                    'jenis_item' => $produk['jenis']->value,
                    'harga_walk_in' => $produk['harga'],
                    'harga_cod' => $cod[$kode]['harga'],
                ])
                ->values(),
        ]);
    }

    /**
     * Simpan transaksi walk-in & galon baru oleh Kasir (PRD §7.C, §7.J).
     *
     * @throws ValidationException
     */
    public function storeWalkIn(StoreWalkInRequest $request): JsonResponse
    {
        $kasir = $this->stafAktifCabangAktif($request, Role::Kasir);

        $metodeEnum = MetodePembayaran::from($request->string('metode_bayar')->toString());

        $transaksi = new Transaksi;
        $transaksi->cabang_id = (int) $kasir->cabang_id;
        $transaksi->pelanggan_id = null;
        $transaksi->kurir_id = null;
        $transaksi->jenis_kanal = Kanal::WalkIn;
        $transaksi->metode_bayar = $metodeEnum;
        $transaksi->status = StatusTransaksi::Selesai;
        $transaksi->tanggal = CarbonImmutable::today();
        $transaksi->nama_pemesan = null;
        $transaksi->no_hp_pemesan = null;
        $transaksi->alamat_antar = null;
        $transaksi->dicatat_oleh = (int) $kasir->id;
        $transaksi->diverifikasi_oleh = null;
        $this->keranjangService->simpan($transaksi, $request->keranjang(), KeranjangService::MAKSIMAL_STAF, 'items');

        $transaksi->load(['cabang', 'detail']);

        return response()->json([
            'message' => __('Transaksi walk-in berhasil disimpan.'),
            'data' => new TransaksiResource($transaksi),
        ], 201);
    }

    /**
     * Simpan pesanan COD manual oleh Kasir (PRD §7.D, §7.J).
     */
    public function storeCod(StoreCodRequest $request): JsonResponse
    {
        $kasir = $this->stafAktifCabangAktif($request, Role::Kasir);

        $metodeEnum = MetodePembayaran::from($request->string('metode_bayar')->toString());

        $pesanan = DB::transaction(function () use ($kasir, $request, $metodeEnum): Transaksi {
            $transaksi = new Transaksi;
            $transaksi->cabang_id = (int) $kasir->cabang_id;
            $transaksi->pelanggan_id = $this->dataPelanggan->simpanDariStaf(
                $kasir,
                trim($request->string('nama_pemesan')->toString()),
                $request->string('no_hp_pemesan')->toString(),
                trim($request->string('alamat_antar')->toString()),
            )->id;
            $transaksi->kurir_id = null;
            $transaksi->jenis_kanal = Kanal::Cod;
            $transaksi->metode_bayar = $metodeEnum;
            $transaksi->status = StatusTransaksi::Diproses;
            $transaksi->tanggal = CarbonImmutable::today();
            $transaksi->nama_pemesan = trim($request->string('nama_pemesan')->toString());
            $transaksi->no_hp_pemesan = trim($request->string('no_hp_pemesan')->toString());
            $transaksi->alamat_antar = trim($request->string('alamat_antar')->toString());
            $transaksi->lokasi_antar = $request->filled('lokasi_antar') ? $request->string('lokasi_antar')->toString() : null;
            $transaksi->dicatat_oleh = (int) $kasir->id;
            $transaksi->diverifikasi_oleh = null;
            $this->keranjangService->simpan($transaksi, $request->keranjang(), KeranjangService::MAKSIMAL_STAF, 'items');

            $this->statusPesananService->catatStatusAwal($transaksi, $kasir);

            return $transaksi;
        });

        $pesanan->load(['cabang', 'detail']);

        return response()->json([
            'message' => __('Pesanan COD Telepon/WA berhasil disimpan.'),
            'data' => new TransaksiResource($pesanan),
        ], 201);
    }

    /**
     * Simpan catatan penjualan canvassing oleh Kurir (PRD §7.F, §7.J).
     */
    public function storeCanvassing(StoreCanvassingRequest $request): JsonResponse
    {
        $kurir = $this->stafAktifCabangAktif($request, Role::Kurir);

        $jumlah = $request->integer('jumlah_galon');
        $hargaSatuan = (int) config('auflow.harga.cod', 7000);
        $totalHarga = $jumlah * $hargaSatuan;
        $metodeEnum = MetodePembayaran::from($request->string('metode_bayar')->toString());

        $catatan = DB::transaction(function () use ($kurir, $jumlah, $totalHarga, $metodeEnum): Transaksi {
            $transaksi = new Transaksi;
            $transaksi->cabang_id = (int) $kurir->cabang_id;
            $transaksi->pelanggan_id = null;
            $transaksi->kurir_id = (int) $kurir->id;
            $transaksi->jenis_kanal = Kanal::Canvassing;
            $transaksi->jenis_item = JenisItem::IsiUlang;
            $transaksi->jumlah_galon = $jumlah;
            $transaksi->total_harga = $totalHarga;
            $transaksi->metode_bayar = $metodeEnum;
            $transaksi->status = StatusTransaksi::MenungguVerifikasi;
            $transaksi->tanggal = CarbonImmutable::today();
            $transaksi->nama_pemesan = null;
            $transaksi->no_hp_pemesan = null;
            $transaksi->alamat_antar = null;
            $transaksi->dicatat_oleh = (int) $kurir->id;
            $transaksi->diverifikasi_oleh = null;
            $transaksi->save();

            $riwayat = new RiwayatStatus;
            $riwayat->transaksi_id = $transaksi->id;
            $riwayat->status_lama = null;
            $riwayat->status_baru = StatusTransaksi::MenungguVerifikasi;
            $riwayat->diubah_oleh_staff = (int) $kurir->id;
            $riwayat->diubah_oleh_pelanggan = null;
            $riwayat->catatan = null;
            $riwayat->save();

            return $transaksi;
        });

        $catatan->load('cabang');

        return response()->json([
            'message' => __('Catatan canvassing berhasil disimpan dan menunggu verifikasi pembayaran oleh kasir.'),
            'data' => new TransaksiResource($catatan),
        ], 201);
    }

    /**
     * Pastikan staf sesuai peran yang diizinkan, aktif, dan terikat pada cabang aktif.
     */
    private function stafAktifCabangAktif(Request $request, Role $peranWajib): User
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User || $user->role !== $peranWajib || ! $user->canAccessStaffApi()) {
            abort(403, __('Peran Anda tidak berhak melakukan operasi ini.'));
        }

        $user->loadMissing('cabang');

        if (! $user->cabang || ! $user->cabang->is_active) {
            abort(403, __('Cabang Anda sedang tidak aktif. Transaksi tidak dapat disimpan.'));
        }

        return $user;
    }
}
