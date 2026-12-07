<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga batas akses REST API staf (aplikasi Flutter):
 * hanya Kasir dan Kurir yang aktif dan terikat pada satu cabang (PRD §4, §7.J).
 */
class EnsureStaffCanAccessApi
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json([
                'message' => __('Autentikasi staf diperlukan.'),
            ], 401);
        }

        if (! $user->canAccessStaffApi()) {
            if (! $user->is_active) {
                $user->tokens()->delete();
            }

            return response()->json([
                'message' => __('Akun Anda tidak memiliki akses ke aplikasi API Auflow.'),
            ], 403);
        }

        return $next($request);
    }
}
