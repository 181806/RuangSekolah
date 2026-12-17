<?php

namespace App\Http\Controllers;

use App\Services\RuangSekolahStore;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function show(Request $request)
    {
        if ($user = $request->session()->get('rs_user')) {
            return $this->redirectByRole($user['role']);
        }

        return view('auth', ['initialTab' => 'login']);
    }

    public function showRegister(Request $request)
    {
        if ($user = $request->session()->get('rs_user')) {
            return $this->redirectByRole($user['role']);
        }

        return view('auth', ['initialTab' => 'register']);
    }

    public function login(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'ends_with:@gmail.com'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.ends_with' => 'Gunakan alamat email dengan domain @gmail.com.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
        ]);

        $user = $store->findUserByEmail($validated['email']);

        if (!$user || !$store->verifyPassword($user, $validated['password'])) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Email atau kata sandi tidak sesuai. Silakan periksa kembali.');
        }

        $request->session()->put('rs_user', [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);

        return $this->redirectByRole($user['role'])
            ->with('success', 'Selamat datang, ' . $user['name'] . '.');
    }

    public function register(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:120', 'ends_with:@gmail.com'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:teacher,student,parent'],
            'subject' => ['nullable', 'string', 'max:80'],
            'class_code' => ['nullable', 'string', 'max:20'],
            'parent_code' => ['nullable', 'string', 'max:20'],
        ], [
            'email.ends_with' => 'Pendaftaran wajib menggunakan email @gmail.com.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $result = $store->registerUser($validated);

        if (!$result['ok']) {
            return back()
                ->withInput($request->except('password'))
                ->with('tab', 'register')
                ->with('error', $result['message']);
        }

        $user = $result['user'];
        $request->session()->put('rs_user', [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);

        $flashMessage = 'Akun berhasil dibuat. Selamat datang di RuangSekolah, ' . $user['name'] . '.';
        if (!empty($result['warning'])) {
            $flashMessage .= ' ' . $result['warning'];
        }

        return $this->redirectByRole($user['role'])->with('success', $flashMessage);
    }

    public function logout(Request $request)
    {
        $request->session()->forget('rs_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Anda telah keluar dari RuangSekolah.');
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            'parent' => redirect()->route('parent.dashboard'),
            default => redirect()->route('landing'),
        };
    }
}
