<?php

namespace App\Http\Controllers\Api;

use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCanvassingRequest;
use App\Http\Resources\Api\TransaksiResource;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CanvassingService;
use App\Services\QrCodeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KurirCanvassingController extends Controller
{
    public function __construct(
        private readonly CanvassingService $canvassingService,
        private readonly QrCodeService $qrCodeService,
    ) {}

    /**
     * Daftar catatan canvassing milik kurir login (US-28).
     * Catatan dengan status `ditolak` (Pembayaran tidak sesuai) diurutkan paling atas agar segera diperbaiki.
     */
    public function index(Request $request): JsonResponse
    {
        $kurir = $this->kurirAktifCabangAktif($request);

        $baseQuery = $this->queryCatatanKurir($kurir);
        $jumlahDitolak = (clone $baseQuery)
            ->where('status', StatusTransaksi::Ditolak)
            ->count();

        $catatanList = (clone $baseQuery)
            ->with(['cabang', 'riwayatStatus'])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusTransaksi::Ditolak->value])
            ->orderByDesc('id')
            ->get();

        $data = $catatanList->map(function (Transaksi $catatan) use ($request): array {
            $resource = (new TransaksiResource($catatan))->toArray($request);
            $alasanTolak = $catatan->status === StatusTransaksi::Ditolak
                ? $catatan->riwayatStatus->last()?->catatan
                : null;

            return [
                ...$resource,
                'alasan_tolak' => $alasanTolak,
            ];
        })->values()->all();

        $cabang = $kurir->cabang;
        $qrUrl = $cabang !== null ? $this->qrCodeService->getQrCodeUrl($cabang) : null;

        return response()->json([
            'data' => $data,
            'meta' => [
                'jumlah_ditolak' => $jumlahDitolak,
                'harga_satuan' => (int) config('auflow.harga.cod', 7000),
                'qr_url' => $qrUrl,
            ],
        ]);
    }

    /**
     * Perbaiki catatan canvassing berstatus `ditolak` lalu kirim kembali ke antrean verifikasi Kasir (US-28).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function perbaiki(StoreCanvassingRequest $request, Transaksi $transaksi): JsonResponse
    {
        $kurir = $this->kurirAktifCabangAktif($request);

        if (
            $transaksi->jenis_kanal !== Kanal::Canvassing
            || $transaksi->cabang_id !== $kurir->cabang_id
            || $transaksi->kurir_id !== $kurir->id
        ) {
            abort(403, __('Anda tidak berhak memperbaiki catatan canvassing ini.'));
        }

        $jumlah = $request->integer('jumlah_galon');
        $metode = MetodePembayaran::from($request->string('metode_bayar')->toString());

        $hasil = $this->canvassingService->perbaiki($transaksi, $kurir, $jumlah, $metode);
        $hasil->load(['cabang', 'riwayatStatus']);

        return response()->json([
            'message' => __('Catatan #CV-:id diperbaiki dan dikirim lagi ke Kasir.', ['id' => $hasil->id]),
            'data' => [
                ...(new TransaksiResource($hasil))->toArray($request),
                'alasan_tolak' => null,
            ],
        ]);
    }

    /**
     * @return Builder<Transaksi>
     */
    private function queryCatatanKurir(User $kurir): Builder
    {
        return Transaksi::query()
            ->where('jenis_kanal', Kanal::Canvassing)
            ->where('cabang_id', $kurir->cabang_id)
            ->where('kurir_id', $kurir->id);
    }

    private function kurirAktifCabangAktif(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User || $user->role !== Role::Kurir || ! $user->canAccessStaffApi()) {
            abort(403, __('Hanya kurir aktif yang dapat mengelola catatan canvassing.'));
        }

        $user->loadMissing('cabang');

        if (! $user->cabang || ! $user->cabang->is_active) {
            abort(403, __('Cabang Anda sedang tidak aktif. Catatan canvassing tidak dapat dimuat.'));
        }

        return $user;
    }
}
