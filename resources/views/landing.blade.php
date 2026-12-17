@extends('layouts.app')

@section('title', 'RuangSekolah — Portal Akademik ' . $school['name'])
@section('meta_description', 'RuangSekolah menghubungkan guru, siswa, dan orang tua melalui Teacher Hub, Student Hub, dan Parent Hub dalam satu platform.')

@section('content')
@php
    $dashRoute = null;
    if ($sessionUser) {
        $dashRoute = match($sessionUser['role']) {
            'teacher' => route('teacher.dashboard'),
            'student' => route('student.dashboard'),
            'parent' => route('parent.dashboard'),
            default => route('auth.show')
        };
    }
    $roles = [
        ['title' => 'Teacher Hub', 'tag' => 'Guru', 'accent' => 'bg-[#1769AA] text-white', 'ring' => 'hover:border-[#BFDBFE]',
         'points' => ['Kelola nilai, kehadiran, dan partisipasi', 'Tinjau analisis risiko siswa', 'Verifikasi laporan sebelum dikirim']],
        ['title' => 'Student Hub', 'tag' => 'Siswa', 'accent' => 'bg-[#8DD6B0] text-[#047857]', 'ring' => 'hover:border-[#8DD6B0]',
         'points' => ['Atur prioritas lewat Smart Scheduler', 'Catat kehadiran dengan Smart Attendance', 'Isi Reflection Check-in harian']],
        ['title' => 'Parent Hub', 'tag' => 'Orang Tua', 'accent' => 'bg-[#F7C95C] text-slate-900', 'ring' => 'hover:border-[#F7C95C]',
         'points' => ['Pantau nilai dan kehadiran anak', 'Terima Parent Nudge yang terverifikasi', 'Panduan pendampingan di rumah']],
    ];
@endphp
<div class="min-h-screen flex flex-col bg-white">
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-slate-200/70">
        <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
                <span class="hidden sm:inline-block bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $school['name'] }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-medium text-slate-600" aria-label="Navigasi utama">
                <a href="#peran" class="px-3 py-2 rounded-lg hover:text-[#1769AA] hover:bg-[#EAF4FF]/60 transition">Ekosistem</a>
                <a href="#alur" class="px-3 py-2 rounded-lg hover:text-[#1769AA] hover:bg-[#EAF4FF]/60 transition">Cara Kerja</a>
            </nav>

            <div class="flex items-center gap-2">
                @if ($sessionUser)
                    <a href="{{ $dashRoute }}" class="bg-[#1769AA] hover:bg-[#12558C] text-white rounded-xl px-5 py-2 text-sm font-semibold shadow-sm transition">Buka Portal</a>
                @else
                    <a href="{{ route('auth.show') }}" class="text-slate-700 hover:bg-slate-100 rounded-xl px-4 py-2 text-sm font-medium transition">Masuk</a>
                    <a href="{{ route('register') }}" class="bg-[#1769AA] hover:bg-[#12558C] text-white rounded-xl px-5 py-2 text-sm font-semibold shadow-sm transition">Daftar</a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{-- Hero --}}
        <section class="relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-b from-sky-50/70 via-white to-white"></div>
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-sky-200/30 blur-3xl"></div>
            <div class="relative w-full max-w-[1440px] mx-auto px-5 sm:px-8 py-16 sm:py-24 grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                <div class="rs-fade-up space-y-6 max-w-xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F7C95C]"></span>
                        Portal Akademik Resmi {{ $school['name'] }}
                    </span>
                    <h1 class="font-display text-4xl sm:text-5xl lg:text-[3.4rem] font-extrabold tracking-tight text-slate-900 leading-[1.1]">
                        Satu ruang untuk <span class="text-[#1769AA]">guru, siswa,</span> dan <span class="text-[#0EA5E9]">orang tua</span>.
                    </h1>
                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
                        Pantau perkembangan belajar, kehadiran, dan tindak lanjut dalam satu platform yang ringkas.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        @if ($sessionUser)
                            <a href="{{ $dashRoute }}" class="rs-btn rs-btn-primary px-6 py-3">Buka Portal &rarr;</a>
                        @else
                            <a href="{{ route('register') }}" class="rs-btn rs-btn-primary px-6 py-3">Mulai Sekarang &rarr;</a>
                            <a href="{{ route('auth.show') }}" class="rs-btn rs-btn-ghost px-6 py-3">Masuk ke Portal</a>
                        @endif
                    </div>
                </div>
                <div class="relative rs-fade-up">
                    <div class="absolute -inset-3 rounded-[2rem] bg-gradient-to-tr from-[#1769AA]/12 to-[#8DD6B0]/25 blur-xl"></div>
                    <img src="{{ asset('images/hero-school.jpg') }}" alt="Lingkungan sekolah {{ $school['name'] }}"
                         class="relative w-full aspect-[4/3] object-cover rounded-3xl shadow-xl ring-1 ring-slate-200/60">
                    <div class="absolute -bottom-5 left-5 bg-white rounded-2xl shadow-lg border border-slate-100 px-4 py-3 flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">&#10003;</span>
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Diverifikasi guru</div>
                            <div class="text-xs text-slate-500">Laporan ditinjau maks. <span class="num">48</span> jam</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Roles --}}
        <section id="peran" class="py-16 sm:py-24 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8">
                <div class="max-w-2xl mb-12">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-600">Tiga ruang kerja</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-2">Dirancang untuk setiap peran</h2>
                </div>
                <div class="grid md:grid-cols-3 gap-6">
                    @foreach ($roles as $r)
                        <article class="rs-card p-7 border border-slate-200/80 {{ $r['ring'] }} hover:-translate-y-1 hover:shadow-lg transition duration-300">
                            <div class="flex items-center justify-between mb-5">
                                <span class="w-11 h-11 rounded-xl {{ $r['accent'] }} flex items-center justify-center font-display font-bold">{{ substr($r['title'], 0, 1) }}</span>
                                <span class="rs-badge">{{ $r['tag'] }}</span>
                            </div>
                            <h3 class="rs-card-title text-lg">{{ $r['title'] }}</h3>
                            <ul class="mt-4 space-y-2.5">
                                @foreach ($r['points'] as $p)
                                    <li class="flex items-start gap-2.5 text-sm text-slate-600">
                                        <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-sky-400 shrink-0"></span>{{ $p }}
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Steps --}}
        <section id="alur" class="py-16 sm:py-20 bg-slate-50 border-y border-slate-200/70 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-12 items-center">
                <img src="{{ asset('images/collab-school.jpg') }}" alt="Kolaborasi guru dan siswa" class="w-full aspect-[16/10] object-cover rounded-3xl shadow-md">
                <div>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900">Cara kerja</h2>
                    <ol class="mt-8 space-y-6">
                        @foreach ([['Masuk sesuai peran', 'Gunakan akun Gmail sebagai Guru, Siswa, atau Orang Tua.'], ['Pantau & verifikasi', 'Data belajar diolah otomatis dan ditinjau guru.'], ['Kolaborasi terarah', 'Siswa dan orang tua menerima langkah tindak lanjut konkret.']] as $i => $s)
                            <li class="flex gap-4">
                                <span class="num w-9 h-9 rounded-full bg-white border border-slate-200 text-[#1769AA] font-bold text-sm flex items-center justify-center shrink-0 shadow-sm">{{ $i + 1 }}</span>
                                <div>
                                    <h3 class="font-semibold text-slate-900">{{ $s[0] }}</h3>
                                    <p class="text-sm text-slate-500 mt-0.5">{{ $s[1] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-white py-8">
        <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-7 w-auto object-contain">
                <span class="bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $school['name'] }}</span>
            </div>
            <div>Ekosistem Pembelajaran Terpadu</div>
        </div>
    </footer>
</div>
@endsection
