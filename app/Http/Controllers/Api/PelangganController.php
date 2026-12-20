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
        $kasir = $request->user();
        abort_unless($kasir instanceof User && $kasir->role === Role::Kasir && $kasir->cabang?->is_active, 403);

        $request->validate(['no_hp' => $phoneService->rules()]);

        $pelanggan = $dataPelanggan->cari($request->string('no_hp')->toString());

        return response()->json([
            'data' => $pelanggan === null ? null : $dataPelanggan->isianPesanan($pelanggan),
        ]);
    }
}
