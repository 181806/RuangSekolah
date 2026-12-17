<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Memastikan pengguna sudah login dan memiliki peran yang sesuai rute.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = session('rs_user');

        if (! $user || ($user['role'] ?? null) !== $role) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk dengan akun yang sesuai untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
