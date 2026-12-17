@extends('layouts.app')

@section('title', 'RuangSekolah — Ekosistem Akademik ' . ($school['name'] ?? 'SMK 1'))
@section('meta_description', 'RuangSekolah menghubungkan guru, siswa, dan orang tua melalui Teacher Hub, Student Hub, dan Parent Hub dalam satu ekosistem akademik terpadu.')

@php
    $schoolName = $school['name'] ?? 'SMK 1';
    $dashRoute = null;
    if (!empty($sessionUser)) {
        $dashRoute = match ($sessionUser['role'] ?? '') {
            'teacher' => route('teacher.dashboard'),
            'student' => route('student.dashboard'),
            'parent' => route('parent.dashboard'),
            default => route('auth.show'),
        };
    }

    $heatmapDemo = [
        'safe','safe','safe','warn','safe','safe','safe','safe',
        'safe','high','safe','safe','safe','warn','safe','safe',
        'safe','safe','warn','safe','high','safe','safe','safe',
    ];
    $heatColor = [
        'safe' => 'bg-[#8DD6B0]',
        'warn' => 'bg-[#F7C95C]',
        'high' => 'bg-[#FDA4AF]',
    ];
@endphp

@section('content')
<div class="min-h-screen flex flex-col bg-[#F7FAFC] text-slate-800">
    {{-- Sticky Navbar --}}
    <header class="sticky top-0 z-40 bg-white/85 backdrop-blur-md border-b border-slate-200/70">
        <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
                <span class="hidden sm:inline-block bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-medium text-slate-600" aria-label="Navigasi utama">
                <a href="#ekosistem" class="px-3.5 py-2 rounded-full hover:text-[#1769AA] hover:bg-[#EAF4FF]/70 transition">Ekosistem</a>
                <a href="#pratinjau" class="px-3.5 py-2 rounded-full hover:text-[#1769AA] hover:bg-[#EAF4FF]/70 transition">Pratinjau</a>
                <a href="#cara-kerja" class="px-3.5 py-2 rounded-full hover:text-[#1769AA] hover:bg-[#EAF4FF]/70 transition">Cara Kerja</a>
            </nav>

            <div class="flex items-center gap-2">
                @if ($dashRoute)
                    <a href="{{ $dashRoute }}" class="bg-[#1769AA] hover:bg-[#12558C] text-white rounded-full px-5 py-2 text-sm font-semibold shadow-sm transition">
                        Buka Portal
                    </a>
                @else
                    <a href="{{ route('auth.show') }}" class="text-slate-700 hover:bg-slate-100 rounded-full px-4 py-2 text-sm font-medium transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="bg-[#1769AA] hover:bg-[#12558C] text-white rounded-full px-5 py-2 text-sm font-semibold shadow-sm transition">
                        Daftar
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{-- Hero Section --}}
        <section class="relative overflow-hidden bg-gradient-to-b from-[#EAF4FF]/70 via-[#F7FAFC] to-[#F7FAFC]">
            <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#8DD6B0]/25 blur-3xl"></div>
            <div class="pointer-events-none absolute top-28 -left-24 w-72 h-72 rounded-full bg-[#F7C95C]/20 blur-3xl"></div>

            <div class="relative w-full max-w-[1440px] mx-auto px-5 sm:px-8 py-10 sm:py-16 lg:py-20 grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-5 max-w-xl rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200/80 text-xs font-semibold text-[#1769AA] shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-[#8DD6B0]"></span>
                        Ekosistem Akademik Terpadu
                    </span>

                    <h1 class="font-display text-4xl sm:text-5xl lg:text-[3.35rem] font-extrabold tracking-tight text-slate-900 leading-[1.08]">
                        Satu ruang untuk <span class="text-[#1769AA]">guru, siswa,</span> dan <span class="text-emerald-600">orang tua</span>.
                    </h1>

                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
                        Pantau nilai lintas 5 mata pelajaran, kehadiran harian, serta laporan analisis terverifikasi guru dalam satu platform yang lembut dan mudah dipahami.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @if ($dashRoute)
                            <a href="{{ $dashRoute }}" class="bg-[#1769AA] hover:bg-[#12558C] text-white rounded-full px-6 py-3 text-sm font-semibold shadow-sm transition">
                                Masuk Ekosistem &rarr;
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="bg-[#1769AA] hover:bg-[#12558C] text-white rounded-full px-6 py-3 text-sm font-semibold shadow-sm transition">
                                Mulai Sekarang &rarr;
                            </a>
                        @endif
                        <a href="#pratinjau" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 rounded-full px-6 py-3 text-sm font-semibold shadow-sm transition">
                            Lihat Pratinjau
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 text-xs font-medium text-slate-600">
                        <span class="rounded-full bg-white/90 border border-slate-200/70 px-3 py-1 num">5 Mata Pelajaran</span>
                        <span class="rounded-full bg-white/90 border border-slate-200/70 px-3 py-1 num">Verifikasi 48 Jam</span>
                        <span class="rounded-full bg-white/90 border border-slate-200/70 px-3 py-1">Akses 3 Peran</span>
                    </div>
                </div>

                {{-- Floating Collage Preview --}}
                <div class="lg:col-span-6 relative rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <div class="relative rounded-3xl p-2 bg-white border border-slate-200/70 rs-shadow-soft">
                        <img src="{{ asset('images/hero-school.jpg') }}" alt="Suasana belajar di {{ $schoolName }}"
                             class="w-full aspect-[16/11] object-cover rounded-2xl">
                    </div>

                    {{-- Floating Card 1: Smart Attendance --}}
                    <div class="hidden sm:flex items-center gap-3 absolute -top-4 -left-4 rounded-2xl bg-white/95 backdrop-blur border border-blue-200/80 shadow-lg px-4 py-3">
                        <span class="w-9 h-9 rounded-xl bg-[#EAF4FF] text-[#1769AA] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        <div>
                            <div class="text-xs font-semibold text-slate-900">Smart Attendance</div>
                            <div class="text-[11px] text-emerald-700 font-semibold num">Hadir · 07.18</div>
                        </div>
                    </div>

                    {{-- Floating Card 2: Progress Belajar --}}
                    <div class="hidden sm:flex items-center gap-3 absolute top-1/2 -right-4 -translate-y-1/2 rounded-2xl bg-white/95 backdrop-blur border border-emerald-200/80 shadow-lg px-3.5 py-2.5">
                        <div class="relative w-11 h-11 shrink-0">
                            <svg class="w-11 h-11 -rotate-90" viewBox="0 0 44 44">
                                <circle cx="22" cy="22" r="17" fill="none" stroke="#E2E8F0" stroke-width="4.5"/>
                                <circle cx="22" cy="22" r="17" fill="none" stroke="#8DD6B0" stroke-width="4.5" stroke-linecap="round" stroke-dasharray="106.8" stroke-dashoffset="26.7"/>
                            </svg>
                            <span class="absolute inset-0 flex items-center justify-center text-[10px] font-bold text-slate-900 num">75%</span>
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-slate-900">Progress Belajar</div>
                            <div class="text-[11px] text-slate-500 num">9/12 tugas selesai</div>
                        </div>
                    </div>

                    {{-- Floating Card 3: Terverifikasi Guru --}}
                    <div class="flex items-center gap-3 absolute -bottom-4 left-4 sm:left-8 rounded-2xl bg-white/95 backdrop-blur border border-amber-200/80 shadow-lg px-4 py-3">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-[#047857] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                        </span>
                        <div>
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#047857]">Terverifikasi Guru</span>
                            <div class="text-[11px] text-slate-500">Laporan ditinjau maks. <span class="num">48</span> jam</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 2: Tiga Ruang Kerja --}}
        <section id="ekosistem" class="py-16 sm:py-20 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 space-y-10">
                <div class="max-w-2xl rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#1769AA]">Tiga Ruang Kerja</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5">Dirancang untuk setiap peran</h2>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    {{-- Teacher Hub --}}
                    <article class="rs-reveal opacity-0 translate-y-4 rounded-3xl bg-white border border-slate-200/70 hover:border-blue-300 rs-shadow-soft p-6 sm:p-7 flex flex-col justify-between gap-6 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-lg">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="w-12 h-12 rounded-2xl bg-[#EAF4FF] text-[#1769AA] flex items-center justify-center">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                </span>
                                <span class="rs-badge rs-badge-info">Guru</span>
                            </div>
                            <h3 class="font-display text-xl font-bold text-slate-900">Teacher Hub</h3>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#1769AA] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Kelola kelas, tugas, nilai, dan impor CSV</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#1769AA] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Pantau heatmap risiko siswa secara dinamis</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#1769AA] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Verifikasi laporan dalam batas 48 jam</li>
                            </ul>
                        </div>
                        <button type="button" onclick="openHubPreview('teacher')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1769AA] hover:underline w-fit">
                            Lihat Pratinjau &rarr;
                        </button>
                    </article>

                    {{-- Student Hub --}}
                    <article class="rs-reveal opacity-0 translate-y-4 rounded-3xl bg-white border border-slate-200/70 hover:border-emerald-300 rs-shadow-soft p-6 sm:p-7 flex flex-col justify-between gap-6 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-lg">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="w-12 h-12 rounded-2xl bg-emerald-50 text-[#059669] flex items-center justify-center">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                </span>
                                <span class="rs-badge rs-badge-success">Siswa</span>
                            </div>
                            <h3 class="font-display text-xl font-bold text-slate-900">Student Hub</h3>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#059669] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Absen harian lewat Smart Attendance</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#059669] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Atur jadwal di Smart Scheduler 5 mapel</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#059669] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Lacak tugas 3-tahap &amp; Reflection Check-in</li>
                            </ul>
                        </div>
                        <button type="button" onclick="openHubPreview('student')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#059669] hover:underline w-fit">
                            Lihat Pratinjau &rarr;
                        </button>
                    </article>

                    {{-- Parent Hub --}}
                    <article class="rs-reveal opacity-0 translate-y-4 rounded-3xl bg-white border border-slate-200/70 hover:border-amber-300 rs-shadow-soft p-6 sm:p-7 flex flex-col justify-between gap-6 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-lg">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="w-12 h-12 rounded-2xl bg-amber-50 text-[#D97706] flex items-center justify-center">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                </span>
                                <span class="rs-badge rs-badge-warning">Orang Tua</span>
                            </div>
                            <h3 class="font-display text-xl font-bold text-slate-900">Parent Hub</h3>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#D97706] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Pantau nilai &amp; kehadiran anak lintas mapel</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#D97706] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Terima laporan berstatus verifikasi jelas</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#D97706] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Jalankan checklist Parent Nudge di rumah</li>
                            </ul>
                        </div>
                        <button type="button" onclick="openHubPreview('parent')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#D97706] hover:underline w-fit">
                            Lihat Pratinjau &rarr;
                        </button>
                    </article>
                </div>
            </div>
        </section>

        {{-- Section 3: Interactive Hub Preview --}}
        <section id="pratinjau" class="py-12 sm:py-16 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8">
                <div class="rs-reveal opacity-0 translate-y-4 transition-all duration-700 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-6 sm:p-8 lg:p-10 space-y-8">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#1769AA]">Pratinjau Interaktif</span>
                            <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Lihat cara kerja tiap portal</h2>
                        </div>
                        <div class="inline-flex items-center gap-1 bg-slate-100 rounded-full p-1 self-start" role="tablist">
                            <button type="button" data-prev-btn="teacher" onclick="openHubPreview('teacher', false)" aria-selected="true"
                                    class="prev-tab rs-tab !rounded-full">Teacher Hub</button>
                            <button type="button" data-prev-btn="student" onclick="openHubPreview('student', false)" aria-selected="false"
                                    class="prev-tab rs-tab !rounded-full">Student Hub</button>
                            <button type="button" data-prev-btn="parent" onclick="openHubPreview('parent', false)" aria-selected="false"
                                    class="prev-tab rs-tab !rounded-full">Parent Hub</button>
                        </div>
                    </div>

                    {{-- Preview Panel: Teacher Hub --}}
                    <div data-prev-panel="teacher" class="prev-panel transition-opacity duration-300 opacity-100 space-y-5">
                        <div class="rounded-2xl bg-[#FFFBEB] border border-[#F7C95C] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="text-sm font-medium text-amber-900">
                                <span class="num font-bold">5</span> laporan menunggu verifikasi sebelum batas <span class="num">48</span> jam
                            </div>
                            <span class="rounded-full bg-[#1769AA] text-white px-4 py-1.5 text-xs font-semibold">Tinjau Sekarang &rarr;</span>
                        </div>
                        <div class="grid md:grid-cols-12 gap-5">
                            <div class="md:col-span-5 rounded-2xl bg-[#F7FAFC] border border-slate-200/70 p-5 space-y-4">
                                <div class="text-sm font-bold text-slate-900">Pengumpulan Tugas</div>
                                <div class="flex items-baseline justify-between">
                                    <span class="num text-3xl font-bold text-slate-900">107/129</span>
                                    <span class="num text-sm font-semibold text-[#047857]">83%</span>
                                </div>
                                <div class="rs-progress"><div class="rs-progress-bar" style="width: 83%"></div></div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="rs-badge rs-badge-success num">107 Selesai</span>
                                    <span class="rs-badge rs-badge-neutral num">22 Belum</span>
                                </div>
                            </div>
                            <div class="md:col-span-7 rounded-2xl bg-[#F7FAFC] border border-slate-200/70 p-5 space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm font-bold text-slate-900">Heatmap Risiko Kelas</div>
                                    <div class="flex items-center gap-3 text-[11px] text-slate-500">
                                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#8DD6B0]"></span>Aman</span>
                                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#F7C95C]"></span>Pantau</span>
                                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#FDA4AF]"></span>Tinggi</span>
                                    </div>
                                </div>
                                <div class="grid grid-cols-8 gap-2">
                                    @foreach ($heatmapDemo as $idx => $lvl)
                                        <div title="Siswa #{{ $idx + 1 }} — {{ ucfirst($lvl) }}"
                                             class="h-8 rounded-lg {{ $heatColor[$lvl] }} opacity-90 hover:opacity-100 hover:scale-105 transition"></div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Preview Panel: Student Hub --}}
                    <div data-prev-panel="student" class="prev-panel hidden transition-opacity duration-300 opacity-0 space-y-5">
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            @foreach ([
                                ['Desain Grafis', '82', '#1769AA', 'bg-[#EAF4FF]/70 border-blue-200/80'],
                                ['Matematika', '71', '#4F46E5', 'bg-indigo-50/70 border-indigo-200/80'],
                                ['B. Indonesia', '86', '#059669', 'bg-emerald-50/70 border-emerald-200/80'],
                                ['B. Inggris', '84', '#D97706', 'bg-amber-50/70 border-amber-200/80'],
                                ['Informatika', '88', '#0284C7', 'bg-sky-50/70 border-sky-200/80'],
                            ] as $m)
                                <div style="border-top: 3px solid {{ $m[2] }}" class="rounded-2xl border {{ $m[3] }} p-3.5 space-y-1.5">
                                    <div class="text-xs font-bold text-slate-900 truncate">{{ $m[0] }}</div>
                                    <div class="num text-xl font-bold text-slate-900">{{ $m[1] }}</div>
                                </div>
                            @endforeach
                        </div>
                        <div class="grid md:grid-cols-12 gap-5">
                            <div class="md:col-span-4 rounded-2xl bg-emerald-50/60 border border-emerald-200/80 p-5 flex items-center gap-4">
                                <div class="relative w-20 h-20 shrink-0">
                                    <svg class="w-20 h-20 -rotate-90" viewBox="0 0 80 80">
                                        <circle cx="40" cy="40" r="32" fill="none" stroke="#E2E8F0" stroke-width="8"/>
                                        <circle cx="40" cy="40" r="32" fill="none" stroke="#1769AA" stroke-width="8" stroke-linecap="round" stroke-dasharray="201" stroke-dashoffset="50.2"/>
                                    </svg>
                                    <span class="absolute inset-0 flex items-center justify-center num text-lg font-bold text-slate-900">75%</span>
                                </div>
                                <div class="space-y-1">
                                    <div class="text-sm font-bold text-slate-900">Progress Belajar</div>
                                    <div class="text-xs text-slate-600 num">9/12 tugas selesai</div>
                                </div>
                            </div>
                            <div class="md:col-span-8 rounded-2xl bg-[#F7FAFC] border border-slate-200/70 p-5 space-y-2.5">
                                <div class="text-sm font-bold text-slate-900 mb-2">Smart Scheduler</div>
                                @foreach ([
                                    ['16.00 - 16.30', 'Latihan Tipografi', 'border-l-[#1769AA]', 'rs-badge-success', 'Selesai'],
                                    ['18.30 - 19.15', 'Latihan Aljabar', 'border-l-[#4F46E5]', 'rs-badge-warning', 'Berikutnya'],
                                    ['19.30 - 20.00', 'Review Algoritma', 'border-l-[#0284C7]', 'rs-badge-neutral', 'Terjadwal'],
                                ] as $bl)
                                    <div class="rounded-2xl bg-white border border-slate-200/70 border-l-4 {{ $bl[2] }} px-4 py-2.5 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="num text-xs font-semibold text-slate-500 whitespace-nowrap">{{ $bl[0] }}</span>
                                            <span class="text-sm font-semibold text-slate-800 truncate">{{ $bl[1] }}</span>
                                        </div>
                                        <span class="rs-badge {{ $bl[3] }}">{{ $bl[4] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Preview Panel: Parent Hub (Interactive Demo Checklist) --}}
                    <div data-prev-panel="parent" class="prev-panel hidden transition-opacity duration-300 opacity-0 grid md:grid-cols-12 gap-5">
                        <div class="md:col-span-5 rounded-2xl bg-[#EAF4FF]/65 border border-blue-200/80 p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <span class="rs-badge rs-badge-success">Terverifikasi Guru</span>
                                <div class="font-display text-lg font-bold text-slate-900">Perlu Pendampingan Ringan</div>
                                <p class="text-xs text-slate-600">Rata-rata nilai lintas 5 mapel <span class="num text-slate-900">80.4</span> (di atas KKM <span class="num">75</span>). Fokuskan latihan pada Matematika.</p>
                            </div>
                            <div class="flex items-end gap-2 h-16 pt-2">
                                @foreach ([82, 71, 86, 84, 88] as $i => $val)
                                    <div class="flex-1 rounded-t-lg {{ $val >= 75 ? 'bg-[#1769AA]' : 'bg-[#F7C95C]' }}" style="height: {{ $val }}%"></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="md:col-span-7 rounded-2xl bg-amber-50/75 border border-[#F7C95C] p-5 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="text-sm font-bold text-slate-900">Parent Nudge <span class="font-normal text-xs text-amber-900/70">(coba centang)</span></div>
                                <span id="demo-nudge-count" class="rs-badge rs-badge-warning num">1/3 selesai</span>
                            </div>
                            @foreach ([
                                ['Diskusikan target belajar 15 menit malam ini', true],
                                ['Dampingi latihan soal Matematika sebelum 19.00', false],
                                ['Beri apresiasi untuk tugas yang sudah selesai', false],
                            ] as $dn)
                                <button type="button" onclick="toggleDemoNudge(this)" data-done="{{ $dn[1] ? '1' : '0' }}"
                                        class="demo-nudge w-full text-left rounded-2xl bg-white border {{ $dn[1] ? 'border-[#8DD6B0]' : 'border-amber-200' }} px-4 py-2.5 flex items-center gap-3 transition hover:shadow-sm">
                                    <span class="demo-box w-5 h-5 rounded-md flex items-center justify-center shrink-0 border {{ $dn[1] ? 'bg-[#047857] border-[#047857] text-white' : 'border-amber-400 bg-white' }}">
                                        @if ($dn[1]) &#10003; @endif
                                    </span>
                                    <span class="demo-text text-sm font-medium {{ $dn[1] ? 'line-through text-slate-400' : 'text-slate-800' }}">{{ $dn[0] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 4: Cara Kerja (4 Langkah Horizontal) --}}
        <section id="cara-kerja" class="py-16 sm:py-20 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 space-y-10">
                <div class="max-w-2xl rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#1769AA]">Alur Ekosistem</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5">Cara kerja dalam 4 langkah</h2>
                </div>

                <div class="relative grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="hidden md:block absolute top-6 left-10 right-10 border-t-2 border-dashed border-slate-300/80 z-0"></div>
                    @foreach ([
                        ['1', 'Input & Aktivitas', 'Guru mencatat nilai dan kehadiran; siswa mengisi Smart Attendance serta Reflection Check-in.', 'bg-[#EAF4FF] text-[#1769AA] border-blue-200'],
                        ['2', 'AI Analytics', 'Sistem menganalisis pola nilai, kehadiran, dan refleksi lintas 5 mata pelajaran.', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                        ['3', 'Verifikasi 48 Jam', 'Guru meninjau dan memverifikasi laporan melalui aksi Setujui, Sesuaikan, atau Batalkan.', 'bg-amber-50 text-[#D97706] border-amber-200'],
                        ['4', 'Pendampingan Rumah', 'Orang tua menerima laporan berlabel status jelas beserta panduan Parent Nudge.', 'bg-emerald-50 text-[#059669] border-emerald-200'],
                    ] as $step)
                        <div class="rs-reveal opacity-0 translate-y-4 transition-all duration-700 relative z-10 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-6 space-y-3">
                            <span class="num w-11 h-11 rounded-full border {{ $step[3] }} font-bold text-sm flex items-center justify-center shadow-sm">
                                {{ $step[0] }}
                            </span>
                            <h3 class="font-display text-base font-bold text-slate-900">{{ $step[1] }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $step[2] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    {{-- Compact Footer --}}
<footer class="bg-white border-t border-slate-200/70 py-6">
    <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
        <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-7 w-auto object-contain">
        <p class="text-xs font-medium text-slate-400">
            &copy; {{ date('Y') }} RuangSekolah
        </p>
    </div>
</footer>
</div>

@push('scripts')
<script>
    function openHubPreview(hub, shouldScroll = true) {
        document.querySelectorAll('.prev-tab').forEach(b => {
            b.setAttribute('aria-selected', b.dataset.prevBtn === hub ? 'true' : 'false');
        });
        document.querySelectorAll('.prev-panel').forEach(p => {
            const show = p.dataset.prevPanel === hub;
            if (show) {
                p.classList.remove('hidden');
                requestAnimationFrame(() => p.classList.remove('opacity-0'));
            } else {
                p.classList.add('opacity-0');
                p.classList.add('hidden');
            }
        });
        if (shouldScroll) {
            document.getElementById('pratinjau')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function toggleDemoNudge(btn) {
        const done = btn.dataset.done === '1';
        const next = !done;
        btn.dataset.done = next ? '1' : '0';
        btn.classList.toggle('border-[#8DD6B0]', next);
        btn.classList.toggle('border-amber-200', !next);
        const box = btn.querySelector('.demo-box');
        box.innerHTML = next ? '&#10003;' : '';
        box.className = 'demo-box w-5 h-5 rounded-md flex items-center justify-center shrink-0 border ' +
            (next ? 'bg-[#047857] border-[#047857] text-white' : 'border-amber-400 bg-white');
        const txt = btn.querySelector('.demo-text');
        txt.classList.toggle('line-through', next);
        txt.classList.toggle('text-slate-400', next);
        txt.classList.toggle('text-slate-800', !next);

        const all = document.querySelectorAll('.demo-nudge');
        const count = Array.from(all).filter(el => el.dataset.done === '1').length;
        const badge = document.getElementById('demo-nudge-count');
        if (badge) badge.textContent = `${count}/${all.length} selesai`;
    }

    // Scroll reveal via IntersectionObserver
    const reveals = document.querySelectorAll('.rs-reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('opacity-0', 'translate-y-4');
                    entry.target.classList.add('opacity-100', 'translate-y-0');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        reveals.forEach(el => io.observe(el));
    } else {
        reveals.forEach(el => el.classList.remove('opacity-0', 'translate-y-4'));
    }
</script>
@endpush
@endsection
