<?php

namespace App\Http\Controllers\Api;

use App\Enums\Kanal;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TugaskanKurirRequest;
use App\Http\Resources\Api\TransaksiResource;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\StatusPesananService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Daftar pesanan COD cabang dan penugasan kurir oleh Kasir dari aplikasi Android (US-32).
 * Penugasan memakai StatusPesananService::tugaskanKurir(), sama dengan halaman web.
 */
class KasirPesananController extends Controller
{
    /**
     * Batas pesanan riwayat (selesai/dibatalkan) yang dikirim agar respons tetap ringan.
     */
    public const BATAS_RIWAYAT = 50;

    /**
     * @var list<StatusTransaksi>
     */
    private const STATUS_AKTIF = [
        StatusTransaksi::Diproses,
        StatusTransaksi::Dijemput,
        StatusTransaksi::Diantar,
    ];

    public function __construct(
        private readonly StatusPesananService $statusPesananService,
    ) {}

    /**
     * Pesanan COD cabang Kasir: tab "aktif" (diproses, dijemput, diantar) atau "riwayat" (selesai, dibatalkan).
     */
    public function index(Request $request): JsonResponse
    {
        $kasir = $this->kasirAktifCabangAktif($request);

        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'aktif';

        $jumlahAktif = $this->queryPesanan($kasir)->whereIn('status', self::STATUS_AKTIF)->count();
        $jumlahBelumAdaKurir = $this->queryPesanan($kasir)
            ->where('status', StatusTransaksi::Diproses)
            ->whereNull('kurir_id')
            ->count();

        $pesananList = $this->queryPesanan($kasir)
            ->with(['cabang', 'detail', 'kurir:id,name'])
            ->when(
                $tab === 'aktif',
                fn (Builder $query) => $query->whereIn('status', self::STATUS_AKTIF)->orderByDesc('id'),
                fn (Builder $query) => $query->whereIn('status', [StatusTransaksi::Selesai, StatusTransaksi::Dibatalkan])
                    ->orderByDesc('id')
                    ->limit(self::BATAS_RIWAYAT),
            )
            ->get();

        return response()->json([
            'data' => $pesananList->map(fn (Transaksi $pesanan): array => $this->format($pesanan, $request))->values()->all(),
            'meta' => [
                'tab' => $tab,
                'jumlah_aktif' => $jumlahAktif,
                'jumlah_belum_ada_kurir' => $jumlahBelumAdaKurir,
            ],
        ]);
    }

    /**
     * Kurir aktif di cabang Kasir beserta jumlah tugas aktifnya, untuk pilihan penugasan.
     */
    public function kurir(Request $request): JsonResponse
    {
        $kasir = $this->kasirAktifCabangAktif($request);

        $daftarKurir = User::query()
            ->where('role', Role::Kurir)
            ->where('is_active', true)
            ->where('cabang_id', $kasir->cabang_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $tugasAktif = $this->queryPesanan($kasir)
            ->whereIn('status', self::STATUS_AKTIF)
            ->whereIn('kurir_id', $daftarKurir->pluck('id'))
            ->toBase()
            ->selectRaw('kurir_id, COUNT(*) as jumlah')
            ->groupBy('kurir_id')
            ->pluck('jumlah', 'kurir_id');

        return response()->json([
            'data' => $daftarKurir->map(fn (User $kurir): array => [
                'id' => $kurir->id,
                'nama' => $kurir->name,
                'jumlah_tugas_aktif' => (int) ($tugasAktif[$kurir->id] ?? 0),
            ])->values()->all(),
        ]);
    }

    /**
     * Tugaskan atau ganti kurir selama pesanan masih diproses.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tugaskanKurir(TugaskanKurirRequest $request, Transaksi $transaksi): JsonResponse
    {
        $kasir = $this->kasirAktifCabangAktif($request);

        if ($transaksi->jenis_kanal !== Kanal::Cod || $transaksi->cabang_id !== $kasir->cabang_id) {
            abort(404, __('Pesanan COD tidak ditemukan di cabang Anda.'));
        }

        $kurir = User::query()->find($request->integer('kurir_id'));

        if ($kurir === null) {
            throw ValidationException::withMessages([
                'kurir_id' => __('Pilih kurir aktif dari cabang yang sama dengan pesanan.'),
            ]);
        }

        $hasil = $this->statusPesananService->tugaskanKurir($transaksi, $kurir, $kasir);
        $hasil->load(['cabang', 'detail', 'kurir:id,name']);

        return response()->json([
            'message' => __('Kurir :kurir ditugaskan ke pesanan #COD-:id.', ['kurir' => $kurir->name, 'id' => $hasil->id]),
            'data' => $this->format($hasil, $request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function format(Transaksi $pesanan, Request $request): array
    {
        return [
            ...(new TransaksiResource($pesanan))->toArray($request),
            'kurir' => $pesanan->kurir ? ['id' => $pesanan->kurir->id, 'nama' => $pesanan->kurir->name] : null,
            'dipesan_online' => $pesanan->dipesanOnline(),
            'bisa_tugaskan_kurir' => $pesanan->status === StatusTransaksi::Diproses,
        ];
    }

    /**
     * @return Builder<Transaksi>
     */
    private function queryPesanan(User $kasir): Builder
    {
        return Transaksi::query()
            ->where('jenis_kanal', Kanal::Cod)
            ->where('cabang_id', $kasir->cabang_id);
    }

    private function kasirAktifCabangAktif(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User || $user->role !== Role::Kasir || ! $user->canAccessStaffApi()) {
            abort(403, __('Hanya kasir aktif yang dapat mengelola pesanan COD.'));
        }

        $user->loadMissing('cabang');

        if (! $user->cabang || ! $user->cabang->is_active) {
            abort(403, __('Cabang Anda sedang tidak aktif. Pesanan tidak dapat dimuat.'));
        }

        return $user;
    }
}
