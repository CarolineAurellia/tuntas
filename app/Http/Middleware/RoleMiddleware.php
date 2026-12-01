<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Membatasi akses rute berdasarkan peran pengguna (warga / petugas / relawan).
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // Jika belum masuk, arahkan ke login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Relawan memiliki hak akses halaman warga juga
        if ($role === 'warga' && ($user->role === 'warga' || $user->role === 'relawan' || $user->is_volunteer)) {
            return $next($request);
        }

        // Jika halaman khusus relawan
        if ($role === 'relawan' && ($user->role === 'relawan' || $user->is_volunteer)) {
            return $next($request);
        }

        // Jika peran sama persis
        if ($user->role === $role) {
            return $next($request);
        }

        // Pengalihan jika peran tidak cocok
        if ($user->role === 'petugas') {
            return redirect()->route('petugas.ringkasan');
        }

        return redirect()->route('warga.beranda');
    }
}
