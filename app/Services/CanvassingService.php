<?php

namespace App\Services;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Catatan penjualan canvassing oleh Kurir: pencatatan dan perbaikan catatan yang ditolak Kasir (PRD §6, §7.F).
 *
 * Total selalu dihitung dari config/auflow.php dan tidak ada data pelanggan yang disimpan.
 * Verifikasi oleh Kasir ada di VerifikasiCanvassingService.
 */
class CanvassingService
{
    public const JUMLAH_MAKSIMAL = 500;

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function catat(User $kurir, int $jumlahGalon, MetodePembayaran $metode): Transaksi
    {
        $this->pastikanKurirCabangAktif($kurir);
        $this->pastikanJumlah($jumlahGalon);

        return DB::transaction(function () use ($kurir, $jumlahGalon, $metode): Transaksi {
            $catatan = new Transaksi;
            $catatan->cabang_id = (int) $kurir->cabang_id;
            $catatan->kurir_id = $kurir->id;
            $catatan->jenis_kanal = Kanal::Canvassing;
            $catatan->jenis_item = JenisItem::IsiUlang;
            $catatan->status = StatusTransaksi::MenungguVerifikasi;
            $catatan->tanggal = CarbonImmutable::today();
            $catatan->dicatat_oleh = $kurir->id;
            $this->isi($catatan, $jumlahGalon, $metode);
            $catatan->save();

            $this->catatRiwayat($catatan, null, $kurir);

            return $catatan;
        });
    }

    /**
     * Perbaiki catatan yang ditolak, lalu kembalikan ke antrean verifikasi Kasir. Tanggal penjualan tidak berubah.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function perbaiki(Transaksi $catatan, User $kurir, int $jumlahGalon, MetodePembayaran $metode): Transaksi
    {
        $this->pastikanKurirCabangAktif($kurir);
        $this->pastikanJumlah($jumlahGalon);

        return DB::transaction(function () use ($catatan, $kurir, $jumlahGalon, $metode): Transaksi {
            $terkunci = Transaksi::query()->lockForUpdate()->findOrFail($catatan->id);

            if ($terkunci->jenis_kanal !== Kanal::Canvassing
                || $terkunci->kurir_id !== $kurir->id
                || $terkunci->cabang_id !== $kurir->cabang_id) {
                throw $this->aksesDitolak();
            }

            if ($terkunci->status !== StatusTransaksi::Ditolak) {
                throw ValidationException::withMessages([
                    'status' => __('Hanya catatan dengan pembayaran tidak sesuai yang bisa diperbaiki.'),
                ]);
            }

            $keterangan = __('Diperbaiki kurir dari :jumlahLama galon (:metodeLama) menjadi :jumlahBaru galon (:metodeBaru).', [
                'jumlahLama' => $terkunci->jumlah_galon,
                'metodeLama' => $terkunci->metode_bayar->label(),
                'jumlahBaru' => $jumlahGalon,
                'metodeBaru' => $metode->label(),
            ]);

            $terkunci->status = StatusTransaksi::MenungguVerifikasi;
            $terkunci->diverifikasi_oleh = null;
            $this->isi($terkunci, $jumlahGalon, $metode);
            $terkunci->save();

            $this->catatRiwayat($terkunci, StatusTransaksi::Ditolak, $kurir, $keterangan);

            return $terkunci;
        });
    }

    private function isi(Transaksi $catatan, int $jumlahGalon, MetodePembayaran $metode): void
    {
        $catatan->jumlah_galon = $jumlahGalon;
        $catatan->total_harga = $jumlahGalon * (int) config('auflow.harga.cod');
        $catatan->metode_bayar = $metode;
    }

    private function catatRiwayat(Transaksi $catatan, ?StatusTransaksi $statusLama, User $kurir, ?string $keterangan = null): void
    {
        $riwayat = new RiwayatStatus;
        $riwayat->transaksi_id = $catatan->id;
        $riwayat->status_lama = $statusLama;
        $riwayat->status_baru = $catatan->status;
        $riwayat->diubah_oleh_staff = $kurir->id;
        $riwayat->diubah_oleh_pelanggan = null;
        $riwayat->catatan = $keterangan;
        $riwayat->save();
    }

    /**
     * @throws AuthorizationException
     */
    private function pastikanKurirCabangAktif(User $kurir): void
    {
        if ($kurir->role !== Role::Kurir || ! $kurir->is_active || ! $kurir->cabang?->is_active) {
            throw $this->aksesDitolak();
        }
    }

    /**
     * @throws ValidationException
     */
    private function pastikanJumlah(int $jumlahGalon): void
    {
        if ($jumlahGalon < 1 || $jumlahGalon > self::JUMLAH_MAKSIMAL) {
            throw ValidationException::withMessages([
                'jumlah' => __('Jumlah galon harus antara 1 dan :maks.', ['maks' => self::JUMLAH_MAKSIMAL]),
            ]);
        }
    }

    private function aksesDitolak(): AuthorizationException
    {
        return new AuthorizationException(__('Anda tidak berhak mengelola catatan canvassing ini.'));
    }
}
