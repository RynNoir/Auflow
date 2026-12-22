<?php

namespace App\Http\Controllers\Api;

use App\Enums\Kanal;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\TransaksiResource;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KurirTugasController extends Controller
{
    /**
     * Daftar tugas pengiriman COD yang ditugaskan kepada kurir login (US-26).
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

        return response()->json([
            'data' => TransaksiResource::collection($tugasList),
            'meta' => [
                'tab' => $tab,
                'jumlah_aktif' => $jumlahAktif,
            ],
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
