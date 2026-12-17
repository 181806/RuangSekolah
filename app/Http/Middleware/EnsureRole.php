<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->session()->get('rs_user');

        if (!$user || !is_array($user)) {
            return redirect()->route('auth.show')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses portal.');
        }

        if (($user['role'] ?? null) !== $role) {
            $redirectRoute = match ($user['role'] ?? '') {
                'teacher' => 'teacher.dashboard',
                'student' => 'student.dashboard',
                'parent' => 'parent.dashboard',
                default => 'auth.show',
            };

            return redirect()->route($redirectRoute)
                ->with('error', 'Akses dialihkan ke portal sesuai peran akun Anda.');
        }

        return $next($request);
    }
}
