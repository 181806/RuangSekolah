@extends('layouts.app')

@section('title', 'Parent Hub — RuangSekolah ' . ($school['name'] ?? 'SMK 1'))
@section('meta_description', 'Parent Hub RuangSekolah: pantau perkembangan anak lintas 5 mata pelajaran, laporan analisis guru terverifikasi, AI Parent Nudge, kehadiran, dan nilai.')

@php
    $tab = in_array($activeTab ?? 'summary', ['summary', 'reports', 'records'], true) ? $activeTab : 'summary';
    if (!empty($highlightReportId)) {
        $tab = 'reports';
    }
    $schoolName = $school['name'] ?? 'SMK 1';
    $kkm = (int) ($school['kkm_default'] ?? $gradeChart['kkm'] ?? 75);
    $parentName = $parent['name'] ?? 'Orang Tua';
    $parentEmail = $parent['email'] ?? '';
    $child = $selectedChild ?? $activeChild ?? null;
    $childClassName = $selectedChildClassName ?? ($classes[0]['name'] ?? 'Belum ada kelas');

    $nameParts = preg_split('/\s+/', trim($parentName));
    $pInitials = strtoupper(mb_substr($nameParts[0] ?? 'O', 0, 1) . (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : mb_substr($nameParts[0] ?? '', 1, 1)));

    $subjectPalette = [
        'Dasar Desain Grafis' => ['bg' => 'bg-[#EAF4FF]/70', 'border' => 'border-blue-200/80', 'badge' => 'bg-blue-100 text-[#1769AA]', 'hex' => '#1769AA'],
        'Matematika'          => ['bg' => 'bg-indigo-50/70', 'border' => 'border-indigo-200/80', 'badge' => 'bg-indigo-100 text-indigo-700', 'hex' => '#4F46E5'],
        'Bahasa Indonesia'    => ['bg' => 'bg-emerald-50/70', 'border' => 'border-emerald-200/80', 'badge' => 'bg-emerald-100 text-emerald-700', 'hex' => '#059669'],
        'Bahasa Inggris'      => ['bg' => 'bg-amber-50/70', 'border' => 'border-amber-200/80', 'badge' => 'bg-amber-100 text-amber-700', 'hex' => '#D97706'],
        'Informatika'         => ['bg' => 'bg-sky-50/70', 'border' => 'border-sky-200/80', 'badge' => 'bg-sky-100 text-sky-700', 'hex' => '#0284C7'],
    ];
    $defaultPal = ['bg' => 'bg-slate-50', 'border' => 'border-slate-200/80', 'badge' => 'bg-slate-100 text-slate-700', 'hex' => '#64748B'];
    $getPal = fn (?string $subj) => $subjectPalette[$subj ?? ''] ?? $defaultPal;
    $shortSubj = fn (?string $subj) => ($subj === 'Dasar Desain Grafis') ? 'Desain Grafis' : ($subj ?? 'Umum');

    $subjectList = array_values(array_unique(array_filter(
        array_map(fn ($c) => $c['subject'] ?? null, !empty($subjectCards) ? $subjectCards : $classes)
    )));
    if (empty($subjectList)) {
        $subjectList = array_keys($subjectPalette);
    }

    $unreadReportsCount = count(array_filter($reports ?? [], fn ($r) => empty($r['parent_acknowledged'])));
    $featuredReport = $unreadPriorityReport ?? ($reports[0] ?? null);
    $riskLevel = $risk['risk_level'] ?? 'Rendah';
    $avgScore = $risk['avg_score'] ?? 0;
    $avgPass = (float) $avgScore >= $kkm;

    $statusHeadline = match ($riskLevel) {
        'Tinggi' => 'Perlu Pendampingan Prioritas',
        'Sedang' => 'Perlu Pendampingan Ringan',
        default => 'Perkembangan Sangat Baik',
    };

    $attPct = max(0, min(100, (int) ($attendanceSummary['percent'] ?? 0)));
    $attHadir = (int) ($attendanceSummary['hadir'] ?? 0);
    $attTotal = (int) ($attendanceSummary['total'] ?? 0);
    $attLabel = $attendanceSummary['label'] ?? 'Hadir bulan ini';
    $ringCirc = 263.9;
    $ringOffset = round($ringCirc * (1 - $attPct / 100), 2);

    $recentAttendance = array_slice($attendance ?? [], 0, 4);
    $topNudges = array_slice($nudges ?? [], 0, 3);
    $nudgeDoneCount = count(array_filter($nudges ?? [], fn ($n) => !empty($n['done'])));
    $nudgeTotalCount = count($nudges ?? []);

    $attBadge = fn ($s) => match ($s) {
        'Hadir' => 'rs-badge-success',
        'Izin', 'Sakit' => 'rs-badge-warning',
        'Alpha' => 'rs-badge-danger',
        default => 'rs-badge-neutral',
    };
    $statusDotClass = fn (string $st) => match ($st) {
        'aman' => 'bg-emerald-500',
        'pantau' => 'bg-amber-500',
        'risiko' => 'bg-rose-500',
        default => 'bg-slate-400',
    };

    $childQuery = $child ? ['child_id' => $child['id']] : [];
    $topbarDesc = $child
        ? 'Memantau ' . $child['name'] . ' · ' . $childClassName
        : 'Tautkan akun anak Anda untuk mulai memantau perkembangan belajar.';
    $tabTitles = [
        'summary' => 'Halo, ' . $parentName,
        'reports' => 'Laporan Guru',
        'records' => 'Kehadiran & Nilai',
    ];
@endphp

@section('content')
<div class="rs-shell">
    {{-- Mobile Backdrop --}}
    <div id="rs-backdrop" class="rs-backdrop hidden lg:hidden" onclick="rsToggleSidebar(true)"></div>

    {{-- Left Sidebar --}}
    <aside id="rs-sidebar" class="rs-sidebar w-64 shrink-0" aria-label="Navigasi Parent Hub">
        <div class="p-5 border-b border-slate-100">
            <a href="{{ route('landing') }}" class="inline-block">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
            </a>
            <div>
                <span class="inline-block mt-2.5 bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto" role="tablist">
            <a href="{{ route('parent.dashboard', array_merge($childQuery, ['tab' => 'summary'])) }}"
               data-tab-btn="parent" data-tab="summary"
               data-tab-title="{{ $tabTitles['summary'] }}" data-tab-desc="{{ $topbarDesc }}"
               aria-selected="{{ $tab === 'summary' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('parent', 'summary', event)"
               class="rs-nav-item !rounded-full">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h5v-6h4v6h5V9.5"/></svg>
                <span>Ringkasan Anak</span>
            </a>

            <a href="{{ route('parent.dashboard', array_merge($childQuery, ['tab' => 'reports'])) }}"
               data-tab-btn="parent" data-tab="reports"
               data-tab-title="Laporan Guru" data-tab-desc="Analisis terverifikasi dan catatan guru lintas 5 mata pelajaran."
               aria-selected="{{ $tab === 'reports' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('parent', 'reports', event)"
               class="rs-nav-item !rounded-full">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Laporan Guru</span>
                @if ($unreadReportsCount > 0)
                    <span class="rs-nav-count">{{ $unreadReportsCount }}</span>
                @endif
            </a>

            <a href="{{ route('parent.dashboard', array_merge($childQuery, ['tab' => 'records'])) }}"
               data-tab-btn="parent" data-tab="records"
               data-tab-title="Kehadiran & Nilai" data-tab-desc="Riwayat presensi harian dan nilai lintas mata pelajaran."
               aria-selected="{{ $tab === 'records' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('parent', 'records', event)"
               class="rs-nav-item !rounded-full">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
                <span>Kehadiran &amp; Nilai</span>
            </a>
        </nav>

        <div class="p-4 border-t border-slate-100 space-y-3">
            <div class="flex items-center gap-3 px-1">
                <span class="rs-avatar">{{ $pInitials }}</span>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $parentName }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $parentEmail }}</div>
                </div>
            </div>
            <form action="{{ route('auth.logout') }}" method="POST">
                @csrf
                <button type="submit" class="rs-btn rs-btn-outline !rounded-full w-full justify-center text-slate-600 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50/50">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Column --}}
    <div class="rs-main">
        <header class="rs-topbar">
            <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="rsToggleSidebar()" aria-label="Buka menu"
                            class="lg:hidden p-2 rounded-full bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 id="rs-topbar-title" class="rs-page-title truncate">{{ $tabTitles[$tab] }}</h1>
                        <p id="rs-topbar-desc" class="text-xs sm:text-sm text-slate-500 truncate">{{ $topbarDesc }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if (count($children) > 1)
                        <div class="flex items-center gap-1 bg-white border border-slate-200/80 rounded-full p-1">
                            @foreach ($children as $ch)
                                <a href="{{ route('parent.dashboard', ['child_id' => $ch['id'], 'tab' => $tab]) }}"
                                   class="px-3 py-1 rounded-full text-xs font-semibold transition {{ ($child['id'] ?? '') === $ch['id'] ? 'bg-[#1769AA] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                                    {{ $ch['name'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <button type="button" onclick="openModal('linkChildModal')"
                            class="rs-btn rs-btn-outline rs-btn-sm !rounded-full">
                        + Tautkan Anak
                    </button>

                    <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200/80 px-3 py-1.5 text-xs font-medium text-slate-600 num">
                        <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        {{ $todayLabel }}
                    </span>

                    <span class="rs-avatar !bg-[#1769AA] !text-white !border-0 hidden sm:inline-flex">{{ $pInitials }}</span>
                </div>
            </div>
        </header>

        <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-8 py-6 space-y-6">
            @if (!$child)
                <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-10 text-center max-w-lg mx-auto space-y-4">
                    <div class="w-14 h-14 rounded-full bg-[#EAF4FF] text-[#1769AA] mx-auto flex items-center justify-center font-display font-bold text-xl">?</div>
                    <h2 class="rs-card-title text-lg">Belum Ada Akun Anak Tertaut</h2>
                    <p class="text-sm text-slate-500">Masukkan kode tautan wali murid dari akun Student Hub anak Anda untuk mulai memantau perkembangan belajarnya.</p>
                    <button type="button" onclick="openModal('linkChildModal')" class="rs-btn rs-btn-primary !rounded-full px-6">
                        + Tautkan Anak Sekarang
                    </button>
                </div>
            @else
                {{-- ==================== TAB 1: RINGKASAN ANAK ==================== --}}
                <section data-tab-panel="parent" data-tab="summary" class="space-y-6 {{ $tab === 'summary' ? '' : 'hidden' }}">
                    {{-- Row 1: Priority 2 Columns --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        {{-- Status Perkembangan Anak --}}
                        <div class="rounded-3xl bg-[#EAF4FF]/65 border border-blue-200/80 rs-shadow-soft p-5 sm:p-6 flex flex-col justify-between gap-5">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="rs-card-title">Status Perkembangan Anak</h2>
                                    @if ($featuredReport)
                                        @if (in_array($featuredReport['status'] ?? '', ['approved', 'adjusted'], true))
                                            <span class="rs-badge rs-badge-success">
                                                {{ ($featuredReport['status'] ?? '') === 'adjusted' ? 'Terverifikasi Guru (Disesuaikan)' : 'Terverifikasi Guru' }}
                                            </span>
                                        @else
                                            <span class="rs-badge rs-badge-danger">Belum Diverifikasi Guru</span>
                                        @endif
                                    @else
                                        <span class="rs-badge rs-badge-success">Stabil</span>
                                    @endif
                                </div>

                                <div class="font-display text-2xl sm:text-[1.65rem] font-bold text-slate-900 leading-snug">
                                    {{ $statusHeadline }}
                                </div>

                                <p class="text-sm text-slate-600 line-clamp-2" title="{{ $featuredReport['title'] ?? '' }}">
                                    @if ($featuredReport)
                                        Laporan terbaru: <span class="font-semibold text-slate-800">{{ $featuredReport['title'] }}</span> ({{ $featuredReport['time_human'] }}).
                                    @else
                                        Rata-rata nilai {{ $child['name'] }} saat ini <span class="num">{{ $avgScore }}</span> dengan kehadiran <span class="num">{{ $attPct }}%</span>.
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <button type="button" onclick="rsSwitchTab('parent', 'reports')"
                                        class="rs-btn rs-btn-primary !rounded-full px-5">
                                    Lihat Laporan &rarr;
                                </button>
                                <span class="text-xs font-medium text-slate-500">
                                    @if ($unreadReportsCount > 0)
                                        <span class="num text-[#1769AA]">{{ $unreadReportsCount }}</span> laporan menunggu tanggapan
                                    @else
                                        Semua laporan sudah ditanggapi
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- AI Parent Nudge --}}
                        <div class="rounded-3xl bg-amber-50/75 border border-[#F7C95C] rs-shadow-soft p-5 sm:p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h2 class="rs-card-title">AI Parent Nudge</h2>
                                    <p class="text-xs text-amber-900/75">Panduan aksi praktis di rumah</p>
                                </div>
                                <span class="rs-badge rs-badge-warning num">{{ $nudgeDoneCount }}/{{ $nudgeTotalCount }} selesai</span>
                            </div>

                            @if (count($topNudges) > 0)
                                <div class="space-y-2.5">
                                    @foreach ($topNudges as $ndg)
                                        @php $done = !empty($ndg['done']); @endphp
                                        <form action="{{ route('parent.nudges.toggle', $ndg['key']) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $child['id'] }}">
                                            <button type="submit"
                                                    class="w-full text-left rounded-2xl bg-white/90 hover:bg-white border {{ $done ? 'border-[#8DD6B0]' : 'border-amber-200/90' }} px-4 py-3 flex items-start gap-3 transition">
                                                <span class="mt-0.5 w-5 h-5 rounded-md flex items-center justify-center shrink-0 border {{ $done ? 'bg-[#047857] border-[#047857] text-white' : 'border-amber-400 bg-white' }}">
                                                    @if ($done)
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                    @endif
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    @if (!empty($ndg['is_temporary']))
                                                        <span class="inline-flex items-center rounded-full bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-semibold text-rose-700 mb-1">
                                                            Saran Sementara (Belum Diverifikasi Guru)
                                                        </span>
                                                    @endif
                                                    <div class="text-sm font-semibold {{ $done ? 'line-through text-slate-400' : 'text-slate-800' }} line-clamp-1" title="{{ $ndg['title'] }}">
                                                        {{ $ndg['title'] }}
                                                    </div>
                                                    <div class="text-xs {{ $done ? 'text-slate-400' : 'text-slate-500' }} line-clamp-1 mt-0.5" title="{{ $ndg['detail'] ?? '' }}">
                                                        {{ $ndg['detail'] ?? '' }}
                                                    </div>
                                                </div>
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-2xl bg-white/80 border border-amber-200/70 p-4 text-sm text-slate-500">
                                    Belum ada panduan aksi khusus hari ini.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Row 2: Ringkasan 5 Mata Pelajaran Anak --}}
                    @if (!empty($subjectCards))
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="rs-card-title">{{ count($subjectCards) }} Mata Pelajaran Anak</h2>
                                <span class="text-xs text-slate-500">Klik kartu untuk melihat riwayat nilai</span>
                            </div>
                            <div class="flex lg:grid lg:grid-cols-5 gap-3.5 overflow-x-auto rs-no-scrollbar pb-1">
                                @foreach ($subjectCards as $sc)
                                    @php
                                        $scSubj = $sc['subject'] ?? 'Umum';
                                        $pal = $getPal($scSubj);
                                        $scStatus = $sc['status'] ?? 'netral';
                                    @endphp
                                    <button type="button"
                                            onclick="jumpToParentSubject('{{ e($scSubj) }}')"
                                            style="border-top: 3px solid {{ $pal['hex'] }}"
                                            class="group text-left rounded-2xl min-w-[190px] lg:min-w-0 {{ $pal['bg'] }} border {{ $pal['border'] }} rs-shadow-soft p-4 flex flex-col justify-between gap-3 transition hover:-translate-y-0.5 hover:shadow-md cursor-pointer">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-slate-900 line-clamp-1 group-hover:text-[#1769AA] transition" title="{{ $scSubj }}">
                                                    {{ $scSubj }}
                                                </div>
                                                <div class="text-xs text-slate-600 truncate" title="{{ $sc['teacher_name'] ?? '' }}">
                                                    {{ $sc['teacher_short'] ?? 'Guru' }}
                                                </div>
                                            </div>
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0 mt-1 {{ $statusDotClass($scStatus) }}" aria-hidden="true"></span>
                                        </div>
                                        <div class="num text-2xl font-bold text-slate-900 leading-none">
                                            {{ $sc['avg_score'] !== null ? $sc['avg_score'] : '—' }}
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Row 3: Merged Grade & Attendance Cards (8/4) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        {{-- Perkembangan Nilai (KKM 75) --}}
                        <div class="lg:col-span-8 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h2 class="rs-card-title">Perkembangan Nilai (KKM {{ $kkm }})</h2>
                                <div class="flex items-center gap-2.5">
                                    <span class="rs-stat-value text-2xl sm:text-3xl">{{ $avgScore }}</span>
                                    <span class="rs-badge {{ $avgPass ? 'rs-badge-success' : 'rs-badge-warning' }}">
                                        {{ $avgPass ? 'Tuntas KKM' : 'Perlu Ditingkatkan' }}
                                    </span>
                                </div>
                            </div>
                            <div class="h-64 w-full">
                                <canvas id="parentGradeChart"></canvas>
                            </div>
                        </div>

                        {{-- Kehadiran Anak --}}
                        <div class="lg:col-span-4 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-5">
                            <h2 class="rs-card-title">Kehadiran Anak</h2>

                            <div class="flex items-center gap-4">
                                <div class="relative w-24 h-24 shrink-0">
                                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 100 100">
                                        <circle cx="50" cy="50" r="42" fill="none" stroke="#E2E8F0" stroke-width="9"/>
                                        <circle cx="50" cy="50" r="42" fill="none" stroke="#8DD6B0" stroke-width="9" stroke-linecap="round"
                                                stroke-dasharray="{{ $ringCirc }}" stroke-dashoffset="{{ $ringOffset }}"/>
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="num text-xl font-bold text-slate-900">{{ $attPct }}%</span>
                                    </div>
                                </div>
                                <div class="space-y-1">
                                    <div class="text-sm font-semibold text-slate-800">{{ $attLabel }}</div>
                                    <div class="text-xs text-slate-500 num">{{ $attHadir }}/{{ $attTotal }} pertemuan hadir</div>
                                </div>
                            </div>

                            <div class="space-y-2 pt-2 border-t border-slate-100">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Terbaru</div>
                                @if (count($recentAttendance) > 0)
                                    <ul class="divide-y divide-slate-100">
                                        @foreach ($recentAttendance as $att)
                                            @php
                                                $dFmt = \Carbon\Carbon::parse($att['date'] ?? now())->locale('id')->translatedFormat('d M');
                                                $tFmt = !empty($att['time']) ? ' · ' . str_replace(':', '.', substr((string) $att['time'], 0, 5)) : '';
                                            @endphp
                                            <li class="py-2 flex items-center justify-between gap-2 text-sm">
                                                <div class="min-w-0">
                                                    <div class="num text-xs font-semibold text-slate-800">{{ $dFmt }}{{ $tFmt }}</div>
                                                    <div class="text-xs text-slate-500 truncate">{{ $shortSubj($att['subject'] ?? 'Umum') }}</div>
                                                </div>
                                                <span class="rs-badge {{ $attBadge($att['status'] ?? '') }}">{{ $att['status'] ?? '-' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-xs text-slate-400">Belum ada catatan kehadiran.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 2: LAPORAN GURU ==================== --}}
                <section data-tab-panel="parent" data-tab="reports" class="space-y-5 {{ $tab === 'reports' ? '' : 'hidden' }}">
                    {{-- Filters --}}
                    <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-4 sm:p-5 space-y-3">
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter mata pelajaran">
                            <button type="button" data-rep-subj="all" onclick="setRepSubj('all')" aria-selected="true"
                                    class="rep-subj-pill rs-tab !rounded-full !text-xs">Semua Mapel</button>
                            @foreach ($subjectList as $subj)
                                <button type="button" data-rep-subj="{{ $subj }}" onclick="setRepSubj('{{ e($subj) }}')" aria-selected="false"
                                        class="rep-subj-pill rs-tab !rounded-full !text-xs">{{ $shortSubj($subj) }}</button>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100" role="group" aria-label="Filter status verifikasi">
                            @foreach (['all' => 'Semua', 'approved' => 'Terverifikasi Guru', 'escalated' => 'Belum Diverifikasi Guru'] as $stKey => $stLbl)
                                <button type="button" data-rep-status="{{ $stKey }}" onclick="setRepStatus('{{ $stKey }}')"
                                        aria-selected="{{ $stKey === 'all' ? 'true' : 'false' }}"
                                        class="rep-status-pill rs-tab !rounded-full !text-xs">{{ $stLbl }}</button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Report Cards --}}
                    <div id="parent-report-list" class="space-y-4">
                        @forelse ($reports as $rep)
                            @php
                                $rSubj = $rep['subject'] ?? 'Umum';
                                $rPal = $getPal($rSubj);
                                $isApproved = in_array($rep['status'] ?? '', ['approved', 'adjusted'], true);
                                $repFilterStatus = $isApproved ? 'approved' : ($rep['status'] ?? '');
                                $isHighlighted = !empty($highlightReportId) && $highlightReportId === ($rep['id'] ?? '');
                                $rDate = \Carbon\Carbon::parse($rep['effective_at'] ?? $rep['created_at'] ?? now())->locale('id')->translatedFormat('d M Y');
                                $msg = $rep['message'] ?? '';
                            @endphp
                            <article id="report-card-{{ $rep['id'] }}"
                                     data-report-card data-subject="{{ $rSubj }}" data-status="{{ $repFilterStatus }}"
                                     class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4 {{ $isHighlighted ? 'ring-2 ring-[#1769AA]' : '' }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="space-y-1.5 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rPal['badge'] }}">{{ $shortSubj($rSubj) }}</span>
                                            <span class="text-xs font-medium text-slate-600">{{ $rep['teacher_name'] ?? 'Guru' }}</span>
                                            <span class="text-xs text-slate-400 num">· {{ $rDate }}</span>
                                        </div>
                                        <h3 class="rs-card-title text-base sm:text-lg">{{ $rep['title'] ?? 'Laporan Analisis' }}</h3>
                                    </div>
                                    <span class="rs-badge {{ $isApproved ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                        {{ ($rep['status'] ?? '') === 'adjusted' ? 'Terverifikasi Guru (Disesuaikan)' : ($isApproved ? 'Terverifikasi Guru' : 'Belum Diverifikasi Guru') }}
                                    </span>
                                </div>

                                <div class="space-y-1.5">
                                    <p id="rep-msg-{{ $rep['id'] }}" class="text-sm text-slate-600 leading-relaxed line-clamp-3">{{ $msg }}</p>
                                    @if (mb_strlen($msg) > 150)
                                        <button type="button" onclick="toggleClamp('rep-msg-{{ $rep['id'] }}', this)"
                                                class="text-xs font-semibold text-[#1769AA] hover:underline">
                                            Baca Selengkapnya
                                        </button>
                                    @endif
                                </div>

                                @if (!empty($rep['action_steps']) || !empty($rep['teacher_note']))
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        @if (!empty($rep['action_steps']))
                                            <div class="rounded-2xl bg-[#EAF4FF]/55 border border-blue-200/70 p-3.5 text-xs text-slate-700">
                                                <div class="font-semibold text-[#1769AA] mb-1">Langkah Aksi di Rumah</div>
                                                {{ $rep['action_steps'] }}
                                            </div>
                                        @endif
                                        @if (!empty($rep['teacher_note']))
                                            <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5 text-xs text-slate-700">
                                                <div class="font-semibold text-slate-800 mb-1">Catatan Guru</div>
                                                {{ $rep['teacher_note'] }}
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                {{-- Acknowledge / Reply Form --}}
                                <div class="pt-3 border-t border-slate-100">
                                    @if (!empty($rep['parent_acknowledged']))
                                        <div class="rounded-2xl bg-emerald-50/70 border border-emerald-200/80 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#047857]">
                                            <span><strong>Tanggapan terkirim:</strong> {{ $rep['parent_reply'] ?: 'Laporan telah dibaca.' }}</span>
                                            <span class="font-semibold">&#10003; Dikonfirmasi</span>
                                        </div>
                                    @else
                                        <form action="{{ route('parent.reports.acknowledge', $rep['id']) }}" method="POST" class="flex flex-col sm:flex-row gap-2.5">
                                            @csrf
                                            <input type="text" name="parent_reply" maxlength="300"
                                                   placeholder="Tulis konfirmasi atau balasan singkat untuk guru..."
                                                   class="rs-input !rounded-2xl flex-1">
                                            <button type="submit" class="rs-btn rs-btn-primary !rounded-full px-5 shrink-0">
                                                Konfirmasi &amp; Kirim
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-8 text-center text-sm text-slate-500">
                                Belum ada laporan analisis guru yang diteruskan.
                            </div>
                        @endforelse
                        <div id="rep-empty-filter" class="hidden rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-8 text-center text-sm text-slate-500">
                            Tidak ada laporan yang cocok dengan filter ini.
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 3: KEHADIRAN & NILAI ==================== --}}
                <section data-tab-panel="parent" data-tab="records" class="space-y-6 {{ $tab === 'records' ? '' : 'hidden' }}">
                    {{-- Tabel Riwayat Kehadiran Lengkap --}}
                    <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="rs-card-title">Riwayat Kehadiran Lengkap</h2>
                                <p class="text-xs text-slate-500">Diurutkan dari terbaru</p>
                            </div>
                            <span id="att-page-info" class="text-xs text-slate-500 num"></span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" data-att-subj="all" onclick="setAttSubj('all')" aria-selected="true"
                                        class="att-subj-pill rs-tab !rounded-full !text-xs">Semua Mapel</button>
                                @foreach ($subjectList as $subj)
                                    <button type="button" data-att-subj="{{ $subj }}" onclick="setAttSubj('{{ e($subj) }}')" aria-selected="false"
                                            class="att-subj-pill rs-tab !rounded-full !text-xs">{{ $shortSubj($subj) }}</button>
                                @endforeach
                            </div>
                            <select id="att-status-filter" onchange="renderAttPage(1)" class="rs-input !rounded-2xl !w-auto !py-1.5 !text-xs">
                                <option value="all">Semua Status</option>
                                <option value="Hadir">Hadir</option>
                                <option value="Izin">Izin</option>
                                <option value="Alpha">Alpha</option>
                            </select>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="rs-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal &amp; Jam</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Status</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody id="att-table-body">
                                    @forelse ($attendance as $att)
                                        @php
                                            $aSubj = $att['subject'] ?? 'Umum';
                                            $aPal = $getPal($aSubj);
                                            $dFull = \Carbon\Carbon::parse($att['date'] ?? now())->locale('id')->translatedFormat('d M Y');
                                            $tFull = !empty($att['time']) ? ' · ' . str_replace(':', '.', substr((string) $att['time'], 0, 5)) : '';
                                        @endphp
                                        <tr data-att-row data-subject="{{ $aSubj }}" data-status="{{ $att['status'] ?? '' }}">
                                            <td class="num text-slate-800 whitespace-nowrap">{{ $dFull }}{{ $tFull }}</td>
                                            <td><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $aPal['badge'] }}">{{ $shortSubj($aSubj) }}</span></td>
                                            <td><span class="rs-badge {{ $attBadge($att['status'] ?? '') }}">{{ $att['status'] ?? '-' }}</span></td>
                                            <td class="max-w-xs truncate text-slate-600" title="{{ $att['note'] ?? '' }}">{{ $att['note'] ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-slate-400 py-6">Belum ada data kehadiran.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" id="att-prev" onclick="renderAttPage(attPage - 1)" class="rs-btn rs-btn-outline rs-btn-sm !rounded-full">Sebelumnya</button>
                            <button type="button" id="att-next" onclick="renderAttPage(attPage + 1)" class="rs-btn rs-btn-outline rs-btn-sm !rounded-full">Berikutnya</button>
                        </div>
                    </div>

                    {{-- Tabel Riwayat Nilai Lintas 5 Mapel --}}
                    <div id="section-parent-grades" class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="rs-card-title">Riwayat Nilai Lintas {{ count($subjectList) }} Mapel</h2>
                            <select id="grd-subj-filter" onchange="filterParentGrades()" class="rs-input !rounded-2xl !w-auto !py-1.5 !text-xs">
                                <option value="all">Semua Mapel</option>
                                @foreach ($subjectList as $subj)
                                    <option value="{{ $subj }}">{{ $subj }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="rs-table">
                                <thead>
                                    <tr>
                                        <th>Mata Pelajaran</th>
                                        <th>Tugas / Ujian</th>
                                        <th>Nilai</th>
                                        <th>Status KKM</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($grades as $g)
                                        @php
                                            $gSubj = $g['subject'] ?? 'Umum';
                                            $gPal = $getPal($gSubj);
                                            $gPass = (int) ($g['score'] ?? 0) >= (int) ($g['kkm'] ?? $kkm);
                                            $gDate = !empty($g['graded_at']) ? \Carbon\Carbon::parse($g['graded_at'])->locale('id')->translatedFormat('d M Y') : '-';
                                        @endphp
                                        <tr data-grd-row data-subject="{{ $gSubj }}">
                                            <td><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $gPal['badge'] }}">{{ $shortSubj($gSubj) }}</span></td>
                                            <td class="font-medium text-slate-800">{{ $g['assignment_title'] ?? '-' }}</td>
                                            <td class="num text-base text-slate-900">{{ $g['score'] ?? 0 }}</td>
                                            <td><span class="rs-badge {{ $gPass ? 'rs-badge-success' : 'rs-badge-warning' }}">{{ $gPass ? 'Tuntas KKM' : 'Perlu Perbaikan' }}</span></td>
                                            <td class="num text-slate-500 whitespace-nowrap">{{ $gDate }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-slate-400 py-6">Belum ada nilai tercatat.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            @endif
        </main>
    </div>
</div>

{{-- Modal Tautkan Anak --}}
<div id="linkChildModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal('linkChildModal')"></div>
    <div class="relative rounded-3xl bg-white border border-slate-200/70 shadow-xl p-6 w-full max-w-sm space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title text-lg">Tautkan Akun Anak</h3>
            <button type="button" onclick="closeModal('linkChildModal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <p class="text-xs text-slate-500">Salin kode tautan wali murid dari sidebar Student Hub anak Anda (contoh: <span class="num">WALI-DM01</span>).</p>
        <form action="{{ route('parent.link-child') }}" method="POST" class="space-y-4">
            @csrf
            <input type="text" name="parent_code" required maxlength="20" placeholder="Masukkan kode tautan anak"
                   class="rs-input !rounded-2xl uppercase num">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('linkChildModal')" class="rs-btn rs-btn-ghost !rounded-full">Batal</button>
                <button type="submit" class="rs-btn rs-btn-primary !rounded-full px-5">Tautkan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Chart.js Perkembangan Nilai (KKM)
    let parentChartReady = false;
    function ensureParentChart() {
        if (parentChartReady) return;
        const el = document.getElementById('parentGradeChart');
        if (!el || !window.Chart) return;
        parentChartReady = true;
        renderSmoothLineChart(
            'parentGradeChart',
            @json($gradeChart['labels'] ?? []),
            @json($gradeChart['scores'] ?? []),
            { label: 'Nilai', color: '#1769AA', kkm: {{ $kkm }}, max: 100, showPointLabels: true }
        );
    }
    const summaryPanel = document.querySelector('[data-tab-panel="parent"][data-tab="summary"]');
    if (summaryPanel) {
        if (!summaryPanel.classList.contains('hidden')) requestAnimationFrame(ensureParentChart);
        new MutationObserver(() => {
            if (!summaryPanel.classList.contains('hidden')) requestAnimationFrame(ensureParentChart);
        }).observe(summaryPanel, { attributes: true, attributeFilter: ['class'] });
    }

    // Jump from 5-subject card to grades table filtered by subject
    function jumpToParentSubject(subject) {
        rsSwitchTab('parent', 'records');
        const sel = document.getElementById('grd-subj-filter');
        if (sel) {
            sel.value = subject;
            filterParentGrades();
        }
        const sec = document.getElementById('section-parent-grades');
        if (sec) setTimeout(() => sec.scrollIntoView({ behavior: 'smooth', block: 'start' }), 80);
    }

    // Expand/collapse long report message
    function toggleClamp(id, btn) {
        const el = document.getElementById(id);
        if (!el) return;
        const clamped = el.classList.toggle('line-clamp-3');
        btn.textContent = clamped ? 'Baca Selengkapnya' : 'Ringkas';
    }

    // Reports filter
    let repSubj = 'all', repStatus = 'all';
    function setRepSubj(val) {
        repSubj = val;
        document.querySelectorAll('.rep-subj-pill').forEach(b => b.setAttribute('aria-selected', b.dataset.repSubj === val ? 'true' : 'false'));
        filterReports();
    }
    function setRepStatus(val) {
        repStatus = val;
        document.querySelectorAll('.rep-status-pill').forEach(b => b.setAttribute('aria-selected', b.dataset.repStatus === val ? 'true' : 'false'));
        filterReports();
    }
    function filterReports() {
        let shown = 0;
        document.querySelectorAll('[data-report-card]').forEach(card => {
            const ok = (repSubj === 'all' || card.dataset.subject === repSubj) && (repStatus === 'all' || card.dataset.status === repStatus);
            card.classList.toggle('hidden', !ok);
            if (ok) shown++;
        });
        const empty = document.getElementById('rep-empty-filter');
        if (empty) empty.classList.toggle('hidden', shown > 0);
    }

    // Attendance filter + pagination (10 rows/page)
    let attSubj = 'all', attPage = 1;
    const ATT_PER_PAGE = 10;
    function setAttSubj(val) {
        attSubj = val;
        document.querySelectorAll('.att-subj-pill').forEach(b => b.setAttribute('aria-selected', b.dataset.attSubj === val ? 'true' : 'false'));
        renderAttPage(1);
    }
    function renderAttPage(page) {
        const st = document.getElementById('att-status-filter')?.value || 'all';
        const rows = Array.from(document.querySelectorAll('[data-att-row]'));
        const matched = rows.filter(r => (attSubj === 'all' || r.dataset.subject === attSubj) && (st === 'all' || r.dataset.status === st));
        const totalPages = Math.max(1, Math.ceil(matched.length / ATT_PER_PAGE));
        attPage = Math.max(1, Math.min(page, totalPages));
        const start = (attPage - 1) * ATT_PER_PAGE;
        const end = start + ATT_PER_PAGE;
        const matchedSet = new Set(matched.slice(start, end));
        rows.forEach(r => r.classList.toggle('hidden', !matchedSet.has(r)));
        const info = document.getElementById('att-page-info');
        if (info) info.textContent = matched.length ? `Menampilkan ${start + 1}–${Math.min(end, matched.length)} dari ${matched.length}` : '0 data';
        const prev = document.getElementById('att-prev');
        const next = document.getElementById('att-next');
        if (prev) prev.disabled = attPage <= 1;
        if (next) next.disabled = attPage >= totalPages;
    }
    renderAttPage(1);

    // Grades filter
    function filterParentGrades() {
        const subj = document.getElementById('grd-subj-filter')?.value || 'all';
        document.querySelectorAll('[data-grd-row]').forEach(r => {
            r.classList.toggle('hidden', subj !== 'all' && r.dataset.subject !== subj);
        });
    }

    // Highlight report scroll
    @if (!empty($highlightReportId))
        document.getElementById('report-card-{{ e($highlightReportId) }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    @endif

    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal('linkChildModal'); });
</script>
@endpush
@endsection
