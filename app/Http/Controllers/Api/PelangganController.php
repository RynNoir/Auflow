<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerPhoneService;
use App\Services\DataPelangganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    /**
     * Cari pelanggan dengan nomor HP lengkap untuk mengisi form COD manual di Android (US-33, dipakai US-25).
     */
    public function cari(Request $request, CustomerPhoneService $phoneService, DataPelangganService $dataPelanggan): JsonResponse
    {
        $this->pastikanKasir($request);

        $request->validate(['no_hp' => $phoneService->rules()]);

        $pelanggan = $dataPelanggan->cari($request->string('no_hp')->toString());

        return response()->json([
            'data' => $pelanggan === null ? null : $dataPelanggan->isianPesanan($pelanggan),
        ]);
    }

    /**
     * Daftar pelanggan dari semua cabang untuk dipilih di form COD manual Android, dicari lewat nama atau nomor (US-33).
     */
    public function daftar(Request $request, DataPelangganService $dataPelanggan): JsonResponse
    {
        $this->pastikanKasir($request);

        $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'halaman' => ['nullable', 'integer', 'min:1'],
        ]);

        $hasil = $dataPelanggan->daftar($request->string('cari')->toString(), $request->integer('halaman', 1));

        return response()->json([
            'data' => $hasil->items(),
            'meta' => [
                'halaman' => $hasil->currentPage(),
                'halaman_terakhir' => $hasil->lastPage(),
                'per_halaman' => $hasil->perPage(),
                'total' => $hasil->total(),
            ],
        ]);
    }

    private function pastikanKasir(Request $request): void
    {
        $kasir = $request->user();
        abort_unless($kasir instanceof User && $kasir->role === Role::Kasir && $kasir->cabang?->is_active, 403);
    }
}
