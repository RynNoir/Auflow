<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CabangQrController;
use App\Http\Controllers\Api\KasirCanvassingController;
use App\Http\Controllers\Api\KasirPesananController;
use App\Http\Controllers\Api\KurirCanvassingController;
use App\Http\Controllers\Api\KurirTugasController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Middleware\EnsureStaffCanAccessApi;
use Illuminate\Support\Facades\Route;

// [US-22] REST API v1 autentikasi staf & transaksi dasar untuk aplikasi Flutter
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware(['auth:sanctum', EnsureStaffCanAccessApi::class])->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('katalog', [TransaksiController::class, 'katalog'])->name('katalog');
        Route::get('cabang/qr', [CabangQrController::class, 'show'])->name('cabang.qr');

        // [US-33] Isi otomatis form COD manual
        Route::get('pelanggan', [PelangganController::class, 'cari'])->name('pelanggan.cari');
        Route::get('pelanggan/daftar', [PelangganController::class, 'daftar'])->name('pelanggan.daftar');

        Route::post('transaksi/walk-in', [TransaksiController::class, 'storeWalkIn'])->name('transaksi.walk-in');
        Route::post('transaksi/cod', [TransaksiController::class, 'storeCod'])->name('transaksi.cod');
        Route::post('transaksi/canvassing', [TransaksiController::class, 'storeCanvassing'])->name('transaksi.canvassing');

        // [US-26] Kurir: daftar tugas pengiriman
        Route::get('kurir/tugas', [KurirTugasController::class, 'index'])->name('kurir.tugas');

        // [US-27] Kurir: perbarui status pengantaran & konfirmasi pembayaran
        Route::post('kurir/tugas/{transaksi}/status', [KurirTugasController::class, 'updateStatus'])->name('kurir.tugas.status');

        // [US-28] Kurir: daftar & perbaikan catatan canvassing
        Route::get('kurir/canvassing', [KurirCanvassingController::class, 'index'])->name('kurir.canvassing');
        Route::post('kurir/canvassing/{transaksi}/perbaiki', [KurirCanvassingController::class, 'perbaiki'])->name('kurir.canvassing.perbaiki');

        // [US-32] Kasir: verifikasi canvassing & penugasan kurir
        Route::get('kasir/canvassing', [KasirCanvassingController::class, 'index'])->name('kasir.canvassing');
        Route::post('kasir/canvassing/{transaksi}/terima', [KasirCanvassingController::class, 'terima'])->name('kasir.canvassing.terima');
        Route::post('kasir/canvassing/{transaksi}/tolak', [KasirCanvassingController::class, 'tolak'])->name('kasir.canvassing.tolak');
        Route::get('kasir/pesanan', [KasirPesananController::class, 'index'])->name('kasir.pesanan');
        Route::get('kasir/kurir', [KasirPesananController::class, 'kurir'])->name('kasir.kurir');
        Route::post('kasir/pesanan/{transaksi}/kurir', [KasirPesananController::class, 'tugaskanKurir'])->name('kasir.pesanan.kurir');
    });
});
