<?php

namespace App\Http\Middleware;

use App\Models\Pelanggan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memaksa pelanggan yang memakai kata sandi sementara (hasil reset manual staf)
 * untuk mengganti kata sandinya terlebih dahulu sebelum mengakses portal pelanggan.
 */
class EnsureCustomerPasswordUpdated
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if (
            $pelanggan instanceof Pelanggan
            && $pelanggan->wajib_ganti_password
            && ! $request->routeIs(
                'pelanggan.password.edit',
                'customer.logout',
                'akses-ditolak',
                'default-livewire.update',
                'livewire.*',
            )
        ) {
            return redirect()
                ->route('pelanggan.password.edit')
                ->with('status', __('Anda menggunakan kata sandi sementara. Silakan buat kata sandi baru terlebih dahulu.'));
        }

        return $next($request);
    }
}
