<?php

namespace App\Http\Controllers;

use App\Services\RuangSekolahStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(private RuangSekolahStore $store) {}

    public function landing(): View
    {
        return view('landing');
    }

    public function showAuth(string $mode = 'login'): View
    {
        $data = $this->store->read();

        return view('auth', [
            'mode' => $mode,
            'classes' => $data['classes'],
            'students' => $data['students'],
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $data = $this->store->read();
        foreach ($data['users'] as $user) {
            if (strtolower($user['email']) === strtolower(trim($request->email)) && $user['password'] === $request->password) {
                session(['rs_user' => $user]);
                return $this->redirectByRole($user['role'])
                    ->with('success', "Selamat datang, {$user['name']}.");
            }
        }

        return redirect()->route('login')
            ->with('error', 'Email atau kata sandi tidak cocok.');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => 'required|in:teacher,student,parent',
            'name' => 'required|string|max:100',
            'email' => 'required|email',
            'password' => 'required|string|min:4',
            'code' => 'nullable|string',
        ]);

        $data = $this->store->read();
        $email = strtolower(trim($request->email));
        foreach ($data['users'] as $u) {
            if (strtolower($u['email']) === $email) {
                return redirect()->route('register')->with('error', 'Email sudah terdaftar.');
            }
        }

        $role = $request->role;
        $code = strtoupper(trim((string) $request->code));

        if ($role === 'student') {
            $class = collect($data['classes'])->firstWhere('code', $code);
            if (! $class) {
                return redirect()->route('register')->with('error', "Kode kelas {$code} tidak ditemukan.");
            }
            if (! empty($class['is_code_locked'])) {
                return redirect()->route('register')->with('error', "Kode kelas {$code} sedang dikunci oleh guru.");
            }

            $studentId = 'std-'.substr((string) time(), -4);
            $parentCode = $this->store->generateUniqueCode('WALI', array_column($data['students'], 'parent_link_code'));

            $data['students'][] = [
                'id' => $studentId,
                'nis' => '2026'.substr((string) time(), -4),
                'name' => trim($request->name),
                'class_ids' => [$class['id']],
                'parent_link_code' => $parentCode,
                'parent_linked' => false,
                'attendance_rate' => 100,
                'participation_score' => 80,
                'grades' => [
                    ['subject' => 'Matematika', 'score' => 80, 'kkm' => 75, 'class_id' => $class['id']],
                ],
            ];

            $newUser = [
                'id' => 'usr-'.time(),
                'student_id' => $studentId,
                'role' => 'student',
                'name' => trim($request->name),
                'title' => "Siswa • {$class['name']}",
                'email' => $email,
                'password' => $request->password,
            ];
            $data['users'][] = $newUser;
            $this->store->write($data);
            session(['rs_user' => $newUser]);

            return redirect()->route('student.dashboard')
                ->with('success', "Berhasil mendaftar di {$class['name']}. Kode Tautan Wali: {$parentCode}");
        }

        if ($role === 'parent') {
            $studentIndex = null;
            foreach ($data['students'] as $idx => $s) {
                if (strtoupper($s['parent_link_code']) === $code) {
                    $studentIndex = $idx;
                    break;
                }
            }
            if ($studentIndex === null) {
                return redirect()->route('register')->with('error', "Kode Tautan Anak {$code} tidak ditemukan.");
            }

            $data['students'][$studentIndex]['parent_linked'] = true;
            $student = $data['students'][$studentIndex];

            $newUser = [
                'id' => 'usr-'.time(),
                'linked_student_id' => $student['id'],
                'role' => 'parent',
                'name' => trim($request->name),
                'title' => "Orang Tua dari {$student['name']}",
                'email' => $email,
                'password' => $request->password,
            ];
            $data['users'][] = $newUser;
            $this->store->write($data);
            session(['rs_user' => $newUser]);

            return redirect()->route('parent.dashboard')
                ->with('success', "Terhubung ke {$student['name']}. Semua kelas anak otomatis tampil.");
        }

        $newTeacher = [
            'id' => 'usr-'.time(),
            'role' => 'teacher',
            'name' => trim($request->name),
            'title' => 'Guru Pengampu',
            'email' => $email,
            'password' => $request->password,
        ];
        $data['users'][] = $newTeacher;
        $this->store->write($data);
        session(['rs_user' => $newTeacher]);

        return redirect()->route('teacher.dashboard')
            ->with('success', "Akun guru {$newTeacher['name']} berhasil dibuat.");
    }

    public function quickDemo(string $role): RedirectResponse
    {
        $data = $this->store->read();
        $user = collect($data['users'])->firstWhere('role', $role);
        if (! $user) {
            return redirect()->route('login');
        }

        session(['rs_user' => $user]);
        return $this->redirectByRole($role)->with('success', "Masuk mode demo: {$user['name']}");
    }

    public function logout(): RedirectResponse
    {
        session()->forget('rs_user');
        return redirect()->route('landing')->with('success', 'Anda telah keluar dari sesi.');
    }

    private function redirectByRole(string $role): RedirectResponse
    {
        return match ($role) {
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default => redirect()->route('parent.dashboard'),
        };
    }
}
