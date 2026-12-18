@extends('layouts.app')

@section('title', 'Masuk & Daftar — RuangSekolah SMK 1')
@section('meta_description', 'Masuk atau daftar akun RuangSekolah sebagai guru, siswa, atau orang tua.')

@section('content')
@php
    $activeTab = session('tab', $initialTab ?? 'login');
    $oldRole = old('role', 'student');
    $tabOn = 'py-2.5 text-sm font-semibold rounded-lg transition bg-white text-[#1769AA] shadow-sm';
    $tabOff = 'py-2.5 text-sm font-semibold rounded-lg transition text-slate-500 hover:text-slate-800';
    $demo = [
        ['Guru', 'Budi Santoso', 'budi.santoso@gmail.com', 'guru12345', 'bg-[#EAF4FF] text-[#1769AA]'],
        ['Siswa', 'Dimas Pratama', 'dimas.pratama@gmail.com', 'siswa1234', 'bg-emerald-50 text-[#047857]'],
        ['Orang Tua', 'Ibu Ratna', 'ratna.dewi@gmail.com', 'ortu12345', 'bg-[#FFFBEB] text-[#92400E]'],
    ];
@endphp
<div class="min-h-screen grid lg:grid-cols-2 bg-white">
    {{-- Visual panel --}}
   {{-- Visual panel --}}
    <aside class="relative hidden lg:block overflow-hidden">
        <img src="{{ asset('images/collab-school.jpg') }}" alt="Suasana belajar di sekolah" class="absolute inset-0 w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-[#0A2540]/95 via-[#0D3F69]/55 to-transparent"></div>
        <div class="relative z-10 h-full flex flex-col justify-end p-12 xl:p-16 text-white">
            <span class="inline-flex w-fit items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-xs font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span> Teacher Hub · Student Hub · Parent Hub
            </span>
            <p class="font-display text-3xl xl:text-4xl font-bold leading-tight mt-5 max-w-md drop-shadow-sm">Guru, siswa, dan orang tua terhubung dalam satu ruang.</p>
            <p class="text-sm text-blue-100 mt-3 max-w-md">Gunakan alamat <strong class="text-white">@gmail.com</strong> dengan kata sandi minimal 8 karakter.</p>
        </div>
    </aside>

    {{-- Form panel --}}
    <main class="flex flex-col px-5 sm:px-10 py-8 sm:py-10">
        <div class="flex items-center justify-between">
            <a href="{{ route('landing') }}" class="bg-white">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-11 sm:h-12 w-auto object-contain">
            </a>
            <a href="{{ route('landing') }}" class="text-sm font-medium text-slate-500 hover:text-[#1769AA] transition">&larr; Beranda</a>
        </div>

        <div class="flex-1 flex items-center justify-center py-10">
            <div class="w-full max-w-md rs-fade-up">
                <h1 class="rs-page-title">Selamat datang</h1>
                <p class="rs-card-desc mt-1.5 mb-7">Masuk ke portal atau buat akun baru sesuai peran Anda.</p>

                <div class="grid grid-cols-2 p-1 rounded-xl bg-slate-100 mb-7" role="tablist">
                    <button type="button" id="tab-btn-login" onclick="switchAuthTab('login')" class="{{ $activeTab === 'login' ? $tabOn : $tabOff }}">Masuk</button>
                    <button type="button" id="tab-btn-register" onclick="switchAuthTab('register')" class="{{ $activeTab === 'register' ? $tabOn : $tabOff }}">Daftar Akun</button>
                </div>

                {{-- Login --}}
                <form id="form-login" action="{{ route('auth.login') }}" method="POST" class="space-y-4 {{ $activeTab === 'login' ? '' : 'hidden' }}">
                    @csrf
                    <div>
                        <label for="login-email" class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                        <input type="email" name="email" id="login-email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="rs-input w-full">
                    </div>
                    <div>
                        <label for="login-password" class="block text-sm font-medium text-slate-700 mb-1.5">Kata Sandi</label>
                        <input type="password" name="password" id="login-password" required minlength="8" placeholder="Minimal 8 karakter" class="rs-input w-full">
                    </div>
                    <button type="submit" class="rs-btn rs-btn-primary w-full justify-center py-3">Masuk ke Portal</button>

                    <div class="pt-5">
                        <div class="flex items-center gap-3 text-xs font-medium text-slate-400 mb-3">
                            <span class="h-px flex-1 bg-slate-200"></span> Pilih cepat akun demo <span class="h-px flex-1 bg-slate-200"></span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($demo as $d)
                                <button type="button" onclick="fillAccount('{{ $d[2] }}', '{{ $d[3] }}')"
                                        class="w-full text-left px-4 py-2.5 rounded-xl border border-slate-200 hover:border-sky-300 hover:bg-sky-50/40 transition flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-800">{{ $d[1] }}</div>
                                        <div class="text-xs text-slate-500 truncate font-mono-code">{{ $d[2] }}</div>
                                    </div>
                                    <span class="rs-badge {{ $d[4] }}">{{ $d[0] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </form>

                {{-- Register --}}
                <form id="form-register" action="{{ route('auth.register') }}" method="POST" class="space-y-4 {{ $activeTab === 'register' ? '' : 'hidden' }}">
                    @csrf
                    <div>
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Peran Akun</span>
                        <input type="hidden" name="role" id="reg-role" value="{{ $oldRole }}">
                        <div class="grid grid-cols-3 gap-2" role="radiogroup">
                            @foreach (['student' => 'Siswa', 'parent' => 'Orang Tua', 'teacher' => 'Guru'] as $val => $label)
                                <button type="button" data-role="{{ $val }}" onclick="selectRole('{{ $val }}')" role="radio"
                                        class="role-pill py-2.5 rounded-xl border text-sm font-semibold transition">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="reg-name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap</label>
                        <input type="text" id="reg-name" name="name" value="{{ old('name') }}" required placeholder="Nama lengkap Anda" class="rs-input w-full">
                    </div>
                    <div>
                        <label for="reg-email" class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                        <input type="email" id="reg-email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="rs-input w-full">
                    </div>
                    <div>
                        <label for="reg-password" class="block text-sm font-medium text-slate-700 mb-1.5">Kata Sandi</label>
                        <input type="password" id="reg-password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="rs-input w-full">
                    </div>
                    <div id="field-student-code">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode Kelas <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <input type="text" name="class_code" value="{{ old('class_code') }}" placeholder="Contoh: RS-RPL1" class="rs-input w-full font-mono-code uppercase">
                    </div>
                    <div id="field-parent-code" class="hidden">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kode Tautan Anak <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <input type="text" name="parent_code" value="{{ old('parent_code') }}" placeholder="Contoh: WALI-DM01" class="rs-input w-full font-mono-code uppercase">
                    </div>
                    <div id="field-teacher-subject" class="hidden">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Mata Pelajaran</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Contoh: Basis Data" class="rs-input w-full">
                    </div>
                    <button type="submit" class="rs-btn rs-btn-primary w-full justify-center py-3">Buat Akun &amp; Masuk</button>
                </form>
            </div>
        </div>
    </main>
</div>

@push('scripts')
<script>
    const TAB_ON = @json($tabOn), TAB_OFF = @json($tabOff);
    function switchAuthTab(tab) {
        const isLogin = tab === 'login';
        document.getElementById('form-login').classList.toggle('hidden', !isLogin);
        document.getElementById('form-register').classList.toggle('hidden', isLogin);
        document.getElementById('tab-btn-login').className = isLogin ? TAB_ON : TAB_OFF;
        document.getElementById('tab-btn-register').className = !isLogin ? TAB_ON : TAB_OFF;
    }
    function selectRole(role) {
        document.getElementById('reg-role').value = role;
        document.querySelectorAll('.role-pill').forEach(b => {
            const on = b.dataset.role === role;
            b.setAttribute('aria-checked', on ? 'true' : 'false');
            b.classList.toggle('bg-[#1769AA]', on);
            b.classList.toggle('text-white', on);
            b.classList.toggle('border-[#1769AA]', on);
            b.classList.toggle('shadow-sm', on);
            b.classList.toggle('bg-white', !on);
            b.classList.toggle('text-slate-600', !on);
            b.classList.toggle('border-slate-200', !on);
        });
        toggleRoleFields();
    }
    function toggleRoleFields() {
        const role = document.getElementById('reg-role').value;
        document.getElementById('field-student-code').classList.toggle('hidden', role !== 'student');
        document.getElementById('field-parent-code').classList.toggle('hidden', role !== 'parent');
        document.getElementById('field-teacher-subject').classList.toggle('hidden', role !== 'teacher');
    }
    function fillAccount(email, pass) {
        switchAuthTab('login');
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = pass;
    }
    selectRole(document.getElementById('reg-role').value || 'student');
</script>
@endpush
@endsection
