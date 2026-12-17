@extends('layouts.app')

@section('title', 'RuangSekolah — Portal Akademik SMK 1')

@section('content')
<div class="min-h-screen flex flex-col bg-white">
    <!-- Navbar Bersih -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 h-20 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center font-extrabold text-lg shadow-sm">
                    R
                </div>
                <div>
                    <div class="font-extrabold text-slate-900 text-base leading-none tracking-tight">RuangSekolah</div>
                    <div class="text-xs font-semibold text-blue-600 mt-1">{{ $school['name'] }}</div>
                </div>
            </a>

            <div class="flex items-center gap-3">
                @if ($sessionUser)
                    @php
                        $dashRoute = match($sessionUser['role']) {
                            'teacher' => route('teacher.dashboard'),
                            'student' => route('student.dashboard'),
                            'parent' => route('parent.dashboard'),
                            default => route('auth.show')
                        };
                    @endphp
                    <a href="{{ $dashRoute }}" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition">
                        Buka Portal
                    </a>
                @else
                    <a href="{{ route('auth.show') }}"
                       class="px-5 py-2.5 rounded-xl border border-blue-600 bg-white text-blue-700 text-sm font-bold hover:bg-blue-50 active:bg-blue-600 active:text-white transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-5 py-2.5 rounded-xl border border-blue-600 bg-white text-blue-700 text-sm font-bold hover:bg-blue-50 active:bg-blue-600 active:text-white transition">
                        Daftar Akun
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero Section: Foto Gedung Sekolah + Rata Kiri + Gradasi Kiri ke Kanan -->
    <section class="relative min-h-[560px] flex items-center overflow-hidden bg-blue-900">
        <img src="https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=1600&q=80"
             alt="Gedung SMK 1 RuangSekolah"
             onerror="this.onerror=null; this.src='https://www.buildingenclosureonline.com/ext/resources/2023/06/12/Grover-Cleveland-Charter-High-School-Courtyard_KLA-Translucent-Wall-System_KLA-Canopy-System__Photo-Credit_Kingspan-Light--Air.jpg?height=635&t=1686577060&width=1200';"
             class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-blue-950/80 via-blue-900/45 to-blue-900/10"></div>

        <div class="relative z-10 max-w-7xl w-full mx-auto px-6 lg:px-10 py-20">
            <div class="max-w-2xl text-left text-white space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-xs font-bold tracking-wider uppercase">
                    <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                    {{ $school['name'] }}
                </div>

                <h1 class="text-5xl sm:text-6xl font-extrabold tracking-tight leading-none drop-shadow-sm">
                    RuangSekolah
                </h1>

                <p class="text-lg sm:text-xl font-medium text-blue-50 leading-relaxed">
                    Guru, siswa, dan orang tua terhubung dalam satu ekosistem.
                </p>

                <div class="flex flex-wrap items-center gap-3.5 pt-2">
                    <a href="{{ route('auth.show') }}"
                       class="px-7 py-3 rounded-xl border-2 border-white/90 bg-white/15 backdrop-blur-md text-white font-bold text-sm hover:bg-white/25 active:bg-amber-400 active:border-amber-400 active:text-slate-900 transition shadow-sm">
                        Masuk ke Portal
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-7 py-3 rounded-xl border-2 border-white/90 bg-white/15 backdrop-blur-md text-white font-bold text-sm hover:bg-white/25 active:bg-amber-400 active:border-amber-400 active:text-slate-900 transition shadow-sm">
                        Daftar Akun
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 3 Roles Overview -->
    <section id="peran" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-10">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-widest text-blue-600">Tiga Ruang Kerja Terpadu</span>
                <h2 class="text-3xl font-extrabold text-slate-900 mt-2.5 tracking-tight">
                    Dirancang Sesuai Kebutuhan Setiap Peran
                </h2>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <div class="p-8 rounded-3xl border border-blue-100 bg-blue-50/35 hover:bg-white hover:shadow-lg transition space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-extrabold text-base">G</div>
                    <h3 class="text-lg font-extrabold text-slate-900">Teacher Hub</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Kelola kelas, nilai, kehadiran, dan partisipasi, serta tinjau analisis risiko siswa sebelum laporan diteruskan.
                    </p>
                </div>

                <div class="p-8 rounded-3xl border border-emerald-100 bg-emerald-50/35 hover:bg-white hover:shadow-lg transition space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-500 text-white flex items-center justify-center font-extrabold text-base">S</div>
                    <h3 class="text-lg font-extrabold text-slate-900">Student Hub</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Atur prioritas belajar lewat Smart Scheduler, catat kehadiran harian, dan pantau progres tugas secara langsung.
                    </p>
                </div>

                <div class="p-8 rounded-3xl border border-amber-100 bg-amber-50/45 hover:bg-white hover:shadow-lg transition space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-amber-400 text-slate-900 flex items-center justify-center font-extrabold text-base">O</div>
                    <h3 class="text-lg font-extrabold text-slate-900">Portal Orang Tua</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Pantau nilai, kehadiran, pesan guru, serta panduan pendampingan anak di rumah secara ringkas dan jelas.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="mt-auto bg-white border-t border-slate-200 py-8">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-500">
            <div><strong class="text-slate-900">RuangSekolah</strong> &middot; {{ $school['name'] }}</div>
            <div>Ekosistem Pembelajaran Terpadu</div>
        </div>
    </footer>
</div>
@endsection