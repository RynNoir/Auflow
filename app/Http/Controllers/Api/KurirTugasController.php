<?php

namespace App\Http\Controllers\Api;

use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateStatusTugasRequest;
use App\Http\Resources\Api\TransaksiResource;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\QrCodeService;
use App\Services\StatusPesananService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KurirTugasController extends Controller
{
    public function __construct(
        private readonly StatusPesananService $statusPesananService,
        private readonly QrCodeService $qrCodeService,
    ) {}

    /**
     * Daftar tugas pengiriman COD yang ditugaskan kepada kurir login (US-26, US-27).
     */
    public function index(Request $request): JsonResponse
    {
        $kurir = $this->kurirAktifCabangAktif($request);

        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'aktif';

        $statusAktif = [
            StatusTransaksi::Diproses,
            StatusTransaksi::Dijemput,
            StatusTransaksi::Diantar,
        ];
        $statusRiwayat = [
            StatusTransaksi::Selesai,
            StatusTransaksi::Dibatalkan,
        ];

        $baseQuery = $this->queryTugasKurir($kurir);
        $jumlahAktif = (clone $baseQuery)->whereIn('status', $statusAktif)->count();

        $tugasList = (clone $baseQuery)
            ->with(['cabang', 'detail'])
            ->whereIn('status', $tab === 'riwayat' ? $statusRiwayat : $statusAktif)
            ->orderBy('id', $tab === 'riwayat' ? 'desc' : 'asc')
            ->get();

        $cabang = $kurir->cabang;
        $qrUrl = $cabang !== null ? $this->qrCodeService->getQrCodeUrl($cabang) : null;

        return response()->json([
            'data' => TransaksiResource::collection($tugasList),
            'meta' => [
                'tab' => $tab,
                'jumlah_aktif' => $jumlahAktif,
                'qr_url' => $qrUrl,
            ],
        ]);
    }

    /**
     * Perbarui status pengantaran COD secara berurutan oleh kurir pemilik tugas (US-27).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateStatus(UpdateStatusTugasRequest $request, Transaksi $transaksi): JsonResponse
    {
        $kurir = $this->kurirAktifCabangAktif($request);

        if (
            $transaksi->jenis_kanal !== Kanal::Cod
            || $transaksi->cabang_id !== $kurir->cabang_id
            || $transaksi->kurir_id !== $kurir->id
        ) {
            abort(403, __('Anda tidak berhak mengelola pesanan ini.'));
        }

        $statusTujuan = StatusTransaksi::from($request->string('status')->toString());
        $catatan = null;

        if ($statusTujuan === StatusTransaksi::Selesai) {
            if (! $request->boolean('pembayaran_dikonfirmasi')) {
                throw ValidationException::withMessages([
                    'pembayaran_dikonfirmasi' => [__('Konfirmasi pembayaran dulu sebelum menyelesaikan pesanan.')],
                ]);
            }

            $catatan = $transaksi->metode_bayar === MetodePembayaran::Qr
                ? 'Bukti pembayaran QR dikonfirmasi kurir.'
                : 'Pembayaran tunai diterima kurir.';
        }

        $hasil = $this->statusPesananService->ubahStatus($transaksi, $statusTujuan, $kurir, $catatan);
        $hasil->load(['cabang', 'detail']);

        $pesan = $hasil->status === StatusTransaksi::Selesai
            ? __('Pesanan #COD-:id selesai.', ['id' => $hasil->id])
            : __('Pesanan #COD-:id kini berstatus :status.', ['id' => $hasil->id, 'status' => $hasil->status->label()]);

        return response()->json([
            'message' => $pesan,
            'data' => new TransaksiResource($hasil),
        ]);
    }

    /**
     * @return Builder<Transaksi>
     */
    private function queryTugasKurir(User $kurir): Builder
    {
        return Transaksi::query()
            ->where('jenis_kanal', Kanal::Cod)
            ->where('cabang_id', $kurir->cabang_id)
            ->where('kurir_id', $kurir->id);
    }

    private function kurirAktifCabangAktif(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User || $user->role !== Role::Kurir || ! $user->canAccessStaffApi()) {
            abort(403, __('Hanya kurir aktif yang dapat mengakses daftar tugas pengiriman.'));
        }

        $user->loadMissing('cabang');

        if (! $user->cabang || ! $user->cabang->is_active) {
            abort(403, __('Cabang Anda sedang tidak aktif. Tugas tidak dapat dimuat.'));
        }

        return $user;
    }
}
