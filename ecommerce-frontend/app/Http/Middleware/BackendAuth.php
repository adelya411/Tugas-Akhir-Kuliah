<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BackendAuth
{
    /**
     * Middleware auth berbasis session token dari backend Go.
     *
     * Cara pakai:
     * - middleware('backend.auth')                 -> cukup login
     * - middleware('backend.auth:Petani')          -> khusus Petani
     * - middleware('backend.auth:Pelanggan')       -> khusus Pelanggan
     */
    public function handle(Request $request, Closure $next, string $role = null)
    {
        $token = $request->session()->get('backend_token');
        if (!$token) {
            return redirect()->route('login'); // ✅ pastikan route ini ada
        }

        $user = $request->session()->get('backend_user');
        if (!is_array($user)) {
            $request->session()->forget(['backend_token', 'backend_user']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        if ($role !== null) {
            $userRole = $user['jenis_pengguna'] ?? null;
            if ($userRole !== $role) {
                abort(403, 'Akses tidak diizinkan.');
            }
        }

        // biar bisa dipakai di semua blade
        view()->share('authUser', $user);

        return $next($request);
    }
}
