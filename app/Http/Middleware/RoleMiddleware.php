<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login')->withErrors(['email' => 'Silakan masuk terlebih dahulu.']);
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun telah dinonaktifkan.'], 403);
            }
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.']);
        }

        if (!empty($roles)) {
            $allowedRoles = [];
            foreach ($roles as $r) {
                foreach (explode(',', $r) as $sub) {
                    $trimmed = trim($sub);
                    if ($trimmed !== '') {
                        $allowedRoles[] = $trimmed;
                    }
                }
            }

            if (!in_array($user->role, $allowedRoles, true)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Akses ditolak.'], 403);
                }
                abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman ini.');
            }
        }

        return $next($request);
    }
}
