<?php

namespace App\Http\Controllers\Api;

use App\Enums\Kanal;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TerimaCanvassingRequest;
use App\Http\Requests\Api\TolakCanvassingRequest;
use App\Http\Resources\Api\TransaksiResource;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\VerifikasiCanvassingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi pembayaran canvassing oleh Kasir dari aplikasi Android (US-32).
 * Aturan terima/tolak sepenuhnya memakai VerifikasiCanvassingService, sama dengan halaman web.
 */
class KasirCanvassingController extends Controller
{
    /**
     * Batas catatan yang dikirim untuk tab selain "menunggu" agar respons tetap ringan.
     */
    public const BATAS_RIWAYAT = 50;

    /**
     * @var array<string, list<StatusTransaksi>|null>
     */
    private const TAB = [
        'menunggu' => [StatusTransaksi::MenungguVerifikasi],
        'tervalidasi' => [StatusTransaksi::Tervalidasi],
        'ditolak' => [StatusTransaksi::Ditolak],
        'semua' => null,
    ];

    public function __construct(
        private readonly VerifikasiCanvassingService $verifikasiService,
    ) {}

    /**
     * Daftar catatan canvassing cabang Kasir per tab, beserta jumlah per tab dan ringkasan setoran menunggu.
     */
    public function index(Request $request): JsonResponse
    {
        $kasir = $this->kasirAktifCabangAktif($request);

        $tab = $request->query('tab');
        $tab = is_string($tab) && array_key_exists($tab, self::TAB) ? $tab : 'menunggu';
        $statusDipilih = self::TAB[$tab];

        $perStatus = $this->queryCanvassing($kasir)
            ->toBase()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $jumlahPerTab = [];
        foreach (self::TAB as $kunci => $daftarStatus) {
            $jumlahPerTab[$kunci] = $daftarStatus === null
                ? (int) $perStatus->sum()
                : (int) collect($daftarStatus)->sum(fn (StatusTransaksi $status): int => (int) ($perStatus[$status->value] ?? 0));
        }

        $ringkasan = $this->queryCanvassing($kasir)
            ->where('status', StatusTransaksi::MenungguVerifikasi)
            ->toBase()
            ->selectRaw('COALESCE(SUM(jumlah_galon), 0) as total_galon, COALESCE(SUM(total_harga), 0) as total_setoran')
            ->first();

        $catatanList = $this->queryCanvassing($kasir)
            ->with(['cabang', 'kurir:id,name', 'verifikator:id,name', 'riwayatStatus'])
            ->when($statusDipilih !== null, fn (Builder $query) => $query->whereIn('status', $statusDipilih))
            ->when($tab === 'menunggu', fn (Builder $query) => $query->orderByDesc('id'), fn (Builder $query) => $query->orderByDesc('id')->limit(self::BATAS_RIWAYAT))
            ->get();

        return response()->json([
            'data' => $catatanList->map(fn (Transaksi $catatan): array => $this->format($catatan, $request))->values()->all(),
            'meta' => [
                'tab' => $tab,
                'jumlah_per_tab' => $jumlahPerTab,
                'menunggu_galon' => (int) ($ringkasan->total_galon ?? 0),
                'menunggu_setoran' => (int) ($ringkasan->total_setoran ?? 0),
            ],
        ]);
    }

    /**
     * Terima catatan canvassing: pembayaran sesuai, status menjadi tervalidasi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function terima(TerimaCanvassingRequest $request, Transaksi $transaksi): JsonResponse
    {
        $kasir = $this->kasirAktifCabangAktif($request);
        $this->pastikanCanvassingCabang($transaksi, $kasir);

        $catatan = $request->input('catatan');
        $hasil = $this->verifikasiService->terima($transaksi, $kasir, is_string($catatan) ? $catatan : null);

        return response()->json([
            'message' => __('Pembayaran canvassing #CV-:id dicatat sesuai.', ['id' => $hasil->id]),
            'data' => $this->format($hasil->load(['cabang', 'kurir:id,name', 'verifikator:id,name', 'riwayatStatus']), $request),
        ]);
    }

    /**
     * Tolak catatan canvassing dengan alasan wajib; catatan kembali ke kurir untuk diperbaiki.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tolak(TolakCanvassingRequest $request, Transaksi $transaksi): JsonResponse
    {
        $kasir = $this->kasirAktifCabangAktif($request);
        $this->pastikanCanvassingCabang($transaksi, $kasir);

        $hasil = $this->verifikasiService->tolak($transaksi, $kasir, $request->string('alasan')->toString());

        return response()->json([
            'message' => __('Pembayaran canvassing #CV-:id dicatat tidak sesuai dan dikembalikan ke kurir.', ['id' => $hasil->id]),
            'data' => $this->format($hasil->load(['cabang', 'kurir:id,name', 'verifikator:id,name', 'riwayatStatus']), $request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function format(Transaksi $catatan, Request $request): array
    {
        $riwayatTerakhir = $catatan->riwayatStatus->last();

        return [
            ...(new TransaksiResource($catatan))->toArray($request),
            'kurir' => $catatan->kurir ? ['id' => $catatan->kurir->id, 'nama' => $catatan->kurir->name] : null,
            'verifikator' => $catatan->verifikator ? ['id' => $catatan->verifikator->id, 'nama' => $catatan->verifikator->name] : null,
            'catatan_verifikasi' => in_array($catatan->status, [StatusTransaksi::Tervalidasi, StatusTransaksi::Ditolak], true)
                ? $riwayatTerakhir?->catatan
                : null,
        ];
    }

    /**
     * @return Builder<Transaksi>
     */
    private function queryCanvassing(User $kasir): Builder
    {
        return Transaksi::query()
            ->where('jenis_kanal', Kanal::Canvassing)
            ->where('cabang_id', $kasir->cabang_id);
    }

    private function pastikanCanvassingCabang(Transaksi $transaksi, User $kasir): void
    {
        if ($transaksi->jenis_kanal !== Kanal::Canvassing || $transaksi->cabang_id !== $kasir->cabang_id) {
            abort(404, __('Catatan canvassing tidak ditemukan di cabang Anda.'));
        }
    }

    private function kasirAktifCabangAktif(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User || $user->role !== Role::Kasir || ! $user->canAccessStaffApi()) {
            abort(403, __('Hanya kasir aktif yang dapat memverifikasi pembayaran canvassing.'));
        }

        $user->loadMissing('cabang');

        if (! $user->cabang || ! $user->cabang->is_active) {
            abort(403, __('Cabang Anda sedang tidak aktif. Catatan canvassing tidak dapat dimuat.'));
        }

        return $user;
    }
}
