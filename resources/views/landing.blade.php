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
<div class="min-h-screen flex flex-col bg-white text-slate-800">
    {{-- Sticky Navbar --}}
    <header class="sticky top-0 z-40 bg-white/85 backdrop-blur-md border-b border-slate-200/70">
        <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
                <span class="hidden sm:inline-block bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-medium text-slate-600" aria-label="Navigasi utama">
                <a href="#ekosistem" class="px-3.5 py-2 rounded-full hover:text-[#1769AA] hover:bg-[#EAF4FF]/70 transition">Ekosistem</a>
                <a href="#cara-kerja" class="px-3.5 py-2 rounded-full hover:text-[#1769AA] hover:bg-[#EAF4FF]/70 transition">Alur Keterhubungan</a>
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
        {{-- Section 1: Hero (Background Foto bg_school.jpg Tipis + Gradasi) --}}
        <section class="relative overflow-hidden bg-[#EFF6FF]">
            {{-- Background Foto Tipis --}}
            <img src="{{ asset('images/bg_school.jpg') }}"
                 alt=""
                 aria-hidden="true"
                 class="pointer-events-none select-none absolute inset-0 w-full h-full object-cover opacity-30">

            {{-- Lapisan Gradasi di Atas Background --}}
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#DCEEFF]/90 via-[#F0F7FF]/75 to-white/65"></div>

            {{-- Aksen Glow Halus --}}
            <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#8DD6B0]/25 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-0 -left-24 w-80 h-80 rounded-full bg-[#F7C95C]/20 blur-3xl"></div>

            {{-- Konten Hero --}}
            <div class="relative z-10 w-full max-w-[1440px] mx-auto px-5 sm:px-8 py-12 sm:py-16 lg:py-20 grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-5 max-w-xl rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/90 border border-blue-200/80 text-xs font-semibold text-[#1769AA] shadow-sm">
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
                        <a href="#ekosistem" class="bg-white hover:bg-blue-50/70 text-[#1769AA] border border-blue-200/80 rounded-full px-6 py-3 text-sm font-semibold shadow-sm transition">
                            Lihat Pratinjau
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 text-xs font-semibold">
                        <span class="rounded-full bg-white/90 text-[#1769AA] border border-blue-200/80 px-3 py-1 num">5 Mata Pelajaran</span>
                        <span class="rounded-full bg-amber-50/90 text-amber-700 border border-amber-200/80 px-3 py-1 num">Verifikasi 48 Jam</span>
                        <span class="rounded-full bg-emerald-50/90 text-emerald-700 border border-emerald-200/80 px-3 py-1">Akses 3 Peran</span>
                    </div>
                </div>

                {{-- Floating Collage Preview --}}
                <div class="lg:col-span-6 relative rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <div class="relative rounded-3xl p-2 bg-white border border-blue-100 rs-shadow-soft">
                        <img src="{{ asset('images/hero-school.jpg') }}" alt="Suasana belajar di {{ $schoolName }}"
                             class="w-full aspect-[16/11] object-cover rounded-2xl">
                    </div>

                    <div class="hidden sm:flex items-center gap-3 absolute -top-4 -left-4 rounded-2xl bg-white/95 backdrop-blur border border-blue-200/80 shadow-lg px-4 py-3">
                        <span class="w-9 h-9 rounded-xl bg-[#EAF4FF] text-[#1769AA] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        <div>
                            <div class="text-xs font-semibold text-slate-900">Smart Attendance</div>
                            <div class="text-[11px] text-emerald-700 font-semibold num">Hadir · 07.18</div>
                        </div>
                    </div>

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

        {{-- Section 2: Ekosistem & Pratinjau Interaktif --}}
        <section id="ekosistem" class="bg-white border-t border-slate-100 py-16 sm:py-24 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 space-y-10">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-[#1769AA]">Tiga Ruang Kerja</span>
                        <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-slate-900 mt-1.5">Dirancang untuk setiap peran</h2>
                    </div>

                    {{-- Tab Switcher --}}
                    <div class="inline-flex items-center gap-1 bg-slate-100 rounded-full p-1 self-start" role="tablist">
                        <button type="button" data-prev-btn="teacher" onclick="openHubPreview('teacher', false)" aria-selected="true"
                                class="prev-tab rs-tab !rounded-full">Teacher Hub</button>
                        <button type="button" data-prev-btn="student" onclick="openHubPreview('student', false)" aria-selected="false"
                                class="prev-tab rs-tab !rounded-full">Student Hub</button>
                        <button type="button" data-prev-btn="parent" onclick="openHubPreview('parent', false)" aria-selected="false"
                                class="prev-tab rs-tab !rounded-full">Parent Hub</button>
                    </div>
                </div>

                {{-- Unified Role Info + Interactive Preview --}}
                <div class="rs-reveal opacity-0 translate-y-4 transition-all duration-700 rounded-3xl bg-[#F7FAFC] border border-slate-200/80 p-6 sm:p-8 lg:p-10">
                    {{-- Panel: Teacher Hub --}}
                    <div data-prev-panel="teacher" class="prev-panel transition-opacity duration-300 opacity-100 grid lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-4 space-y-4">
                            <span class="rs-badge rs-badge-info">Guru · Teacher Hub</span>
                            <h3 class="font-display text-2xl font-bold text-slate-900">Pantau kelas lebih cepat dan berbasis data</h3>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#1769AA] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Kelola kelas, tugas, nilai, dan impor CSV</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#1769AA] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Pantau heatmap risiko siswa secara dinamis</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#1769AA] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Verifikasi laporan dalam batas 48 jam</li>
                            </ul>
                        </div>

                        <div class="lg:col-span-8 space-y-5">
                            <div class="rounded-2xl bg-[#FFFBEB] border border-[#F7C95C] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="text-sm font-medium text-amber-900">
                                    <span class="num font-bold">5</span> laporan menunggu verifikasi sebelum batas <span class="num">48</span> jam
                                </div>
                                <span class="rounded-full bg-[#1769AA] text-white px-4 py-1.5 text-xs font-semibold">Tinjau Sekarang &rarr;</span>
                            </div>
                            <div class="grid md:grid-cols-12 gap-5">
                                <div class="md:col-span-5 rounded-2xl bg-white border border-slate-200/70 p-5 space-y-4">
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
                                <div class="md:col-span-7 rounded-2xl bg-white border border-slate-200/70 p-5 space-y-4">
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
                    </div>

                    {{-- Panel: Student Hub --}}
                    <div data-prev-panel="student" class="prev-panel hidden transition-opacity duration-300 opacity-0 grid lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-4 space-y-4">
                            <span class="rs-badge rs-badge-success">Siswa · Student Hub</span>
                            <h3 class="font-display text-2xl font-bold text-slate-900">Teman belajar harian lintas 5 mata pelajaran</h3>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#059669] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Absen harian lewat Smart Attendance</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#059669] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Atur jadwal di Smart Scheduler 5 mapel</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#059669] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Lacak tugas 3-tahap &amp; Reflection Check-in</li>
                            </ul>
                        </div>

                        <div class="lg:col-span-8 space-y-5">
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
                                <div class="md:col-span-5 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 p-5 flex items-center gap-4">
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
                                <div class="md:col-span-7 rounded-2xl bg-white border border-slate-200/70 p-5 space-y-2.5">
                                    <div class="text-sm font-bold text-slate-900 mb-2">Smart Scheduler</div>
                                    @foreach ([
                                        ['16.00', 'Latihan Tipografi', 'border-l-[#1769AA]', 'rs-badge-success', 'Selesai'],
                                        ['18.30', 'Latihan Aljabar', 'border-l-[#4F46E5]', 'rs-badge-warning', 'Berikutnya'],
                                        ['19.30', 'Review Algoritma', 'border-l-[#0284C7]', 'rs-badge-neutral', 'Terjadwal'],
                                    ] as $bl)
                                        <div class="rounded-2xl bg-[#F7FAFC] border border-slate-200/70 border-l-4 {{ $bl[2] }} px-4 py-2.5 flex items-center justify-between gap-3">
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
                    </div>

                    {{-- Panel: Parent Hub --}}
                    <div data-prev-panel="parent" class="prev-panel hidden transition-opacity duration-300 opacity-0 grid lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-4 space-y-4">
                            <span class="rs-badge rs-badge-warning">Orang Tua · Parent Hub</span>
                            <h3 class="font-display text-2xl font-bold text-slate-900">Pendampingan di rumah yang hangat &amp; terarah</h3>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#D97706] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Pantau nilai &amp; kehadiran anak lintas mapel</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#D97706] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Terima laporan berstatus verifikasi jelas</li>
                                <li class="flex items-start gap-2.5"><svg class="w-4 h-4 text-[#D97706] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Jalankan checklist Parent Nudge di rumah</li>
                            </ul>
                        </div>

                        <div class="lg:col-span-8 grid md:grid-cols-12 gap-5">
                            <div class="md:col-span-5 rounded-2xl bg-[#EAF4FF]/70 border border-blue-200/80 p-5 flex flex-col justify-between gap-4">
                                <div class="space-y-2">
                                    <span class="rs-badge rs-badge-success">Terverifikasi Guru</span>
                                    <div class="font-display text-lg font-bold text-slate-900">Perlu Pendampingan Ringan</div>
                                    <p class="text-xs text-slate-600">Rata-rata nilai lintas 5 mapel <span class="num text-slate-900">80.4</span> (di atas KKM <span class="num">75</span>). Fokuskan latihan pada Matematika.</p>
                                </div>
                                <div class="flex items-end gap-2 h-16 pt-2">
                                    @foreach ([82, 71, 86, 84, 88] as $val)
                                        <div class="flex-1 rounded-t-lg {{ $val >= 75 ? 'bg-[#1769AA]' : 'bg-[#F7C95C]' }}" style="height: {{ $val }}%"></div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="md:col-span-7 rounded-2xl bg-amber-50/80 border border-[#F7C95C] p-5 space-y-3">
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
            </div>
        </section>

        {{-- Section 3: Alur Keterhubungan --}}
        <section id="cara-kerja" class="bg-[#EDF4FB] border-t border-blue-200/60 py-16 sm:py-24 scroll-mt-20">
            <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 grid lg:grid-cols-12 gap-10 lg:gap-16 items-start">
                <div class="lg:col-span-5 space-y-4 rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <span class="text-xs font-bold uppercase tracking-widest text-[#1769AA]">Alur Keterhubungan</span>
                    <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                        Bagaimana semuanya saling terhubung
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Setiap perubahan data di kelas langsung terbaca oleh siswa dan orang tua setelah melewati tinjauan guru.
                    </p>
                </div>

                <div class="lg:col-span-7 divide-y divide-blue-200/70 rs-reveal opacity-0 translate-y-4 transition-all duration-700">
                    <div class="py-6 first:pt-0 flex items-start gap-5">
                        <span class="num text-sm font-bold text-[#1769AA] pt-0.5 shrink-0">01</span>
                        <div>
                            <h3 class="font-display text-lg font-bold text-slate-900">Data kelas &amp; aktivitas harian</h3>
                            <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                                Guru mencatat nilai, tugas, dan kehadiran. Di sisi lain, siswa melakukan check-in harian dan mengisi refleksi belajar lintas 5 mata pelajaran.
                            </p>
                        </div>
                    </div>

                    <div class="py-6 flex items-start gap-5">
                        <span class="num text-sm font-bold text-emerald-700 pt-0.5 shrink-0">02</span>
                        <div>
                            <h3 class="font-display text-lg font-bold text-slate-900">Analisis &amp; verifikasi guru (maks. 48 jam)</h3>
                            <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                                Sistem merangkum sinyal risiko dari pola nilai serta kehadiran. Guru meninjau hasilnya terlebih dahulu untuk disetujui, disesuaikan, atau dibatalkan.
                            </p>
                        </div>
                    </div>

                    <div class="py-6 last:pb-0 flex items-start gap-5">
                        <span class="num text-sm font-bold text-amber-700 pt-0.5 shrink-0">03</span>
                        <div>
                            <h3 class="font-display text-lg font-bold text-slate-900">Pendampingan bersama di rumah</h3>
                            <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                                Orang tua menerima laporan dengan status verifikasi yang jelas beserta panduan <em>Parent Nudge</em>. Balasan dan progres siswa kembali terbaca oleh guru.
                            </p>
                        </div>
                    </div>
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
            document.getElementById('ekosistem')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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