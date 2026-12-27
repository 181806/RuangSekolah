@extends('layouts.app')

@section('title', 'Teacher Hub — RuangSekolah ' . ($school['name'] ?? 'SMK 1'))
@section('meta_description', 'Teacher Hub RuangSekolah: verifikasi risiko, kelola kelas, tugas, nilai, dan kehadiran siswa.')

@section('content')
@php
    use Carbon\Carbon;

    $schoolName = $school['name'] ?? 'SMK 1';
    $kkm = (int) ($school['kkm_default'] ?? $semesterChart['kkm'] ?? 75);
    $filterClass = $filterClass ?? 'all';
    $reportCounts = $reportCounts ?? ['pending' => 0, 'approved' => 0, 'cancelled' => 0, 'escalated' => 0];
    $pendingCount = (int) ($reportCounts['pending'] ?? $metrics['pending_reports'] ?? 0);

    $getInitials = function (?string $name): string {
        $parts = array_values(array_filter(preg_split('/\s+/', trim((string) $name)) ?: []));
        if (empty($parts)) return 'RS';
        if (count($parts) === 1) return mb_strtoupper(mb_substr($parts[0], 0, 2));
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
    };

    $fmtDate = function (?string $val, string $format = 'd M Y'): string {
        if (empty($val)) return '-';
        try {
            return Carbon::parse($val)->locale('id')->translatedFormat($format);
        } catch (\Throwable $e) {
            return (string) $val;
        }
    };

    $teacherInitials = $getInitials($teacher['name'] ?? 'Guru');
    $totalClasses = (int) ($metrics['total_classes'] ?? count($classes ?? []));
    $totalStudents = (int) ($metrics['total_students'] ?? count($students ?? []));
    $overviewDesc = "Guru Pengampu · {$totalClasses} Kelas Aktif · {$totalStudents} Siswa";

    $tabs = [
        [
            'id' => 'overview',
            'label' => 'Beranda',
            'title' => 'Beranda Teacher Hub',
            'desc' => $overviewDesc,
            'count' => null,
        ],
        [
            'id' => 'verification',
            'label' => 'Verifikasi Risiko',
            'title' => 'Verifikasi Risiko',
            'desc' => 'Tinjau, sesuaikan, atau setujui laporan risiko siswa sebelum batas 48 jam.',
            'count' => $pendingCount > 0 ? $pendingCount : null,
        ],
        [
            'id' => 'classes',
            'label' => 'Kelas & Tugas',
            'title' => 'Kelas & Tugas',
            'desc' => 'Kelola kelas, kode bergabung, tenggat tugas, pengumpulan, dan buku nilai.',
            'count' => null,
        ],
        [
            'id' => 'attendance',
            'label' => 'Kehadiran & Catatan',
            'title' => 'Kehadiran & Catatan',
            'desc' => 'Pantau Smart Attendance, skor partisipasi, dan Reflection Check-in siswa.',
            'count' => null,
        ],
    ];

    $activeTabMeta = collect($tabs)->firstWhere('id', $activeTab) ?? $tabs[0];

    $riskBadge = fn ($lvl) => match ($lvl) {
        'Tinggi' => 'rs-badge-danger',
        'Sedang' => 'rs-badge-warning',
        default => 'rs-badge-success',
    };

    $heatClass = fn ($lvl) => match ($lvl) {
        'Tinggi' => 'rs-heat-high',
        'Sedang' => 'rs-heat-warn',
        'Rendah' => 'rs-heat-safe',
        default => 'bg-slate-200 text-slate-600',
    };

    $attBadge = fn ($s) => match ($s) {
        'Hadir' => 'rs-badge-success',
        'Izin' => 'rs-badge-warning',
        default => 'rs-badge-danger',
    };

    $moodBadge = fn ($m) => match ($m) {
        'Butuh Bantuan' => 'rs-badge-danger',
        'Lelah' => 'rs-badge-warning',
        'Semangat' => 'rs-badge-success',
        default => 'rs-badge-info',
    };

    $typeBadge = fn ($t) => match ($t) {
        'Ujian' => 'rs-badge-danger',
        'Kuis' => 'rs-badge-warning',
        'Praktikum' => 'rs-badge-info',
        default => 'rs-badge-neutral',
    };

    $classNameById = array_column($classes ?? [], 'name', 'id');
    $summaryById = array_column($classSummaries ?? [], null, 'id');
    $assignmentTitleById = array_column($assignments ?? [], 'title', 'id');

    $attRate = max(0, min(100, (float) ($metrics['attendance_rate'] ?? 0)));
    $attCirc = 125.6;
    $attOffset = round($attCirc * (1 - ($attRate / 100)), 1);

    $subCompleted = (int) ($submissionStats['completed'] ?? 0);
    $subMissing = (int) ($submissionStats['missing'] ?? 0);
    $subTotal = (int) ($submissionStats['total'] ?? 0);
    $subPercent = max(0, min(100, (int) ($submissionStats['percent'] ?? 0)));
    $overallAvg = (float) ($metrics['overall_avg'] ?? 0);
    $topPriority = array_slice($priorityStudents ?? [], 0, 3);
    $firstHeat = !empty($riskHeatmap) ? $riskHeatmap[0] : null;
    $drillOpen = request()->has('student_id') || request()->has('class_id');
@endphp

<div class="rs-shell">
    {{-- Mobile Backdrop --}}
    <div id="rs-backdrop" class="rs-backdrop hidden lg:hidden" onclick="rsToggleSidebar(true)" aria-hidden="true"></div>

    {{-- Left Sidebar --}}
    <aside id="rs-sidebar" class="rs-sidebar w-64 shrink-0" aria-label="Navigasi utama">
        <div class="px-5 pt-6 pb-5 border-b border-slate-100">
            <a href="{{ route('landing') }}" class="inline-block">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
            </a>
            <div>
                <span class="inline-block mt-2 bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" role="tablist" aria-label="Navigasi Teacher Hub">
            @foreach ($tabs as $t)
                <a href="{{ route('teacher.dashboard', ['tab' => $t['id'], 'filter_class' => $filterClass]) }}"
                   id="tab-btn-{{ $t['id'] }}"
                   role="tab"
                   class="rs-nav-item"
                   data-tab-btn="teacher"
                   data-tab="{{ $t['id'] }}"
                   data-tab-title="{{ $t['title'] }}"
                   data-tab-desc="{{ $t['desc'] }}"
                   aria-selected="{{ $activeTab === $t['id'] ? 'true' : 'false' }}"
                   onclick="rsSwitchTab('teacher', '{{ $t['id'] }}', event); syncTeacherTab('{{ $t['id'] }}');">
                    @if ($t['id'] === 'overview')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    @elseif ($t['id'] === 'verification')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    @elseif ($t['id'] === 'classes')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8 7h6"/><path d="M8 11h8"/></svg>
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                    @endif
                    <span class="truncate">{{ $t['label'] }}</span>
                    @if (!empty($t['count']))
                        <span class="rs-nav-count">{{ $t['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="p-4 border-t border-slate-100 space-y-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="rs-avatar">{{ $teacherInitials }}</div>
                <div class="min-w-0 leading-tight">
                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $teacher['name'] ?? 'Guru' }}</div>
                    <div class="text-xs text-slate-500 truncate">Guru · Teacher Hub</div>
                </div>
            </div>
            <form action="{{ route('auth.logout') }}" method="POST">
                @csrf
                <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm w-full">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Column --}}
    <div class="rs-main">
        {{-- Top Bar --}}
        <header class="rs-topbar">
            <div class="w-full max-w-[1400px] mx-auto px-4 sm:px-7 py-3 flex flex-wrap lg:flex-nowrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="rsToggleSidebar()" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shrink-0" aria-label="Buka menu navigasi">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 id="rs-topbar-title" class="rs-page-title truncate">{{ $activeTabMeta['title'] }}</h1>
                        <p id="rs-topbar-desc" class="rs-card-desc truncate">{{ $activeTabMeta['desc'] }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 max-w-full">
                    {{-- Quick Class Filter Pills --}}
                    <div class="flex items-center gap-1 overflow-x-auto max-w-[220px] sm:max-w-[360px] md:max-w-none py-0.5" aria-label="Filter kelas">
                        <a href="{{ route('teacher.dashboard', ['tab' => $activeTab, 'filter_class' => 'all']) }}"
                           data-filter-class="all"
                           class="js-filter-class-link whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold border transition {{ $filterClass === 'all' ? 'bg-[#EAF4FF] text-[#1769AA] border-[#BFDBFE]' : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-50' }}">
                            Semua Kelas
                        </a>
                        @foreach ($classes as $cls)
                            <a href="{{ route('teacher.dashboard', ['tab' => $activeTab, 'filter_class' => $cls['id']]) }}"
                               data-filter-class="{{ $cls['id'] }}"
                               class="js-filter-class-link whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold border transition {{ $filterClass === $cls['id'] ? 'bg-[#EAF4FF] text-[#1769AA] border-[#BFDBFE]' : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-50' }}"
                               title="{{ $cls['name'] }}">
                                {{ $cls['name'] }}
                            </a>
                        @endforeach
                    </div>
                    <span class="hidden xl:inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200/80 px-3 py-1 text-xs font-medium text-slate-600 num shrink-0">
                        <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        {{ $todayLabel }}
                    </span>
                    <div class="rs-avatar shrink-0" title="{{ $teacher['name'] ?? 'Guru' }}">{{ $teacherInitials }}</div>
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="w-full max-w-[1400px] mx-auto px-4 sm:px-7 py-6 space-y-6 flex-1">

            {{-- ============ 1. BERANDA ============ --}}
            <section data-tab-panel="teacher" data-tab="overview" class="space-y-5 {{ $activeTab === 'overview' ? '' : 'hidden' }}">
                @if (!empty($riskModelBadge['badge_text']))
                    <div class="rounded-2xl bg-[#EAF4FF]/70 border border-[#BFDBFE] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-[#1769AA] num">{{ $riskModelBadge['badge_text'] }}</span>
                        <span class="text-slate-500">Versi: <span class="num text-slate-700">{{ $riskModelBadge['model_version'] ?? '' }}</span></span>
                    </div>
                @endif
                @if ($pendingCount > 0)
                    <div class="bg-[#FFFBEB] border border-[#F7C95C] rounded-2xl px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#F7C95C]/35 text-[#92400E] flex items-center justify-center text-sm font-bold num shrink-0">{{ $pendingCount }}</span>
                            <p class="text-sm font-semibold text-[#92400E] truncate" title="{{ $pendingCount }} laporan menunggu verifikasi sebelum batas 48 jam">
                                <span class="num text-slate-900">{{ $pendingCount }}</span> laporan menunggu verifikasi sebelum batas 48 jam
                            </p>
                        </div>
                        <button type="button" id="btn-review-now"
                                onclick="rsSwitchTab('teacher', 'verification'); syncTeacherTab('verification');"
                                class="rs-btn rs-btn-sm shrink-0 bg-[#1769AA] hover:bg-[#13558B] text-white border-0">
                            Tinjau Sekarang &rarr;
                        </button>
                    </div>
                @endif

                {{-- Row 1: 3 Equal KPI Cards --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    {{-- Card 1: Pengumpulan Tugas --}}
                    <div class="rs-card flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="rs-label">Pengumpulan Tugas</div>
                                <div class="rs-stat-value num mt-1">
                                    {{ $subCompleted }}<span class="text-slate-400 text-xl font-semibold">/{{ $subTotal }}</span>
                                </div>
                            </div>
                            <span class="text-sm num text-[#047857] bg-[#ECFDF5] border border-[#8DD6B0] rounded-full px-2.5 py-0.5">{{ $subPercent }}%</span>
                        </div>
                        <div class="space-y-3">
                            <div class="rs-progress" aria-label="Persentase pengumpulan tugas {{ $subPercent }} persen">
                                <div class="rs-progress-bar" style="width: {{ $subPercent }}%; background-color: #8DD6B0;"></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rs-badge rs-badge-success"><span class="num">{{ $subCompleted }}</span> Selesai</span>
                                <button type="button" onclick="openMissingDrawer()"
                                        class="rs-badge rs-badge-neutral hover:bg-slate-200/80 hover:text-slate-800 transition cursor-pointer"
                                        title="Lihat daftar siswa yang belum mengumpulkan">
                                    <span class="num">{{ $subMissing }}</span> Belum
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Card 2: Ringkasan Kelas --}}
                    <div class="rs-card flex flex-col justify-between gap-4">
                        <div>
                            <div class="rs-label">Ringkasan Kelas</div>
                            <div class="rs-stat-value num mt-1">{{ $totalStudents }} <span class="text-lg font-semibold text-slate-500">Siswa</span></div>
                            <div class="text-xs text-slate-500 mt-0.5">Klik kelas untuk memfilter ringkasan</div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($classSummaries as $cs)
                                @php
                                    $isChipActive = $filterClass === $cs['id'];
                                    $toggleTarget = $isChipActive ? 'all' : $cs['id'];
                                @endphp
                                <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'filter_class' => $toggleTarget]) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-medium transition max-w-full {{ $isChipActive ? 'bg-[#EAF4FF] text-[#1769AA] border-[#BFDBFE]' : 'bg-[#F7FAFC] text-slate-700 border-slate-200/80 hover:bg-slate-100' }}"
                                   title="{{ $cs['name'] }} · {{ $cs['subject'] ?? '' }}">
                                    <span class="truncate max-w-[145px]">{{ $cs['name'] }}</span>
                                    <span class="num {{ $isChipActive ? 'text-[#1769AA]' : 'text-slate-500' }}">({{ $cs['student_count'] }})</span>
                                </a>
                            @empty
                                <span class="text-xs text-slate-400">Belum ada kelas terdaftar.</span>
                            @endforelse
                        </div>
                    </div>

                    {{-- Card 3: Performa & Kehadiran --}}
                    <div class="rs-card flex flex-col justify-between gap-4">
                        <div class="rs-label">Performa &amp; Kehadiran</div>
                        <div class="grid grid-cols-2 gap-4 items-center">
                            <div class="space-y-1.5">
                                <div class="text-xs text-slate-500">Rata-rata Nilai</div>
                                <div class="rs-stat-value num">{{ $overallAvg }}</div>
                                <span class="rs-badge {{ $overallAvg >= $kkm ? 'rs-badge-success' : 'rs-badge-warning' }}">
                                    {{ $overallAvg >= $kkm ? 'Tuntas KKM' : 'Di bawah KKM' }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3 border-l border-slate-100 pl-4">
                                <svg class="w-12 h-12 shrink-0 -rotate-90" viewBox="0 0 48 48" aria-hidden="true">
                                    <circle cx="24" cy="24" r="20" fill="none" stroke="#E2E8F0" stroke-width="5" />
                                    <circle cx="24" cy="24" r="20" fill="none" stroke="#8DD6B0" stroke-width="5" stroke-linecap="round"
                                            stroke-dasharray="{{ $attCirc }}" stroke-dashoffset="{{ $attOffset }}" />
                                </svg>
                                <div>
                                    <div class="text-xs text-slate-500">Kehadiran</div>
                                    <div class="text-2xl font-bold num text-slate-900 leading-tight">{{ $metrics['attendance_rate'] ?? 0 }}%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Row 2: Asymmetric 8 / 4 --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    {{-- Left: Perkembangan Nilai Kelas --}}
                    <div class="lg:col-span-8 rs-card flex flex-col gap-3.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h2 class="rs-card-title">Perkembangan Nilai Kelas</h2>
                                <p class="rs-card-desc">Semester Ganjil vs Genap terhadap KKM <span class="num">{{ $semesterChart['kkm'] ?? $kkm }}</span>.</p>
                            </div>
                            <span class="rs-badge rs-badge-info">KKM <span class="num">{{ $semesterChart['kkm'] ?? $kkm }}</span></span>
                        </div>
                        <div class="h-72 w-full">
                            <canvas id="teacherSemesterChart"></canvas>
                        </div>
                        <p class="text-xs text-slate-600 bg-[#F7FAFC] border border-slate-200/70 rounded-xl px-3.5 py-2 truncate" title="{{ $semesterChart['trend_text'] ?? '' }}">
                            {{ $semesterChart['trend_text'] ?? 'Belum ada data nilai untuk dibandingkan.' }}
                        </p>
                    </div>

                    {{-- Right: Heatmap Risiko Kelas --}}
                    <div class="lg:col-span-4 rs-card flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="rs-card-title">Heatmap Risiko Kelas</h2>
                            <span class="text-[11px] num text-slate-400">{{ count($riskHeatmap ?? []) }} siswa</span>
                        </div>

                        @if (!empty($riskHeatmap))
                            <div class="grid grid-cols-7 sm:grid-cols-8 gap-1.5">
                                @foreach ($riskHeatmap as $h)
                                    <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'filter_class' => $filterClass, 'class_id' => $h['class_id'], 'student_id' => $h['student_id']]) }}#analitik-siswa"
                                       class="rs-heat-cell {{ $heatClass($h['risk_level']) }} !text-[10px] !h-7 sm:!h-8 !rounded-md font-bold !p-0 flex items-center justify-center leading-none"
                                       title="{{ $h['student_name'] }} · {{ $h['class_name'] }} · Rata-rata {{ $h['avg_score'] }} · Risiko {{ $h['risk_level'] }}"
                                       data-h-name="{{ $h['student_name'] }}"
                                       data-h-class="{{ $h['class_name'] }}"
                                       data-h-score="{{ $h['avg_score'] }}"
                                       data-h-att="{{ $h['attendance_rate'] }}"
                                       data-h-risk="{{ $h['risk_level'] }}"
                                       onmouseenter="updateHeatmapPreview(this)"
                                       onfocus="updateHeatmapPreview(this)"
                                       onclick="updateHeatmapPreview(this)">
                                        {{ $getInitials($h['student_name']) }}
                                    </a>
                                @endforeach
                            </div>
                            <div id="heatmap-preview" class="text-[11px] text-slate-600 bg-[#F7FAFC] border border-slate-200/70 rounded-lg px-2.5 py-1.5 truncate num"
                                 title="{{ $firstHeat ? ($firstHeat['student_name'] . ' · ' . $firstHeat['class_name'] . ' · Nilai ' . $firstHeat['avg_score'] . ' · ' . $firstHeat['attendance_rate'] . '% · Risiko ' . $firstHeat['risk_level']) : '' }}">
                                @if ($firstHeat)
                                    <span class="font-semibold text-slate-800">{{ $firstHeat['student_name'] }}</span> · {{ $firstHeat['class_name'] }} · Nilai {{ $firstHeat['avg_score'] }} · {{ $firstHeat['attendance_rate'] }}% · {{ $firstHeat['risk_level'] }}
                                @endif
                            </div>
                        @else
                            <div class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs text-slate-400">
                                Belum ada data siswa untuk dipetakan.
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#8DD6B0]"></span>Aman</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#F7C95C]"></span>Perlu Pantau</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#FDA4AF]"></span>Risiko Tinggi</span>
                        </div>

                        <div class="border-t border-slate-100 pt-2.5 mt-auto">
                            <div class="flex items-center justify-between mb-1">
                                <span class="rs-label">Siswa Prioritas</span>
                                <span class="text-[11px] text-slate-400">Teratas</span>
                            </div>
                            <ul class="divide-y divide-slate-100">
                                @forelse ($topPriority as $ps)
                                    @php
                                        $timeHint = null;
                                        $timeColor = 'text-slate-500';
                                        $hRem = $ps['hours_remaining'] ?? null;
                                        if (($ps['report_status'] ?? null) === 'escalated' || ($hRem !== null && $hRem <= 0)) {
                                            $timeHint = '> 48 jam';
                                            $timeColor = 'text-[#E11D48]';
                                        } elseif ($hRem !== null && $hRem < 24) {
                                            $timeHint = '< 24 jam';
                                            $timeColor = 'text-[#E11D48]';
                                        } elseif ($hRem !== null) {
                                            $timeHint = '< 48 jam';
                                            $timeColor = 'text-[#92400E]';
                                        }
                                    @endphp
                                    <li class="py-2 flex items-center justify-between gap-2">
                                        <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'filter_class' => $filterClass, 'class_id' => $ps['class_id'], 'student_id' => $ps['student_id']]) }}#analitik-siswa" class="min-w-0 group">
                                            <div class="text-xs font-semibold text-slate-900 group-hover:text-[#1769AA] truncate">{{ $ps['student_name'] }}</div>
                                            <div class="text-[11px] text-slate-500 truncate">{{ $ps['class_name'] }}</div>
                                        </a>
                                        <div class="text-right shrink-0 space-y-0.5">
                                            <span class="rs-badge {{ $ps['risk_level'] === 'Tinggi' ? 'rs-badge-danger' : 'rs-badge-warning' }}">
                                                {{ $ps['risk_level'] === 'Tinggi' ? 'Risiko Tinggi' : 'Perlu Tinjau' }}
                                            </span>
                                            @if ($timeHint)
                                                <div class="text-[10px] num {{ $timeColor }}">{{ $timeHint }}</div>
                                            @endif
                                        </div>
                                    </li>
                                @empty
                                    <li class="py-2.5 text-xs text-slate-400">Semua siswa berada di zona aman.</li>
                                @endforelse
                            </ul>
                            <button type="button"
                                    onclick="rsSwitchTab('teacher', 'verification'); syncTeacherTab('verification');"
                                    class="mt-2 inline-block text-xs font-semibold text-[#1769AA] hover:underline">
                                Lihat semua di Verifikasi Risiko &rarr;
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Compact Collapsible Analitik Detail Siswa --}}
                <details id="analitik-siswa" class="rs-card group" {{ $drillOpen ? 'open' : '' }}>
                    <summary class="flex items-center justify-between gap-3 cursor-pointer list-none select-none">
                        <div class="min-w-0">
                            <h2 class="rs-card-title">Analitik Detail Siswa</h2>
                            <p class="rs-card-desc truncate">
                                @if ($selectedStudent)
                                    {{ $selectedStudent['name'] }} · {{ $selectedClass['name'] ?? '-' }} — klik untuk buka/tutup grafik individu.
                                @else
                                    Pilih kelas dan siswa untuk melihat tren nilai serta kehadiran individu.
                                @endif
                            </p>
                        </div>
                        <span class="rs-btn rs-btn-ghost rs-btn-sm shrink-0">
                            <span class="group-open:hidden">Buka</span>
                            <span class="hidden group-open:inline">Tutup</span>
                        </span>
                    </summary>

                    <div class="mt-4 pt-4 border-t border-slate-100 space-y-4">
                        <form id="drill-filter-form" action="{{ route('teacher.dashboard') }}#analitik-siswa" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
                            <input type="hidden" name="tab" value="overview">
                            <input type="hidden" name="filter_class" value="{{ $filterClass }}">
                            <div>
                                <label for="drill-class-select" class="rs-label block mb-1">Kelas</label>
                                <select id="drill-class-select" name="class_id" class="rs-input"
                                        onchange="document.getElementById('drill-student-select').disabled = true; this.form.submit();">
                                    @foreach ($classes as $cls)
                                        <option value="{{ $cls['id'] }}" {{ ($selectedClass && $selectedClass['id'] === $cls['id']) ? 'selected' : '' }}>
                                            {{ $cls['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="drill-student-select" class="rs-label block mb-1">Siswa ({{ count($classStudents ?? []) }})</label>
                                <select id="drill-student-select" name="student_id" class="rs-input" onchange="this.form.submit()">
                                    @forelse ($classStudents as $cs)
                                        <option value="{{ $cs['id'] }}" {{ ($selectedStudent && $selectedStudent['id'] === $cs['id']) ? 'selected' : '' }}>
                                            {{ $cs['name'] }} — {{ $cs['risk']['risk_level'] ?? 'Rendah' }} ({{ $cs['risk']['avg_score'] ?? 0 }})
                                        </option>
                                    @empty
                                        <option value="">Belum ada siswa</option>
                                    @endforelse
                                </select>
                            </div>
                            @if ($selectedStudent && $selectedStudentRisk)
                                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-1 lg:justify-end">
                                    <span class="rs-badge rs-badge-neutral num">Indeks {{ $selectedStudentRisk['composite_index'] ?? 0 }}/100</span>
                                    <span class="rs-badge {{ $riskBadge($selectedStudentRisk['risk_level'] ?? 'Rendah') }}">
                                        Risiko {{ $selectedStudentRisk['risk_level'] ?? 'Rendah' }}
                                    </span>
                                </div>
                            @endif
                        </form>

                        @if ($selectedStudent && $selectedStudentRisk)
                            <div class="grid md:grid-cols-2 gap-4">
                                <div class="rounded-xl border border-slate-200/70 bg-[#F7FAFC] p-3.5 space-y-2">
                                    <div class="flex items-baseline justify-between">
                                        <span class="rs-label">Nilai (KKM <span class="num">{{ $kkm }}</span>)</span>
                                        <span class="num text-sm text-[#1769AA]">{{ $selectedStudentRisk['avg_score'] ?? 0 }}</span>
                                    </div>
                                    <div class="h-44"><canvas id="drillGradeChart"></canvas></div>
                                </div>
                                <div class="rounded-xl border border-slate-200/70 bg-[#F7FAFC] p-3.5 space-y-2">
                                    <div class="flex items-baseline justify-between">
                                        <span class="rs-label">Kehadiran</span>
                                        <span class="num text-sm text-[#0EA5E9]">{{ $selectedStudentRisk['attendance_rate'] ?? 0 }}%</span>
                                    </div>
                                    <div class="h-44"><canvas id="drillAttChart"></canvas></div>
                                </div>
                            </div>
                        @else
                            <div class="py-8 text-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">
                                Pilih siswa untuk melihat analitik detail.
                            </div>
                        @endif
                    </div>
                </details>
            </section>

            {{-- ============ 2. VERIFIKASI RISIKO ============ --}}
            <section data-tab-panel="teacher" data-tab="verification" class="space-y-5 {{ $activeTab === 'verification' ? '' : 'hidden' }}">
                @if (!empty($riskModelBadge['badge_text']))
                    <div class="rounded-2xl bg-[#EAF4FF]/70 border border-[#BFDBFE] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-[#1769AA] num">{{ $riskModelBadge['badge_text'] }}</span>
                        <span class="text-slate-500">Versi: <span class="num text-slate-700">{{ $riskModelBadge['model_version'] ?? '' }}</span></span>
                    </div>
                @endif
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="rs-card-title">Antrean Verifikasi</h2>
                        <span class="rs-badge rs-badge-warning"><span class="num">{{ $pendingCount }}</span> Menunggu</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form action="{{ route('teacher.reports.check-escalation') }}" method="POST">
                            @csrf
                            <button type="submit" id="btn-check-escalation" class="rs-btn rs-btn-outline rs-btn-sm">Cek Eskalasi <span class="num">48</span> Jam</button>
                        </form>
                        <button type="button" id="btn-open-report" onclick="openModal('modal-create-report')" class="rs-btn rs-btn-primary rs-btn-sm">+ Tulis Laporan</button>
                    </div>
                </div>

                {{-- Filter Bar: 4 Status Tabs + Search --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter status laporan">
                        <button type="button" class="rs-tab" data-rep-tab="pending" aria-selected="true" onclick="filterReports('pending')">
                            Menunggu <span class="ml-1 num text-[11px] opacity-80">({{ $reportCounts['pending'] ?? 0 }})</span>
                        </button>
                        <button type="button" class="rs-tab" data-rep-tab="approved" aria-selected="false" onclick="filterReports('approved')">
                            Terverifikasi <span class="ml-1 num text-[11px] opacity-80">({{ $reportCounts['approved'] ?? 0 }})</span>
                        </button>
                        <button type="button" class="rs-tab" data-rep-tab="cancelled" aria-selected="false" onclick="filterReports('cancelled')">
                            Dibatalkan <span class="ml-1 num text-[11px] opacity-80">({{ $reportCounts['cancelled'] ?? 0 }})</span>
                        </button>
                        <button type="button" class="rs-tab" data-rep-tab="escalated" aria-selected="false" onclick="filterReports('escalated')">
                            Eskalasi &gt; 48 Jam <span class="ml-1 num text-[11px] opacity-80">({{ $reportCounts['escalated'] ?? 0 }})</span>
                        </button>
                    </div>
                    <div class="w-full lg:w-64 shrink-0">
                        <input type="search" id="rep-search" class="rs-input !py-2 !text-sm" placeholder="Cari nama siswa..." oninput="filterReports()">
                    </div>
                </div>

                <div class="rs-card overflow-hidden" style="padding: 0;">
                    <ul class="divide-y divide-slate-100" id="rep-list">
                        @foreach ($allReports as $rep)
                            @php
                                $status = $rep['status'] ?? 'pending';
                                $isOpen = in_array($status, ['pending', 'escalated'], true);
                                $hoursRem = (int) ($rep['hours_remaining'] ?? 0);
                                [$stClass, $stLabel] = match ($status) {
                                    'pending' => [
                                        $hoursRem <= 24 ? 'rs-badge-danger' : 'rs-badge-warning',
                                        $hoursRem > 0 ? ('Sisa ' . $hoursRem . ' jam') : 'Batas 48 jam habis',
                                    ],
                                    'escalated' => ['rs-badge-danger', 'Belum Diverifikasi Guru'],
                                    'adjusted' => ['rs-badge-success', 'Terverifikasi Guru (Disesuaikan)'],
                                    'approved' => ['rs-badge-success', 'Terverifikasi Guru'],
                                    default => ['rs-badge-neutral', 'Dibatalkan'],
                                };
                                $filterGroup = $status === 'adjusted' ? 'approved' : $status;
                            @endphp
                            <li class="p-4 sm:p-5 space-y-2.5 {{ $status === 'escalated' ? 'bg-[#FFF1F2]/40' : '' }}"
                                data-report-item
                                data-status="{{ $filterGroup }}"
                                data-name="{{ mb_strtolower(($rep['student_name'] ?? '') . ' ' . ($rep['title'] ?? '')) }}">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-slate-900">{{ $rep['student_name'] ?? '-' }}</span>
                                            <span class="text-xs text-slate-500">{{ $rep['class_name'] ?? '-' }}{{ !empty($rep['created_human']) ? ' · ' . $rep['created_human'] : '' }}</span>
                                        </div>
                                        @if (!empty($rep['title']))
                                            <h3 class="text-sm font-semibold text-slate-800 mt-0.5 truncate" title="{{ $rep['title'] }}">{{ $rep['title'] }}</h3>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        @if (!empty($rep['risk_level']))
                                            <span class="rs-badge {{ $riskBadge($rep['risk_level']) }}">Risiko {{ $rep['risk_level'] }}</span>
                                        @endif
                                        <span class="rs-badge {{ $stClass }} {{ $status === 'pending' ? 'tabular-nums num' : '' }}">{{ $stLabel }}</span>
                                    </div>
                                </div>

                                <p class="text-sm text-slate-600 line-clamp-2" title="{{ $rep['message'] ?? '' }}">
                                    {{ $rep['message'] ?? '-' }}
                                </p>

                                @if (!empty($rep['teacher_note']) || !empty($rep['parent_reply']))
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-x-5 gap-y-1 text-xs">
                                        @if (!empty($rep['teacher_note']))
                                            <p class="text-slate-600 truncate" title="{{ $rep['teacher_note'] }}">
                                                <span class="font-semibold text-slate-800">Catatan Guru:</span> {{ $rep['teacher_note'] }}
                                            </p>
                                        @endif
                                        @if (!empty($rep['parent_reply']))
                                            <p class="text-[#047857] truncate" title="{{ $rep['parent_reply'] }}">
                                                <span class="font-semibold">Tanggapan Orang Tua:</span> {{ $rep['parent_reply'] }}
                                            </p>
                                        @endif
                                    </div>
                                @endif

                                @if ($isOpen)
                                    <div class="pt-1 flex flex-wrap items-center gap-2">
                                        <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="rs-btn rs-btn-success rs-btn-sm">Setujui</button>
                                        </form>
                                        <button type="button" onclick="document.getElementById('adj-{{ $rep['id'] }}').classList.toggle('hidden'); document.getElementById('cnl-{{ $rep['id'] }}').classList.add('hidden')" class="rs-btn rs-btn-warning rs-btn-sm">Sesuaikan</button>
                                        <button type="button" onclick="document.getElementById('cnl-{{ $rep['id'] }}').classList.toggle('hidden'); document.getElementById('adj-{{ $rep['id'] }}').classList.add('hidden')" class="rs-btn rs-btn-danger rs-btn-sm">Batalkan</button>
                                    </div>

                                    <form id="adj-{{ $rep['id'] }}" action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST" class="hidden p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                                        @csrf
                                        <input type="hidden" name="action" value="adjust">
                                        <div>
                                            <label class="rs-label block mb-1">Tingkat Risiko Akhir (Wajib)</label>
                                            <select name="final_risk_level" required class="rs-input">
                                                @foreach (['Rendah', 'Sedang', 'Tinggi'] as $rl)
                                                    <option value="{{ $rl }}" {{ ($rep['risk_level'] ?? '') === $rl ? 'selected' : '' }}>Risiko {{ $rl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="rs-label block mb-1">Langkah Tindak Lanjut</label>
                                            <textarea name="action_steps" rows="2" class="rs-input">{{ $rep['action_steps'] ?? '' }}</textarea>
                                        </div>
                                        <div>
                                            <label class="rs-label block mb-1">Catatan Guru (Wajib)</label>
                                            <textarea name="teacher_note" rows="2" required placeholder="Tuliskan alasan penyesuaian tingkat risiko dan catatan guru..." class="rs-input">{{ $rep['teacher_note'] ?? '' }}</textarea>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm">Simpan &amp; Teruskan</button>
                                            <button type="button" onclick="document.getElementById('adj-{{ $rep['id'] }}').classList.add('hidden')" class="rs-btn rs-btn-ghost rs-btn-sm">Tutup</button>
                                        </div>
                                    </form>

                                    <form id="cnl-{{ $rep['id'] }}" action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST" class="hidden p-3.5 rounded-xl bg-rose-50/60 border border-rose-200/80 space-y-2.5">
                                        @csrf
                                        <input type="hidden" name="action" value="cancel">
                                        <div>
                                            <label class="rs-label block mb-1">Tingkat Risiko Pengganti (Opsional — hanya jika ingin masuk data latih)</label>
                                            <select name="override_risk_level" class="rs-input">
                                                <option value="">Jangan simpan ke data latih</option>
                                                <option value="Rendah">Risiko Rendah</option>
                                                <option value="Sedang">Risiko Sedang</option>
                                                <option value="Tinggi">Risiko Tinggi</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="rs-label block mb-1">Alasan Pembatalan (Opsional)</label>
                                            <input type="text" name="teacher_note" placeholder="Contoh: Siswa sudah menyelesaikan remedial..." class="rs-input">
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="submit" class="rs-btn rs-btn-danger rs-btn-sm">Konfirmasi Batalkan</button>
                                            <button type="button" onclick="document.getElementById('cnl-{{ $rep['id'] }}').classList.add('hidden')" class="rs-btn rs-btn-ghost rs-btn-sm">Tutup</button>
                                        </div>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                        <li id="rep-empty" class="hidden py-12 px-6 text-center text-sm text-slate-400">
                            Tidak ada laporan yang cocok dengan filter ini.
                        </li>
                    </ul>
                </div>
            </section>

            {{-- ============ 3. KELAS & TUGAS ============ --}}
            <section data-tab-panel="teacher" data-tab="classes" class="space-y-5 {{ $activeTab === 'classes' ? '' : 'hidden' }}">
                {{-- Single Action Bar --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <h2 class="rs-card-title">Daftar Kelas <span class="num text-slate-400 font-semibold">({{ count($classes) }})</span></h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btn-new-class" onclick="openModal('modal-create-class')" class="rs-btn rs-btn-primary rs-btn-sm">+ Buat Kelas</button>
                        <button type="button" id="btn-new-task" onclick="openModal('modal-create-assignment')" class="rs-btn rs-btn-outline rs-btn-sm">+ Buat Tugas</button>
                        <button type="button" id="btn-input-grade" onclick="openModal('modal-save-grade')" class="rs-btn rs-btn-outline rs-btn-sm">+ Input Nilai</button>
                        <button type="button" id="btn-import-csv" onclick="openModal('modal-import-csv')" class="rs-btn rs-btn-ghost rs-btn-sm">Impor CSV</button>
                        <a href="{{ route('teacher.import.template') }}" class="text-xs font-semibold text-[#1769AA] hover:underline px-1.5">Template CSV &darr;</a>
                    </div>
                </div>

                {{-- Compact Classes Row --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse ($classes as $cls)
                        @php
                            $sum = $summaryById[$cls['id']] ?? null;
                            $clsCount = $sum['student_count'] ?? count($cls['student_ids'] ?? []);
                            $clsAvg = $sum['avg_score'] ?? null;
                            $clsHigh = (int) ($sum['high_risk_count'] ?? 0);
                            $isLocked = !empty($cls['is_locked']);
                        @endphp
                        <div class="rs-card flex flex-col gap-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[#1769AA] truncate">
                                        {{ $cls['subject'] ?? '-' }}{{ !empty($cls['grade_level']) ? ' · ' . $cls['grade_level'] : '' }}
                                    </div>
                                    <h3 class="rs-card-title truncate">{{ $cls['name'] }}</h3>
                                    <div class="text-xs text-slate-500 truncate">
                                        {{ $cls['schedule'] ?? '-' }}{{ !empty($cls['room']) ? ' · ' . $cls['room'] : '' }}
                                    </div>
                                </div>
                                <span class="rs-badge {{ $isLocked ? 'rs-badge-danger' : 'rs-badge-success' }} shrink-0">
                                    {{ $isLocked ? 'Terkunci' : 'Terbuka' }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                <span class="rs-badge rs-badge-neutral num">{{ $clsCount }} Siswa</span>
                                @if ($clsAvg !== null)
                                    <span class="rs-badge rs-badge-info num">Rata-rata {{ $clsAvg }}</span>
                                @endif
                                @if ($clsHigh > 0)
                                    <span class="rs-badge rs-badge-danger num">{{ $clsHigh }} Risiko Tinggi</span>
                                @endif
                            </div>

                            <div class="rounded-xl bg-[#F7FAFC] border border-slate-200/80 px-3.5 py-2 flex items-center justify-between gap-2">
                                <div>
                                    <div class="rs-label">Kode Bergabung</div>
                                    <div class="text-sm num tracking-wider text-slate-900">{{ $cls['code'] ?? '-' }}</div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="copyText('{{ $cls['code'] ?? '' }}', this)" class="rs-btn rs-btn-ghost rs-btn-sm">Salin</button>
                                    <form action="{{ route('teacher.classes.toggle-lock', $cls['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm">{{ $isLocked ? 'Buka' : 'Kunci' }}</button>
                                    </form>
                                    <form action="{{ route('teacher.classes.reset-code', $cls['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rs-btn rs-btn-warning rs-btn-sm">Reset</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="md:col-span-2 rs-card text-center text-sm text-slate-400 py-10">Belum ada kelas. Klik Buat Kelas untuk memulai.</div>
                    @endforelse
                </div>

                {{-- Tugas & Progres Pengumpulan --}}
                <div class="rs-card space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="rs-card-title">Tugas &amp; Progres Pengumpulan</h2>
                            <p class="rs-card-desc">Diurutkan dari tenggat terdekat.</p>
                        </div>
                        <span class="rs-badge rs-badge-neutral num">{{ count($assignments) }} tugas</span>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($assignments as $a)
                            @php
                                $due = Carbon::parse($a['due_date']);
                                $daysLeft = (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
                                $pct = max(0, min(100, (int) ($a['submit_percent'] ?? 0)));
                                if ($daysLeft < 0) {
                                    $dueBadge = 'rs-badge-danger';
                                    $dueText = 'Terlewat';
                                } elseif ($daysLeft <= 3) {
                                    $dueBadge = 'rs-badge-warning';
                                    $dueText = $daysLeft === 0 ? 'Hari ini' : $daysLeft . ' hari lagi';
                                } else {
                                    $dueBadge = 'rs-badge-neutral';
                                    $dueText = $daysLeft . ' hari lagi';
                                }
                            @endphp
                            <li class="py-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rs-badge {{ $typeBadge($a['type'] ?? 'Tugas') }}">{{ $a['type'] ?? 'Tugas' }}</span>
                                        <span class="text-sm font-semibold text-slate-900 truncate" title="{{ $a['title'] }}">{{ $a['title'] }}</span>
                                    </div>
                                    <div class="text-xs text-slate-500 truncate">
                                        {{ $a['class_name'] ?? ($classNameById[$a['class_id']] ?? '-') }} · KKM <span class="num">{{ $a['kkm'] }}</span> · Tenggat <span class="num">{{ $due->locale('id')->translatedFormat('d M Y') }}</span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 md:w-[420px] shrink-0 justify-between md:justify-end">
                                    <span class="rs-badge {{ $dueBadge }} {{ $daysLeft >= 0 ? 'num' : '' }} shrink-0">{{ $dueText }}</span>
                                    <div class="flex items-center gap-2 w-36 shrink-0">
                                        <div class="rs-progress flex-1">
                                            <div class="rs-progress-bar" style="width: {{ $pct }}%; background-color: {{ $pct >= 80 ? '#8DD6B0' : '#1769AA' }};"></div>
                                        </div>
                                        <span class="text-xs num text-slate-700 w-16 text-right">{{ $a['submitted_count'] ?? 0 }}/{{ $a['total_students'] ?? 0 }} <span class="text-slate-400">{{ $pct }}%</span></span>
                                    </div>
                                    <button type="button"
                                            onclick="openMissingDrawer('{{ $a['class_id'] }}', '{{ $a['id'] }}')"
                                            class="rs-btn rs-btn-ghost rs-btn-sm shrink-0">
                                        Lihat Detail
                                    </button>
                                </div>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-slate-400">Belum ada tugas.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Buku Nilai Ringkas (Paginated 10/page) --}}
                <div class="rs-card space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div>
                            <h2 class="rs-card-title">Buku Nilai Ringkas</h2>
                            <p class="rs-card-desc">Nilai terbaru beserta status ketuntasan KKM.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" id="grd-search" class="rs-input !py-1.5 !text-sm w-48 sm:w-56" placeholder="Cari siswa / tugas...">
                            <select id="grd-class" class="rs-input !py-1.5 !text-sm w-40">
                                <option value="">Semua Kelas</option>
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto -mx-5 sm:-mx-6">
                        <table class="rs-table w-full">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th>Kelas</th>
                                    <th>Tugas</th>
                                    <th>Nilai</th>
                                    <th>Status KKM</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody id="grd-tbody">
                                @foreach ($grades as $g)
                                    @php
                                        $passed = ((float) ($g['score'] ?? 0)) >= ((float) ($g['kkm'] ?? $kkm));
                                    @endphp
                                    <tr data-search="{{ mb_strtolower(($g['student_name'] ?? '') . ' ' . ($g['assignment_title'] ?? '')) }}"
                                        data-class="{{ $g['class_id'] ?? '' }}">
                                        <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $g['student_name'] ?? '-' }}</td>
                                        <td class="whitespace-nowrap text-slate-600">{{ $g['class_name'] ?? '-' }}</td>
                                        <td class="max-w-[220px] truncate text-slate-800" title="{{ $g['assignment_title'] ?? '' }}">{{ $g['assignment_title'] ?? '-' }}</td>
                                        <td class="num {{ $passed ? 'text-[#047857]' : 'text-[#E11D48]' }}">{{ $g['score'] ?? 0 }}</td>
                                        <td>
                                            <span class="rs-badge {{ $passed ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                                {{ $passed ? 'Tuntas KKM' : 'Di Bawah KKM' }}
                                            </span>
                                        </td>
                                        <td class="num whitespace-nowrap text-slate-500">{{ $fmtDate($g['graded_at'] ?? null) }}</td>
                                    </tr>
                                @endforeach
                                <tr id="grd-empty" class="hidden">
                                    <td colspan="6" class="text-center text-slate-400 py-8">Tidak ada data nilai yang cocok.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs text-slate-500">
                        <span id="grd-info" class="num">Menampilkan 0 dari 0</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="grd-prev" class="rs-btn rs-btn-outline rs-btn-sm">Sebelumnya</button>
                            <button type="button" id="grd-next" class="rs-btn rs-btn-outline rs-btn-sm">Berikutnya</button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ 4. KEHADIRAN & CATATAN ============ --}}
            <section data-tab-panel="teacher" data-tab="attendance" class="space-y-5 {{ $activeTab === 'attendance' ? '' : 'hidden' }}">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Sub-tab kehadiran dan catatan">
                        <button type="button" class="rs-tab" data-sub-tab="att-smart" aria-selected="true" onclick="switchAttSubTab('att-smart')">
                            Kehadiran (Smart Attendance)
                        </button>
                        <button type="button" class="rs-tab" data-sub-tab="att-participation" aria-selected="false" onclick="switchAttSubTab('att-participation')">
                            Partisipasi
                        </button>
                        <button type="button" class="rs-tab" data-sub-tab="att-reflections" aria-selected="false" onclick="switchAttSubTab('att-reflections')">
                            Reflection Check-in
                        </button>
                    </div>
                    <button type="button" id="btn-input-nonacademic" onclick="openModal('modal-non-academic')" class="rs-btn rs-btn-primary rs-btn-sm shrink-0">
                        + Input Kehadiran &amp; Partisipasi
                    </button>
                </div>

                {{-- Sub-tab 1: Smart Attendance (12/page) --}}
                <div data-sub-panel="att-smart" class="rs-card space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <h2 class="rs-card-title">Smart Attendance</h2>
                            <span class="text-xs text-slate-400 italic">Diurutkan dari terbaru</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" id="att-search" class="rs-input !py-1.5 !text-sm w-44 sm:w-52" placeholder="Cari nama siswa...">
                            <select id="att-class" class="rs-input !py-1.5 !text-sm w-36">
                                <option value="">Semua Kelas</option>
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>
                                @endforeach
                            </select>
                            <select id="att-status" class="rs-input !py-1.5 !text-sm w-32">
                                <option value="">Semua Status</option>
                                <option value="Hadir">Hadir</option>
                                <option value="Izin">Izin</option>
                                <option value="Alpha">Alpha</option>
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto -mx-5 sm:-mx-6">
                        <table class="rs-table w-full">
                            <thead>
                                <tr>
                                    <th>Tanggal &amp; Jam</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody id="att-tbody">
                                @foreach ($attendance as $att)
                                    <tr data-search="{{ mb_strtolower(($att['student_name'] ?? '') . ' ' . ($att['note'] ?? '')) }}"
                                        data-class="{{ $att['class_id'] ?? '' }}"
                                        data-status="{{ $att['status'] ?? '' }}">
                                        <td class="num whitespace-nowrap text-slate-700">
                                            {{ $fmtDate($att['date'] ?? null) . ' · ' . str_replace(':', '.', $att['time'] ?? '00:00') }}
                                        </td>
                                        <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $att['student_name'] ?? '-' }}</td>
                                        <td class="whitespace-nowrap text-slate-600">{{ $att['class_name'] ?? '-' }}</td>
                                        <td><span class="rs-badge {{ $attBadge($att['status'] ?? 'Alpha') }}">{{ $att['status'] ?? '-' }}</span></td>
                                        <td class="max-w-[260px] text-slate-500">
                                            <span class="line-clamp-1" title="{{ $att['note'] ?? '' }}">{{ !empty($att['note']) ? $att['note'] : '-' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr id="att-empty" class="hidden">
                                    <td colspan="5" class="text-center text-slate-400 py-8">Tidak ada data kehadiran yang cocok.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs text-slate-500">
                        <span id="att-info" class="num">Menampilkan 0 dari 0</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="att-prev" class="rs-btn rs-btn-outline rs-btn-sm">Sebelumnya</button>
                            <button type="button" id="att-next" class="rs-btn rs-btn-outline rs-btn-sm">Berikutnya</button>
                        </div>
                    </div>
                </div>

                {{-- Sub-tab 2: Partisipasi (10/page) --}}
                <div data-sub-panel="att-participation" class="rs-card space-y-4 hidden">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div>
                            <h2 class="rs-card-title">Partisipasi Kelas</h2>
                            <p class="rs-card-desc">Skor keaktifan siswa terbaru.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" id="prt-search" class="rs-input !py-1.5 !text-sm w-44 sm:w-52" placeholder="Cari nama siswa...">
                            <select id="prt-class" class="rs-input !py-1.5 !text-sm w-36">
                                <option value="">Semua Kelas</option>
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto -mx-5 sm:-mx-6">
                        <table class="rs-table w-full">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th>Kelas</th>
                                    <th>Skor</th>
                                    <th>Catatan</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody id="prt-tbody">
                                @foreach ($participation as $p)
                                    <tr data-search="{{ mb_strtolower(($p['student_name'] ?? '') . ' ' . ($p['note'] ?? '')) }}"
                                        data-class="{{ $p['class_id'] ?? '' }}">
                                        <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $p['student_name'] ?? '-' }}</td>
                                        <td class="whitespace-nowrap text-slate-600">{{ $p['class_name'] ?? '-' }}</td>
                                        <td class="num {{ ((float) ($p['score'] ?? 0)) >= $kkm ? 'text-[#047857]' : 'text-[#92400E]' }}">
                                            {{ $p['score'] ?? 0 }}<span class="text-slate-400 font-normal">/100</span>
                                        </td>
                                        <td class="max-w-[280px] text-slate-500">
                                            <span class="line-clamp-1" title="{{ $p['note'] ?? '' }}">{{ !empty($p['note']) ? $p['note'] : '-' }}</span>
                                        </td>
                                        <td class="num whitespace-nowrap text-slate-500">{{ $fmtDate($p['recorded_at'] ?? null) }}</td>
                                    </tr>
                                @endforeach
                                <tr id="prt-empty" class="hidden">
                                    <td colspan="5" class="text-center text-slate-400 py-8">Tidak ada data partisipasi yang cocok.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs text-slate-500">
                        <span id="prt-info" class="num">Menampilkan 0 dari 0</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="prt-prev" class="rs-btn rs-btn-outline rs-btn-sm">Sebelumnya</button>
                            <button type="button" id="prt-next" class="rs-btn rs-btn-outline rs-btn-sm">Berikutnya</button>
                        </div>
                    </div>
                </div>

                {{-- Sub-tab 3: Reflection Check-in (10/page) --}}
                <div data-sub-panel="att-reflections" class="rs-card space-y-4 hidden">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div>
                            <h2 class="rs-card-title">Reflection Check-in</h2>
                            <p class="rs-card-desc">Kondisi belajar, tingkat pemahaman, dan refleksi siswa.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" id="ref-search" class="rs-input !py-1.5 !text-sm w-44 sm:w-52" placeholder="Cari nama siswa...">
                            <select id="ref-class" class="rs-input !py-1.5 !text-sm w-36">
                                <option value="">Semua Kelas</option>
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto -mx-5 sm:-mx-6">
                        <table class="rs-table w-full">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th>Kelas</th>
                                    <th>Kondisi</th>
                                    <th>Pemahaman</th>
                                    <th>Catatan</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody id="ref-tbody">
                                @foreach ($reflections as $ref)
                                    <tr data-search="{{ mb_strtolower(($ref['student_name'] ?? '') . ' ' . ($ref['note'] ?? '') . ' ' . ($ref['mood'] ?? '')) }}"
                                        data-class="{{ $ref['class_id'] ?? '' }}">
                                        <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $ref['student_name'] ?? '-' }}</td>
                                        <td class="whitespace-nowrap text-slate-600">{{ $ref['class_name'] ?? '-' }}</td>
                                        <td>
                                            <span class="rs-badge {{ $moodBadge($ref['mood'] ?? 'Fokus') }}">{{ $ref['mood'] ?? '-' }}</span>
                                        </td>
                                        <td class="num whitespace-nowrap text-slate-800">{{ $ref['understanding'] ?? '-' }}<span class="text-slate-400 font-normal">/5</span></td>
                                        <td class="max-w-[280px] text-slate-600">
                                            <span class="line-clamp-2" title="{{ $ref['note'] ?? '' }}">{{ !empty($ref['note']) ? $ref['note'] : '-' }}</span>
                                        </td>
                                        <td class="whitespace-nowrap text-xs text-slate-400">{{ $ref['time_human'] ?? $fmtDate($ref['created_at'] ?? null) }}</td>
                                    </tr>
                                @endforeach
                                <tr id="ref-empty" class="hidden">
                                    <td colspan="6" class="text-center text-slate-400 py-8">Tidak ada catatan refleksi yang cocok.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs text-slate-500">
                        <span id="ref-info" class="num">Menampilkan 0 dari 0</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="ref-prev" class="rs-btn rs-btn-outline rs-btn-sm">Sebelumnya</button>
                            <button type="button" id="ref-next" class="rs-btn rs-btn-outline rs-btn-sm">Berikutnya</button>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

{{-- ============ SLIDE-OVER DRAWER: BELUM MENGUMPULKAN ============ --}}
<div id="drawer-missing-subs" class="rs-drawer-wrap hidden" role="dialog" aria-modal="true" aria-labelledby="drawer-missing-title">
    <div class="fixed inset-0 bg-slate-900/35 backdrop-blur-[2px]" onclick="closeModal('drawer-missing-subs')"></div>
    <div class="rs-drawer-panel">
        <div class="px-5 py-4 border-b border-slate-100 space-y-3 sticky top-0 bg-white z-10">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 id="drawer-missing-title" class="rs-card-title">Belum Mengumpulkan Tugas</h2>
                    <p class="rs-card-desc"><span id="drawer-missing-count" class="num">{{ $subMissing }}</span> pengumpulan menunggu tindak lanjut.</p>
                </div>
                <button type="button" onclick="closeModal('drawer-missing-subs')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 text-xl leading-none flex items-center justify-center" aria-label="Tutup panel">&times;</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="drawer-class-filter" class="rs-input !py-1.5 !text-xs flex-1 min-w-[140px]" onchange="filterMissingDrawer()">
                    <option value="">Semua Kelas</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>
                    @endforeach
                </select>
                <div id="drawer-assignment-chip" class="hidden inline-flex items-center gap-1.5 rounded-full bg-[#EAF4FF] text-[#1769AA] border border-[#BFDBFE] px-2.5 py-1 text-xs max-w-full">
                    <span id="drawer-assignment-label" class="truncate max-w-[170px] font-medium"></span>
                    <button type="button" onclick="clearDrawerAssignment()" class="text-[#1769AA] hover:text-slate-900 font-bold leading-none" aria-label="Hapus filter tugas">&times;</button>
                </div>
            </div>
        </div>
        <div class="p-5 flex-1 overflow-y-auto">
            <ul class="divide-y divide-slate-100" id="drawer-missing-list">
                @foreach ($submissionStats['missing_list'] ?? [] as $m)
                    <li class="py-3 flex items-start justify-between gap-3"
                        data-missing-item
                        data-class="{{ $m['class_id'] ?? '' }}"
                        data-assignment="{{ $m['assignment_id'] ?? '' }}">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $m['student_name'] ?? '-' }}</div>
                            <div class="text-xs text-slate-500 truncate">{{ $m['class_name'] ?? '-' }}</div>
                            <div class="text-xs text-slate-700 mt-1 truncate" title="{{ $m['assignment_title'] ?? '' }}">{{ $m['assignment_title'] ?? '-' }}</div>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            <div class="text-[11px] num text-slate-500">{{ $fmtDate($m['due_date'] ?? null) }}</div>
                            <span class="rs-badge {{ ($m['status'] ?? '') === 'Proses' ? 'rs-badge-warning' : 'rs-badge-danger' }}">
                                {{ $m['status'] ?? 'Belum Mulai' }}
                            </span>
                        </div>
                    </li>
                @endforeach
                <li id="drawer-missing-empty" class="hidden py-12 text-center space-y-2">
                    <span class="rs-badge rs-badge-success">Semua Tuntas</span>
                    <p class="text-sm text-slate-500">Tidak ada siswa yang belum mengumpulkan untuk filter ini.</p>
                </li>
            </ul>
        </div>
    </div>
</div>

{{-- ============ MODALS ============ --}}
@php
    $modalWrap = 'hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4';
    $modalBox = 'bg-white rounded-2xl w-full p-6 space-y-5 shadow-xl border border-slate-200/80 max-h-[90vh] overflow-y-auto';
@endphp

<div id="modal-create-class" class="{{ $modalWrap }}" onclick="if (event.target === this) closeModal('modal-create-class')">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Buat Kelas Baru</h3>
            <button type="button" onclick="closeModal('modal-create-class')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.classes.create') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="name" required placeholder="Nama kelas (mis. XI RPL 2 - Basis Data)" class="rs-input">
            <input type="text" name="subject" required placeholder="Mata pelajaran" class="rs-input">
            <input type="text" name="grade_level" required value="Kelas XI" class="rs-input">
            <input type="text" name="schedule" required placeholder="Jadwal (mis. Jumat, 08:00 - 10:00)" class="rs-input">
            <input type="text" name="room" placeholder="Ruang" class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Simpan Kelas</button>
        </form>
    </div>
</div>

<div id="modal-create-assignment" class="{{ $modalWrap }}" onclick="if (event.target === this) closeModal('modal-create-assignment')">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Buat Tugas / Ujian</h3>
            <button type="button" onclick="closeModal('modal-create-assignment')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.assignments.create') }}" method="POST" class="space-y-3">
            @csrf
            <select name="class_id" required class="rs-input">
                @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Judul tugas / ujian" class="rs-input">
            <div class="grid grid-cols-2 gap-2">
                <select name="type" class="rs-input">
                    <option value="Tugas">Tugas</option>
                    <option value="Kuis">Kuis</option>
                    <option value="Praktikum">Praktikum</option>
                    <option value="Ujian">Ujian</option>
                </select>
                <select name="weight" class="rs-input" title="Bobot Tugas untuk Smart Scheduler (SAW + ROC)">
                    <option value="1">Bobot 1 (Ringan)</option>
                    <option value="2">Bobot 2</option>
                    <option value="3" selected>Bobot 3 (Standar)</option>
                    <option value="4">Bobot 4</option>
                    <option value="5">Bobot 5 (Sangat Penting)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="due_date" required value="{{ now()->addDays(4)->format('Y-m-d') }}" class="rs-input num">
                <input type="number" name="kkm" value="{{ $kkm }}" required class="rs-input num" title="KKM">
            </div>
            <input type="text" name="description" placeholder="Instruksi singkat..." class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Terbitkan Tugas</button>
        </form>
    </div>
</div>

<div id="modal-save-grade" class="{{ $modalWrap }}" onclick="if (event.target === this) closeModal('modal-save-grade')">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Input Nilai Siswa</h3>
            <button type="button" onclick="closeModal('modal-save-grade')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.grades.save') }}" method="POST" class="space-y-3">
            @csrf
            <select name="assignment_id" required class="rs-input">
                @foreach ($assignments as $a)<option value="{{ $a['id'] }}">{{ $a['title'] }} (KKM {{ $a['kkm'] }})</option>@endforeach
            </select>
            <select name="student_id" required class="rs-input">
                @foreach ($students as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach
            </select>
            <input type="number" name="score" required min="0" max="100" placeholder="Nilai (0-100)" class="rs-input num">
            <input type="text" name="feedback" placeholder="Umpan balik..." class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Simpan Nilai</button>
        </form>
    </div>
</div>

<div id="modal-import-csv" class="{{ $modalWrap }}" onclick="if (event.target === this) closeModal('modal-import-csv')">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Impor Data CSV</h3>
            <button type="button" onclick="closeModal('modal-import-csv')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.import.csv') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <select name="import_type" class="rs-input">
                <option value="grades">Nilai Akademik</option>
                <option value="non_academic">Kehadiran &amp; Partisipasi</option>
            </select>
            <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#EAF4FF] file:px-3 file:py-2 file:text-[#1769AA] file:font-semibold">
            <a href="{{ route('teacher.import.template') }}" class="inline-block text-xs font-semibold text-[#1769AA] hover:underline">Unduh Template CSV &darr;</a>
            <button type="submit" class="rs-btn rs-btn-primary w-full">Unggah &amp; Impor</button>
        </form>
    </div>
</div>

<div id="modal-non-academic" class="{{ $modalWrap }}" onclick="if (event.target === this) closeModal('modal-non-academic')">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Catat Kehadiran &amp; Partisipasi</h3>
            <button type="button" onclick="closeModal('modal-non-academic')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.non-academic.save') }}" method="POST" class="space-y-3">
            @csrf
            <select name="student_id" required class="rs-input">
                @foreach ($students as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach
            </select>
            <select name="class_id" required class="rs-input">
                @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <select name="attendance_status" class="rs-input">
                    <option value="Hadir">Hadir</option>
                    <option value="Izin">Izin</option>
                    <option value="Alpha">Alpha</option>
                </select>
                <input type="number" name="participation_score" required min="0" max="100" value="85" placeholder="Partisipasi (0-100)" class="rs-input num">
            </div>
            <input type="text" name="note" placeholder="Catatan observasi..." class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Simpan Catatan</button>
        </form>
    </div>
</div>

<div id="modal-create-report" class="{{ $modalWrap }}" onclick="if (event.target === this) closeModal('modal-create-report')">
    <div class="{{ $modalBox }} max-w-lg">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Tulis Laporan Analisis</h3>
            <button type="button" onclick="closeModal('modal-create-report')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.reports.create') }}" method="POST" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <select name="student_id" required class="rs-input">
                    @foreach ($students as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach
                </select>
                <select name="class_id" required class="rs-input">
                    @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="title" required placeholder="Judul laporan" class="rs-input col-span-2">
                <select name="risk_level" class="rs-input">
                    <option value="Tinggi">Risiko Tinggi</option>
                    <option value="Sedang">Risiko Sedang</option>
                    <option value="Rendah">Risiko Rendah</option>
                </select>
            </div>
            <textarea name="message" required rows="2" placeholder="Pesan / analisis..." class="rs-input"></textarea>
            <textarea name="action_steps" required rows="2" placeholder="Apa yang harus dilakukan..." class="rs-input"></textarea>
            <input type="text" name="goal" required placeholder="Tujuan..." class="rs-input">
            <input type="text" name="achievement" required placeholder="Capaian positif saat ini..." class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Tambahkan ke Antrean</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const assignmentTitles = @json($assignmentTitleById);
    let semesterChartReady = false;
    let drillChartsReady = false;
    let activeReportStatus = 'pending';
    let drawerAssignmentId = '';

    function ensureSemesterChart() {
        if (semesterChartReady) return;
        const panel = document.querySelector('[data-tab-panel="teacher"][data-tab="overview"]');
        if (panel && panel.classList.contains('hidden')) return;
        semesterChartReady = true;
        renderSemesterChart(
            'teacherSemesterChart',
            @json($semesterChart['labels'] ?? []),
            @json($semesterChart['ganjil'] ?? []),
            @json($semesterChart['genap'] ?? []),
            @json($semesterChart['kkm'] ?? $kkm)
        );
    }

    function ensureDrillCharts() {
        if (drillChartsReady) return;
        const details = document.getElementById('analitik-siswa');
        const panel = document.querySelector('[data-tab-panel="teacher"][data-tab="overview"]');
        if (!details || !details.open || (panel && panel.classList.contains('hidden'))) return;
        @if ($selectedStudent)
            drillChartsReady = true;
            renderSmoothLineChart('drillGradeChart', @json($drillGradeChart['labels'] ?? []), @json($drillGradeChart['scores'] ?? []), {
                label: 'Nilai Siswa',
                color: '#1769AA',
                kkm: @json($kkm)
            });
            renderSmoothLineChart('drillAttChart', @json($drillAttChart['labels'] ?? []), @json($drillAttChart['values'] ?? []), {
                label: 'Kehadiran (%)',
                color: '#0EA5E9',
                fillTop: 'rgba(14, 165, 233, 0.18)',
                fillBottom: 'rgba(14, 165, 233, 0)'
            });
        @endif
    }

    function syncTeacherTab(tab) {
        document.querySelectorAll('.js-filter-class-link').forEach((link) => {
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('tab', tab);
            link.href = url.pathname + url.search;
        });
        if (tab === 'overview') {
            requestAnimationFrame(() => {
                ensureSemesterChart();
                ensureDrillCharts();
            });
        }
    }

    function updateHeatmapPreview(el) {
        const box = document.getElementById('heatmap-preview');
        if (!box || !el) return;
        const d = el.dataset;
        const text = `${d.hName} · ${d.hClass} · Nilai ${d.hScore} · ${d.hAtt}% · ${d.hRisk}`;
        box.title = text;
        box.innerHTML = '';
        const strong = document.createElement('span');
        strong.className = 'font-semibold text-slate-800';
        strong.textContent = d.hName;
        box.appendChild(strong);
        box.appendChild(document.createTextNode(` · ${d.hClass} · Nilai ${d.hScore} · ${d.hAtt}% · ${d.hRisk}`));
    }

    function filterReports(status) {
        if (typeof status === 'string') {
            activeReportStatus = status;
            document.querySelectorAll('[data-rep-tab]').forEach((btn) => {
                btn.setAttribute('aria-selected', btn.dataset.repTab === status ? 'true' : 'false');
            });
        }
        const q = (document.getElementById('rep-search')?.value || '').trim().toLowerCase();
        const items = document.querySelectorAll('[data-report-item]');
        let visible = 0;
        items.forEach((item) => {
            const matchStatus = item.dataset.status === activeReportStatus;
            const matchName = !q || (item.dataset.name || '').includes(q);
            const show = matchStatus && matchName;
            item.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        const empty = document.getElementById('rep-empty');
        if (empty) empty.classList.toggle('hidden', visible > 0);
    }

    function switchAttSubTab(target) {
        document.querySelectorAll('[data-sub-tab]').forEach((btn) => {
            btn.setAttribute('aria-selected', btn.dataset.subTab === target ? 'true' : 'false');
        });
        document.querySelectorAll('[data-sub-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.subPanel !== target);
        });
    }

    function initPaginatedTable({ tbodyId, emptyId, infoId, prevId, nextId, searchId, filters = [], pageSize = 10 }) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr')).filter((r) => r.id !== emptyId);
        const emptyRow = document.getElementById(emptyId);
        const info = document.getElementById(infoId);
        const prev = document.getElementById(prevId);
        const next = document.getElementById(nextId);
        const search = searchId ? document.getElementById(searchId) : null;
        let page = 1;

        function render() {
            const q = (search?.value || '').trim().toLowerCase();
            const matched = rows.filter((row) => {
                if (q && !(row.dataset.search || '').includes(q)) return false;
                for (const f of filters) {
                    const val = document.getElementById(f.id)?.value || '';
                    if (val && (row.dataset[f.attr] || '') !== val) return false;
                }
                return true;
            });

            const total = matched.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (page > totalPages) page = totalPages;
            const start = (page - 1) * pageSize;
            const end = start + pageSize;

            const matchedSet = new Set(matched.slice(start, end));
            rows.forEach((row) => row.classList.toggle('hidden', !matchedSet.has(row)));
            if (emptyRow) emptyRow.classList.toggle('hidden', total > 0);

            if (info) {
                info.textContent = total === 0
                    ? 'Menampilkan 0 dari 0'
                    : `Menampilkan ${start + 1}–${Math.min(end, total)} dari ${total}`;
            }
            if (prev) prev.disabled = page <= 1;
            if (next) next.disabled = page >= totalPages;
        }

        if (search) search.addEventListener('input', () => { page = 1; render(); });
        filters.forEach((f) => {
            document.getElementById(f.id)?.addEventListener('change', () => { page = 1; render(); });
        });
        if (prev) prev.addEventListener('click', () => { if (page > 1) { page--; render(); } });
        if (next) next.addEventListener('click', () => { page++; render(); });

        render();
    }

    function openMissingDrawer(classId = '', assignmentId = '') {
        const clsSelect = document.getElementById('drawer-class-filter');
        if (clsSelect) clsSelect.value = classId || '';
        drawerAssignmentId = assignmentId || '';
        const chip = document.getElementById('drawer-assignment-chip');
        const label = document.getElementById('drawer-assignment-label');
        if (chip && label) {
            if (drawerAssignmentId) {
                label.textContent = assignmentTitles[drawerAssignmentId] || 'Tugas terpilih';
                chip.classList.remove('hidden');
            } else {
                chip.classList.add('hidden');
            }
        }
        filterMissingDrawer();
        openModal('drawer-missing-subs');
    }

    function clearDrawerAssignment() {
        drawerAssignmentId = '';
        document.getElementById('drawer-assignment-chip')?.classList.add('hidden');
        filterMissingDrawer();
    }

    function filterMissingDrawer() {
        const cls = document.getElementById('drawer-class-filter')?.value || '';
        const items = document.querySelectorAll('[data-missing-item]');
        let visible = 0;
        items.forEach((item) => {
            const okClass = !cls || (item.dataset.class || '') === cls;
            const okTask = !drawerAssignmentId || (item.dataset.assignment || '') === drawerAssignmentId;
            const show = okClass && okTask;
            item.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        const countEl = document.getElementById('drawer-missing-count');
        if (countEl) countEl.textContent = visible;
        const empty = document.getElementById('drawer-missing-empty');
        if (empty) empty.classList.toggle('hidden', visible > 0);
    }

    document.getElementById('analitik-siswa')?.addEventListener('toggle', ensureDrillCharts);

    ensureSemesterChart();
    ensureDrillCharts();
    filterReports('pending');

    initPaginatedTable({
        tbodyId: 'grd-tbody', emptyId: 'grd-empty', infoId: 'grd-info', prevId: 'grd-prev', nextId: 'grd-next',
        searchId: 'grd-search', filters: [{ id: 'grd-class', attr: 'class' }], pageSize: 10
    });
    initPaginatedTable({
        tbodyId: 'att-tbody', emptyId: 'att-empty', infoId: 'att-info', prevId: 'att-prev', nextId: 'att-next',
        searchId: 'att-search', filters: [{ id: 'att-class', attr: 'class' }, { id: 'att-status', attr: 'status' }], pageSize: 12
    });
    initPaginatedTable({
        tbodyId: 'prt-tbody', emptyId: 'prt-empty', infoId: 'prt-info', prevId: 'prt-prev', nextId: 'prt-next',
        searchId: 'prt-search', filters: [{ id: 'prt-class', attr: 'class' }], pageSize: 10
    });
    initPaginatedTable({
        tbodyId: 'ref-tbody', emptyId: 'ref-empty', infoId: 'ref-info', prevId: 'ref-prev', nextId: 'ref-next',
        searchId: 'ref-search', filters: [{ id: 'ref-class', attr: 'class' }], pageSize: 10
    });
</script>
@endpush
@endsection
