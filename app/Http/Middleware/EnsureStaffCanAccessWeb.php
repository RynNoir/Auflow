<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga batas website staf:
 * - sesi staf yang tidak lagi berhak (nonaktif, Admin Cabang/Kasir tanpa cabang) dikeluarkan ke halaman masuk;
 * - Kurir hanya boleh membuka halaman kurir dan pengaturan akunnya; halaman staf lain diarahkan ke akses ditolak;
 * - Kasir tidak punya dasbor, jadi `/dashboard` (tujuan bawaan setelah login) diarahkan ke halaman Transaksi;
 * - pelanggan (guard `pelanggan`) yang membuka area staf mendapat 403.
 */
class EnsureStaffCanAccessWeb
{
    /**
     * Daftar izin (bukan daftar larangan), supaya halaman staf baru otomatis tertutup bagi Kurir.
     *
     * @var list<string>
     */
    private const PATH_KURIR = ['kurir/*', 'settings', 'settings/*', 'user/*', 'logout'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('web')->user();

        if ($staff instanceof User && ! $staff->canAccessStaffWeb()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('Sesi Anda telah berakhir. Silakan masuk kembali.'));
        }

        if ($staff instanceof User && $staff->role === Role::Kurir && $this->isStaffArea($request)) {
            if ($request->routeIs('dashboard')) {
                return redirect()->route('kurir.tugas');
            }

            if (! $request->is(self::PATH_KURIR)) {
                return redirect()->route('akses-ditolak');
            }
        }

        if ($staff instanceof User && $staff->role === Role::Kasir && $request->routeIs('dashboard')) {
            return redirect()->route('kasir.transaksi');
        }

        if (! $staff && Auth::guard('pelanggan')->check()) {
            if ($request->routeIs('login')) {
                return redirect()->route('home');
            }

            if ($this->isStaffArea($request)) {
                abort(403);
            }
        }

        return $next($request);
    }

    /**
     * Rute staf adalah rute yang dilindungi middleware `auth` (guard web).
     */
    private function isStaffArea(Request $request): bool
    {
        $middleware = $request->route()?->gatherMiddleware() ?? [];

        foreach ($middleware as $name) {
            if (is_string($name) && ($name === 'auth' || $name === 'auth:web')) {
                return true;
            }
        }

        return false;
    }
}
