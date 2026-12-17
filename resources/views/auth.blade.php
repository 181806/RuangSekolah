@extends('layouts.app')

@section('title', 'Masuk & Daftar — RuangSekolah SMK 1')

@section('content')
@php
    $activeTab = session('tab', $initialTab ?? 'login');
@endphp
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 via-white to-sky-50 p-4 sm:p-8">
    <div class="w-full max-w-5xl bg-white rounded-3xl border border-blue-100 shadow-xl overflow-hidden grid md:grid-cols-12">
        <!-- Left Panel -->
        <div class="md:col-span-5 bg-gradient-to-br from-blue-600 to-sky-500 text-white p-10 sm:p-12 flex flex-col justify-between">
            <div>
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 text-white/90 hover:text-white text-xs font-semibold mb-8">
                    &larr; Kembali ke Beranda
                </a>
                <h1 class="text-2xl font-extrabold tracking-tight">RuangSekolah SMK 1</h1>
                <p class="text-sm text-blue-100 mt-2 leading-relaxed">
                    Masuk menggunakan alamat <strong class="text-white">@gmail.com</strong> dengan kata sandi minimal 8 karakter.
                </p>
            </div>

            <!-- Active Accounts Quick Select -->
            <div class="mt-8 space-y-2.5">
                <div class="text-[11px] uppercase tracking-wider font-bold text-blue-100">Pilih Cepat Akun Aktif</div>
                <button type="button" onclick="fillAccount('budi.santoso@gmail.com', 'guru12345')"
                        class="w-full text-left px-3.5 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 transition flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold">Guru — Budi Santoso</div>
                        <div class="text-[11px] text-blue-100 font-mono-code">budi.santoso@gmail.com</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-amber-400 text-slate-900 text-[10px] font-bold">Guru</span>
                </button>
                <button type="button" onclick="fillAccount('dimas.pratama@gmail.com', 'siswa1234')"
                        class="w-full text-left px-3.5 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 transition flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold">Siswa — Dimas Pratama</div>
                        <div class="text-[11px] text-blue-100 font-mono-code">dimas.pratama@gmail.com</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-400 text-slate-900 text-[10px] font-bold">Siswa</span>
                </button>
                <button type="button" onclick="fillAccount('ratna.dewi@gmail.com', 'ortu12345')"
                        class="w-full text-left px-3.5 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 transition flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold">Orang Tua — Ibu Ratna</div>
                        <div class="text-[11px] text-blue-100 font-mono-code">ratna.dewi@gmail.com</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-white text-blue-700 text-[10px] font-bold">Orang Tua</span>
                </button>
            </div>
        </div>

        <!-- Right Form -->
        <div class="md:col-span-7 p-7 sm:p-10">
            <div class="grid grid-cols-2 p-1 rounded-xl bg-blue-50 mb-6">
                <button type="button" id="tab-btn-login" onclick="switchAuthTab('login')"
                        class="py-2 text-sm font-bold rounded-lg transition {{ $activeTab === 'login' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600' }}">
                    Masuk
                </button>
                <button type="button" id="tab-btn-register" onclick="switchAuthTab('register')"
                        class="py-2 text-sm font-bold rounded-lg transition {{ $activeTab === 'register' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600' }}">
                    Daftar Akun
                </button>
            </div>

            <!-- Login -->
            <form id="form-login" action="{{ route('auth.login') }}" method="POST" class="space-y-4 {{ $activeTab === 'login' ? '' : 'hidden' }}">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Email (@gmail.com)</label>
                    <input type="email" name="email" id="login-email" value="{{ old('email') }}" autocomplete="off" required
                            placeholder="nama@gmail.com"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi (Minimal 8 Karakter)</label>
                    <input type="password" name="password" id="login-password" autocomplete="new-password" required minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition shadow-sm">
                    Masuk ke Portal
                </button>
            </form>

            <!-- Register -->
            <form id="form-register" action="{{ route('auth.register') }}" method="POST" class="space-y-3.5 {{ $activeTab === 'register' ? '' : 'hidden' }}">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Peran Akun</label>
                    <select name="role" id="reg-role" onchange="toggleRoleFields()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        <option value="student" {{ old('role') === 'student' ? 'selected' : '' }}>Siswa</option>
                        <option value="parent" {{ old('role') === 'parent' ? 'selected' : '' }}>Orang Tua / Wali</option>
                        <option value="teacher" {{ old('role') === 'teacher' ? 'selected' : '' }}>Guru Pengampu</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama lengkap Anda"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email (@gmail.com)</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi (Minimal 8 Karakter)</label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>

                <div id="field-student-code">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Kelas (Opsional)</label>
                    <input type="text" name="class_code" value="{{ old('class_code') }}" placeholder="Contoh: RS-RPL1"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono-code uppercase">
                </div>
                <div id="field-parent-code" class="hidden">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Tautan Anak (Opsional)</label>
                    <input type="text" name="parent_code" value="{{ old('parent_code') }}" placeholder="Contoh: WALI-DM01"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono-code uppercase">
                </div>
                <div id="field-teacher-subject" class="hidden">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran</label>
                    <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Contoh: Basis Data"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition">
                    Buat Akun &amp; Masuk
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function switchAuthTab(tab) {
        const isLogin = tab === 'login';
        document.getElementById('form-login').classList.toggle('hidden', !isLogin);
        document.getElementById('form-register').classList.toggle('hidden', isLogin);
        document.getElementById('tab-btn-login').className = isLogin
            ? 'py-2 text-sm font-bold rounded-lg transition bg-white text-blue-700 shadow-sm'
            : 'py-2 text-sm font-bold rounded-lg transition text-slate-600';
        document.getElementById('tab-btn-register').className = !isLogin
            ? 'py-2 text-sm font-bold rounded-lg transition bg-white text-blue-700 shadow-sm'
            : 'py-2 text-sm font-bold rounded-lg transition text-slate-600';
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
    toggleRoleFields();
</script>
@endpush
@endsection
