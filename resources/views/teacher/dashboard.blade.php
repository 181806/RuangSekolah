@extends('layouts.app')

@section('title', 'Teacher Hub — RuangSekolah ' . ($school['name'] ?? 'SMK 1'))
@section('meta_description', 'Teacher Hub RuangSekolah: verifikasi risiko, kelola kelas, tugas, nilai, dan kehadiran siswa.')

@section('content')
@php
    $schoolName = $school['name'] ?? 'SMK 1';
    $kkm = (int) ($school['kkm_default'] ?? $semesterChart['kkm'] ?? 75);

    $getInitials = function (?string $name): string {
        $parts = array_values(array_filter(preg_split('/\s+/', trim((string) $name)) ?: []));
        if (empty($parts)) return 'RS';
        if (count($parts) === 1) return mb_strtoupper(mb_substr($parts[0], 0, 2));
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
    };

    $teacherInitials = $getInitials($teacher['name'] ?? 'Guru');

    $tabs = [
        [
            'id' => 'overview',
            'label' => 'Beranda',
            'title' => 'Beranda Teacher Hub',
            'desc' => 'Ringkasan pengumpulan tugas, performa kelas, dan peta risiko siswa.',
            'count' => null,
        ],
        [
            'id' => 'verification',
            'label' => 'Verifikasi Risiko',
            'title' => 'Verifikasi Risiko',
            'desc' => 'Tinjau, sesuaikan, atau setujui laporan risiko siswa sebelum batas 48 jam.',
            'count' => ($metrics['pending_reports'] ?? 0) > 0 ? $metrics['pending_reports'] : null,
        ],
        [
            'id' => 'classes',
            'label' => 'Kelas & Tugas',
            'title' => 'Kelas & Tugas',
            'desc' => 'Kelola kelas, kode bergabung, tenggat tugas, pengumpulan, dan buku nilai.',
            'count' => null,
        ],
        [
            'id' => 'monitoring',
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
        default => 'rs-heat-safe',
    };

    $attBadge = fn ($s) => match ($s) {
        'Hadir' => 'rs-badge-success',
        'Izin' => 'rs-badge-warning',
        default => 'rs-badge-danger',
    };

    $classNameById = array_column($classes, 'name', 'id');

    $attRate = max(0, min(100, (float) ($metrics['attendance_rate'] ?? 0)));
    $attCirc = 125.6;
    $attOffset = round($attCirc * (1 - ($attRate / 100)), 1);

    $subPercent = max(0, min(100, (int) ($submissionStats['percent'] ?? 0)));
    $overallAvg = (float) ($metrics['overall_avg'] ?? 0);
@endphp

<div class="rs-shell">
    {{-- Mobile Backdrop --}}
    <div id="rs-backdrop" class="rs-backdrop hidden lg:hidden" onclick="rsToggleSidebar(true)" aria-hidden="true"></div>

    {{-- Left Sidebar --}}
    <aside id="rs-sidebar" class="rs-sidebar shrink-0" aria-label="Navigasi utama">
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
                <a href="{{ route('teacher.dashboard', ['tab' => $t['id']]) }}"
                   id="tab-btn-{{ $t['id'] }}"
                   role="tab"
                   class="rs-nav-item"
                   data-tab-btn="teacher"
                   data-tab="{{ $t['id'] }}"
                   data-tab-title="{{ $t['title'] }}"
                   data-tab-desc="{{ $t['desc'] }}"
                   aria-selected="{{ $activeTab === $t['id'] ? 'true' : 'false' }}"
                   onclick="rsSwitchTab('teacher', '{{ $t['id'] }}', event)">
                    @if ($t['id'] === 'overview')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    @elseif ($t['id'] === 'verification')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    @elseif ($t['id'] === 'classes')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8 7h6"/><path d="M8 11h8"/></svg>
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                    @endif
                    <span>{{ $t['label'] }}</span>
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
                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $teacher['name'] }}</div>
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
            <div class="w-full max-w-[1400px] mx-auto px-4 sm:px-7 py-3.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="rsToggleSidebar()" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shrink-0" aria-label="Buka menu navigasi">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 id="rs-topbar-title" class="rs-page-title truncate">{{ $activeTabMeta['title'] }}</h1>
                        <p id="rs-topbar-desc" class="rs-card-desc truncate">{{ $activeTabMeta['desc'] }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200/80 px-3 py-1 text-xs font-medium text-slate-600 num">
                        <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        {{ $todayLabel }}
                    </span>
                    <div class="rs-avatar" title="{{ $teacher['name'] }}">{{ $teacherInitials }}</div>
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="w-full max-w-[1400px] mx-auto px-4 sm:px-7 py-6 space-y-6 flex-1">

            {{-- ============ 1. BERANDA ============ --}}
            <section data-tab-panel="teacher" data-tab="overview" class="space-y-6 {{ $activeTab === 'overview' ? '' : 'hidden' }}">
                @if (($metrics['pending_reports'] ?? 0) > 0)
                    <div class="bg-[#FFFBEB] border border-[#F7C95C] rounded-2xl px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#F7C95C]/30 text-[#92400E] flex items-center justify-center text-lg num shrink-0">{{ $metrics['pending_reports'] }}</div>
                            <div class="min-w-0">
                                <div class="font-display font-bold text-slate-900">
                                    <span class="num">{{ $metrics['pending_reports'] }}</span> laporan menunggu verifikasi Anda
                                </div>
                                <p class="text-sm text-[#92400E]">Tinjau sebelum batas <span class="num">&lt; 48 jam</span> terlewati agar orang tua mendapat arahan tepat waktu.</p>
                            </div>
                        </div>
                        <button type="button" id="btn-review-now" onclick="rsSwitchTab('teacher', 'verification')" class="rs-btn rs-btn-primary shrink-0">
                            Tinjau Sekarang
                        </button>
                    </div>
                @endif

                {{-- Row 1: 3 Equal Cards --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    {{-- Card 1: Pengumpulan Tugas --}}
                    <div class="rs-card flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="rs-label">Pengumpulan Tugas</div>
                                <div class="rs-stat-value num mt-1">
                                    {{ $submissionStats['completed'] ?? 0 }}<span class="text-slate-400 text-xl font-semibold">/{{ $submissionStats['total'] ?? 0 }}</span>
                                </div>
                            </div>
                            <span class="text-sm num text-[#047857] bg-[#ECFDF5] border border-[#8DD6B0] rounded-full px-2.5 py-0.5">{{ $subPercent }}%</span>
                        </div>
                        <div class="space-y-3">
                            <div class="rs-progress" aria-label="Persentase pengumpulan tugas {{ $subPercent }} persen">
                                <div class="rs-progress-bar" style="width: {{ $subPercent }}%; background-color: #8DD6B0;"></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rs-badge rs-badge-success"><span class="num">{{ $submissionStats['completed'] ?? 0 }}</span> Selesai</span>
                                <button type="button" onclick="openModal('drawer-missing-subs')" class="rs-badge rs-badge-neutral hover:bg-slate-200/80 hover:text-slate-800 transition cursor-pointer" title="Lihat daftar siswa yang belum mengumpulkan">
                                    <span class="num">{{ $submissionStats['missing'] ?? 0 }}</span> Belum
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Card 2: Ringkasan Kelas --}}
                    <div class="rs-card flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="rs-label">Ringkasan Kelas</div>
                                <div class="rs-stat-value num mt-1">{{ $metrics['total_students'] ?? 0 }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Total siswa di <span class="num text-slate-700">{{ $metrics['total_classes'] ?? 0 }}</span> kelas aktif</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($classSummaries as $cs)
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#F7FAFC] border border-slate-200/80 px-2.5 py-1 text-xs text-slate-700 max-w-full">
                                    <span class="truncate max-w-[140px] font-medium" title="{{ $cs['name'] }}">{{ $cs['name'] }}</span>
                                    <span class="num text-[#1769AA]">{{ $cs['student_count'] }}</span>
                                </span>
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
                    <div class="lg:col-span-8 rs-card flex flex-col gap-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h2 class="rs-card-title">Perkembangan Nilai Kelas</h2>
                                <p class="rs-card-desc">Perbandingan rata-rata Semester 1 (Ganjil) dan Semester 2 (Genap) terhadap KKM <span class="num">{{ $semesterChart['kkm'] ?? $kkm }}</span>.</p>
                            </div>
                            <span class="rs-badge rs-badge-info">KKM <span class="num">{{ $semesterChart['kkm'] ?? $kkm }}</span></span>
                        </div>
                        <div class="h-72 w-full">
                            <canvas id="teacherSemesterChart"></canvas>
                        </div>
                        <p class="text-xs text-slate-600 bg-[#F7FAFC] border border-slate-200/70 rounded-xl px-3.5 py-2">
                            {{ $semesterChart['trend_text'] ?? 'Belum ada data nilai untuk dibandingkan.' }}
                        </p>
                    </div>

                    {{-- Right: Heatmap Risiko Kelas --}}
                    <div class="lg:col-span-4 rs-card flex flex-col gap-4">
                        <div>
                            <h2 class="rs-card-title">Heatmap Risiko Kelas</h2>
                            <p class="rs-card-desc">Klik inisial siswa untuk membuka detail analitik.</p>
                        </div>

                        @if (!empty($riskHeatmap))
                            <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                                @foreach ($riskHeatmap as $h)
                                    <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $h['class_id'], 'student_id' => $h['student_id']]) }}#analitik-siswa"
                                       class="rs-heat-cell {{ $heatClass($h['risk_level']) }}"
                                       title="{{ $h['student_name'] }} · {{ $h['class_name'] }} · Rata-rata {{ $h['avg_score'] }} · Hadir {{ $h['attendance_rate'] }}% · Risiko {{ $h['risk_level'] }}">
                                        {{ $getInitials($h['student_name']) }}
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs text-slate-400">
                                Belum ada data siswa untuk dipetakan.
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 pt-1">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#8DD6B0]"></span>Aman</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#F7C95C]"></span>Perlu Pantau</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#FDA4AF]"></span>Risiko Tinggi</span>
                        </div>

                        <div class="border-t border-slate-100 pt-3">
                            <div class="rs-label mb-1.5">Siswa Prioritas</div>
                            <ul class="divide-y divide-slate-100">
                                @forelse ($priorityStudents as $ps)
                                    @php
                                        $timeHint = null;
                                        $timeColor = 'text-slate-500';
                                        if (($ps['report_status'] ?? null) === 'escalated' || ($ps['hours_remaining'] !== null && $ps['hours_remaining'] <= 0)) {
                                            $timeHint = '> 48 jam';
                                            $timeColor = 'text-[#E11D48]';
                                        } elseif ($ps['hours_remaining'] !== null && $ps['hours_remaining'] < 24) {
                                            $timeHint = '< 24 jam';
                                            $timeColor = 'text-[#E11D48]';
                                        } elseif ($ps['hours_remaining'] !== null) {
                                            $timeHint = '< 48 jam';
                                            $timeColor = 'text-[#92400E]';
                                        }
                                    @endphp
                                    <li class="py-2.5 flex items-center justify-between gap-2">
                                        <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $ps['class_id'], 'student_id' => $ps['student_id']]) }}#analitik-siswa" class="min-w-0 group">
                                            <div class="text-sm font-semibold text-slate-900 group-hover:text-[#1769AA] truncate">{{ $ps['student_name'] }}</div>
                                            <div class="text-xs text-slate-500 truncate">{{ $ps['class_name'] }}</div>
                                        </a>
                                        <div class="text-right shrink-0 space-y-0.5">
                                            <span class="rs-badge {{ $ps['risk_level'] === 'Tinggi' ? 'rs-badge-danger' : 'rs-badge-warning' }}">
                                                {{ $ps['risk_level'] === 'Tinggi' ? 'Risiko Tinggi' : 'Perlu Tinjau' }}
                                            </span>
                                            @if ($timeHint)
                                                <div class="text-[11px] num {{ $timeColor }}">{{ $timeHint }}</div>
                                            @endif
                                        </div>
                                    </li>
                                @empty
                                    <li class="py-3 text-xs text-slate-400">Semua siswa saat ini berada di zona aman.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Compact Student Drill-Down --}}
                <div class="rs-card space-y-5" id="analitik-siswa">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="rs-card-title">Analitik Siswa</h2>
                            <p class="rs-card-desc">Pilih kelas dan siswa untuk melihat tren nilai serta kehadiran individu.</p>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($classes as $cls)
                                <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $cls['id']]) }}#analitik-siswa"
                                   class="rs-btn rs-btn-sm {{ ($selectedClass && $selectedClass['id'] === $cls['id']) ? 'rs-btn-primary' : 'rs-btn-ghost' }}">
                                    {{ $cls['name'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-4 space-y-2 max-h-[360px] overflow-y-auto pr-1">
                            @forelse ($classStudents as $cs)
                                @php $isSel = $selectedStudent && $selectedStudent['id'] === $cs['id']; @endphp
                                <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $selectedClass['id'], 'student_id' => $cs['id']]) }}#analitik-siswa"
                                   class="block p-3 rounded-xl border transition {{ $isSel ? 'border-[#1769AA] bg-[#EAF4FF]' : 'border-slate-200/80 hover:bg-slate-50' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-semibold text-slate-900 truncate">{{ $cs['name'] }}</span>
                                        <span class="rs-badge {{ $riskBadge($cs['risk']['risk_level']) }}">{{ $cs['risk']['risk_level'] }}</span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-1 mt-1.5 text-xs text-slate-500">
                                        <span>Nilai <span class="num text-slate-800">{{ $cs['risk']['avg_score'] }}</span></span>
                                        <span>Hadir <span class="num text-slate-800">{{ $cs['risk']['attendance_rate'] }}%</span></span>
                                        <span>Aktif <span class="num text-slate-800">{{ $cs['risk']['participation_score'] }}</span></span>
                                    </div>
                                </a>
                            @empty
                                <div class="text-sm text-slate-400 py-6 text-center">Belum ada siswa di kelas ini.</div>
                            @endforelse
                        </div>

                        <div class="lg:col-span-8">
                            @if ($selectedStudent && $selectedStudentRisk)
                                <div class="space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                                        <div>
                                            <h3 class="text-base font-bold text-slate-900">{{ $selectedStudent['name'] }}</h3>
                                            <div class="text-xs text-slate-500">
                                                {{ $selectedClass['name'] ?? '-' }} · Indeks Komposit <span class="num text-slate-800">{{ $selectedStudentRisk['composite_index'] }}/100</span>
                                            </div>
                                        </div>
                                        <span class="rs-badge {{ $riskBadge($selectedStudentRisk['risk_level']) }}">Risiko {{ $selectedStudentRisk['risk_level'] }}</span>
                                    </div>
                                    <div class="grid md:grid-cols-2 gap-4">
                                        <div class="space-y-2">
                                            <div class="flex items-baseline justify-between">
                                                <span class="rs-label">Nilai (KKM <span class="num">{{ $kkm }}</span>)</span>
                                                <span class="num text-sm text-[#1769AA]">{{ $selectedStudentRisk['avg_score'] }}</span>
                                            </div>
                                            <div class="h-44"><canvas id="drillGradeChart"></canvas></div>
                                        </div>
                                        <div class="space-y-2">
                                            <div class="flex items-baseline justify-between">
                                                <span class="rs-label">Kehadiran</span>
                                                <span class="num text-sm text-[#0EA5E9]">{{ $selectedStudentRisk['attendance_rate'] }}%</span>
                                            </div>
                                            <div class="h-44"><canvas id="drillAttChart"></canvas></div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="h-full min-h-[200px] flex items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">
                                    Pilih siswa untuk melihat analitik detail.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ 2. VERIFIKASI RISIKO ============ --}}
            <section data-tab-panel="teacher" data-tab="verification" class="space-y-5 {{ $activeTab === 'verification' ? '' : 'hidden' }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="rs-card-title">Antrean Verifikasi</h2>
                        <span class="rs-badge rs-badge-warning"><span class="num">{{ $metrics['pending_reports'] ?? 0 }}</span> Menunggu</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form action="{{ route('teacher.reports.check-escalation') }}" method="POST">
                            @csrf
                            <button type="submit" id="btn-check-escalation" class="rs-btn rs-btn-outline rs-btn-sm">Cek Eskalasi &gt;<span class="num">48</span> Jam</button>
                        </form>
                        <button type="button" id="btn-open-report" onclick="openModal('modal-create-report')" class="rs-btn rs-btn-primary rs-btn-sm">+ Tulis Laporan</button>
                    </div>
                </div>

                <div class="rs-card overflow-hidden" style="padding: 0;">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($allReports as $rep)
                            @php
                                $isOpen = in_array($rep['status'], ['pending', 'escalated'], true);
                                $hoursRem = $rep['hours_remaining'] ?? 0;
                                [$stClass, $stLabel] = match ($rep['status']) {
                                    'pending' => ['rs-badge-warning', 'Sisa ' . $hoursRem . ' jam'],
                                    'escalated' => ['rs-badge-danger', 'Belum Diverifikasi Guru'],
                                    'approved' => ['rs-badge-success', 'Terverifikasi Guru'],
                                    default => ['rs-badge-neutral', 'Dibatalkan'],
                                };
                            @endphp
                            <li class="p-5 sm:p-6 space-y-3.5 {{ $rep['status'] === 'escalated' ? 'bg-[#FFF1F2]/40' : '' }}">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-slate-900">{{ $rep['student_name'] }}</span>
                                            <span class="text-xs text-slate-500">{{ $rep['class_name'] }} · {{ $rep['created_human'] }}</span>
                                        </div>
                                        <h3 class="font-display font-bold text-slate-900 mt-1">{{ $rep['title'] }}</h3>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        @if (!empty($rep['risk_level']))
                                            <span class="rs-badge {{ $riskBadge($rep['risk_level']) }}">Risiko {{ $rep['risk_level'] }}</span>
                                        @endif
                                        <span class="rs-badge {{ $stClass }} {{ $rep['status'] === 'pending' ? 'num' : '' }}">{{ $stLabel }}</span>
                                    </div>
                                </div>

                                <div class="grid md:grid-cols-2 gap-3">
                                    <div class="rounded-xl bg-[#F7FAFC] border border-slate-200/70 px-3.5 py-2.5 text-sm">
                                        <div class="rs-label mb-0.5">Ringkasan Analisis</div>
                                        <p class="text-slate-700 line-clamp-2" title="{{ $rep['message'] }}">{{ $rep['message'] }}</p>
                                    </div>
                                    <div class="rounded-xl bg-[#EAF4FF]/60 border border-[#BFDBFE] px-3.5 py-2.5 text-sm">
                                        <div class="rs-label text-[#1769AA] mb-0.5">Langkah Tindak Lanjut</div>
                                        <p class="text-slate-700 line-clamp-2" title="{{ $rep['action_steps'] }}">{{ $rep['action_steps'] }}</p>
                                    </div>
                                </div>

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
                                    <div class="pt-2 flex flex-wrap items-center gap-2">
                                        <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="rs-btn rs-btn-success rs-btn-sm">Setujui</button>
                                        </form>
                                        <button type="button" onclick="document.getElementById('adj-{{ $rep['id'] }}').classList.toggle('hidden')" class="rs-btn rs-btn-warning rs-btn-sm">Sesuaikan</button>
                                        <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="rs-btn rs-btn-danger rs-btn-sm">Batalkan</button>
                                        </form>
                                    </div>

                                    <form id="adj-{{ $rep['id'] }}" action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST" class="hidden p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                                        @csrf
                                        <input type="hidden" name="action" value="adjust">
                                        <div>
                                            <label class="rs-label block mb-1">Langkah Tindak Lanjut</label>
                                            <textarea name="action_steps" rows="3" class="rs-input">{{ $rep['action_steps'] }}</textarea>
                                        </div>
                                        <div>
                                            <label class="rs-label block mb-1">Catatan Guru</label>
                                            <textarea name="teacher_note" rows="2" placeholder="Tambahkan catatan penyesuaian..." class="rs-input"></textarea>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm">Simpan &amp; Teruskan</button>
                                            <button type="button" onclick="document.getElementById('adj-{{ $rep['id'] }}').classList.add('hidden')" class="rs-btn rs-btn-ghost rs-btn-sm">Tutup</button>
                                        </div>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="py-12 px-6 text-center text-sm text-slate-400">Tidak ada laporan dalam antrean verifikasi.</li>
                        @endforelse
                    </ul>
                </div>
            </section>

            {{-- ============ 3. KELAS & TUGAS ============ --}}
            <section data-tab-panel="teacher" data-tab="classes" class="space-y-6 {{ $activeTab === 'classes' ? '' : 'hidden' }}">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <h2 class="rs-card-title">Kelas Saya <span class="num text-slate-400 font-semibold">({{ count($classes) }})</span></h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btn-new-class" onclick="openModal('modal-create-class')" class="rs-btn rs-btn-primary rs-btn-sm">+ Buat Kelas</button>
                        <button type="button" id="btn-new-task" onclick="openModal('modal-create-assignment')" class="rs-btn rs-btn-outline rs-btn-sm">+ Buat Tugas</button>
                        <button type="button" id="btn-input-grade" onclick="openModal('modal-save-grade')" class="rs-btn rs-btn-outline rs-btn-sm">Input Nilai</button>
                        <button type="button" id="btn-import-csv" onclick="openModal('modal-import-csv')" class="rs-btn rs-btn-ghost rs-btn-sm">Impor CSV</button>
                        <a href="{{ route('teacher.import.template') }}" class="text-xs font-semibold text-[#1769AA] hover:underline px-1.5">Unduh Template CSV &darr;</a>
                    </div>
                </div>

                {{-- Classes Grid --}}
                <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
                    @forelse ($classes as $cls)
                        <div class="rs-card flex flex-col gap-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[#1769AA] truncate">{{ $cls['subject'] }} · {{ $cls['grade_level'] }}</div>
                                    <h3 class="rs-card-title truncate">{{ $cls['name'] }}</h3>
                                    <div class="text-xs text-slate-500 truncate">{{ $cls['schedule'] }}{{ !empty($cls['room']) ? ' · ' . $cls['room'] : '' }}</div>
                                </div>
                                <span class="rs-badge {{ $cls['is_locked'] ? 'rs-badge-danger' : 'rs-badge-success' }}">{{ $cls['is_locked'] ? 'Terkunci' : 'Terbuka' }}</span>
                            </div>

                            <div class="rounded-xl bg-[#F7FAFC] border border-slate-200/80 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <div class="rs-label">Kode Kelas</div>
                                    <div class="text-base num tracking-wider text-slate-900">{{ $cls['code'] }}</div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="copyText('{{ $cls['code'] }}', this)" class="rs-btn rs-btn-ghost rs-btn-sm">Salin</button>
                                    <form action="{{ route('teacher.classes.toggle-lock', $cls['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm">{{ $cls['is_locked'] ? 'Buka' : 'Kunci' }}</button>
                                    </form>
                                    <form action="{{ route('teacher.classes.reset-code', $cls['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rs-btn rs-btn-warning rs-btn-sm">Reset</button>
                                    </form>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="rs-label">Siswa Terdaftar <span class="num">({{ count($cls['student_ids']) }})</span></div>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($cls['student_ids'] as $sid)
                                        @php $st = $usersById[$sid] ?? null; @endphp
                                        @if ($st)
                                            <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $cls['id'], 'student_id' => $st['id']]) }}#analitik-siswa"
                                               class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-[#EAF4FF] hover:text-[#1769AA] transition">{{ $st['name'] }}</a>
                                        @endif
                                    @empty
                                        <span class="text-xs text-slate-400">Belum ada siswa terdaftar.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="md:col-span-2 xl:col-span-3 rs-card text-center text-sm text-slate-400 py-10">Belum ada kelas. Klik Buat Kelas untuk memulai.</div>
                    @endforelse
                </div>

                {{-- Assignments & Recent Submissions --}}
                <div class="grid lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-7 rs-card space-y-4">
                        <div>
                            <h2 class="rs-card-title">Tugas &amp; Tenggat</h2>
                            <p class="rs-card-desc">Diurutkan dari tenggat terdekat beserta progres pengumpulan.</p>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse ($assignments as $a)
                                @php
                                    $due = \Carbon\Carbon::parse($a['due_date']);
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
                                <li class="py-3.5 space-y-2.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $a['title'] }}</div>
                                            <div class="text-xs text-slate-500 truncate">
                                                {{ $a['type'] ?? 'Tugas' }} · KKM <span class="num">{{ $a['kkm'] }}</span> · {{ $a['class_name'] ?? ($classNameById[$a['class_id']] ?? '-') }}
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0 space-y-1">
                                            <div class="text-xs num text-slate-600">{{ $due->locale('id')->translatedFormat('d M Y') }}</div>
                                            <span class="rs-badge {{ $dueBadge }} {{ $daysLeft >= 0 ? 'num' : '' }}">{{ $dueText }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="rs-progress flex-1">
                                            <div class="rs-progress-bar" style="width: {{ $pct }}%;"></div>
                                        </div>
                                        <span class="text-xs num text-slate-600 shrink-0">{{ $a['submitted_count'] ?? 0 }}/{{ $a['total_students'] ?? 0 }} ({{ $pct }}%)</span>
                                    </div>
                                </li>
                            @empty
                                <li class="py-8 text-center text-sm text-slate-400">Belum ada tugas.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="lg:col-span-5 rs-card space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="rs-card-title">Pengumpulan Terbaru</h2>
                                <p class="rs-card-desc">Status pengumpulan tugas siswa.</p>
                            </div>
                            <button type="button" onclick="openModal('drawer-missing-subs')" class="text-xs font-semibold text-[#1769AA] hover:underline shrink-0">
                                Lihat Belum (<span class="num">{{ $submissionStats['missing'] ?? 0 }}</span>)
                            </button>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse (array_slice($submissions, 0, 8) as $sub)
                                <li class="py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $sub['student_name'] }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $sub['assignment_title'] }}</div>
                                    </div>
                                    <span class="rs-badge {{ $sub['status'] === 'Selesai' ? 'rs-badge-success' : 'rs-badge-warning' }}">{{ $sub['status'] }}</span>
                                </li>
                            @empty
                                <li class="py-8 text-center text-sm text-slate-400">Belum ada pengumpulan.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                {{-- Compact Grades Table --}}
                <div class="rs-card space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="rs-card-title">Buku Nilai</h2>
                            <p class="rs-card-desc">Nilai terbaru beserta status ketuntasan KKM.</p>
                        </div>
                        <span class="rs-badge rs-badge-neutral"><span class="num">{{ count($grades) }}</span> nilai</span>
                    </div>
                    <div class="overflow-x-auto -mx-5 sm:-mx-6">
                        <table class="rs-table w-full">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th>Penilaian</th>
                                    <th>Nilai</th>
                                    <th>Status KKM</th>
                                    <th>Umpan Balik</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($grades as $g)
                                    <tr>
                                        <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $g['student_name'] }}</td>
                                        <td>
                                            <div class="text-slate-800">{{ $g['assignment_title'] }}</div>
                                            <div class="text-xs text-slate-400">{{ $g['class_name'] }}</div>
                                        </td>
                                        <td class="num {{ $g['score'] >= $g['kkm'] ? 'text-[#047857]' : 'text-[#E11D48]' }}">{{ $g['score'] }}</td>
                                        <td>
                                            <span class="rs-badge {{ $g['score'] >= $g['kkm'] ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                                {{ $g['score'] >= $g['kkm'] ? 'Tuntas KKM' : 'Di Bawah KKM' }}
                                            </span>
                                        </td>
                                        <td class="max-w-[260px] truncate text-slate-500" title="{{ $g['feedback'] }}">{{ $g['feedback'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-slate-400 py-8">Belum ada nilai yang tercatat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- ============ 4. KEHADIRAN & CATATAN ============ --}}
            <section data-tab-panel="teacher" data-tab="monitoring" class="space-y-6 {{ $activeTab === 'monitoring' ? '' : 'hidden' }}">
                <div class="rs-card space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 class="rs-card-title">Smart Attendance</h2>
                                <span class="text-xs text-slate-400 italic">Diurutkan dari terbaru</span>
                            </div>
                            <p class="rs-card-desc">Rekam jejak kehadiran siswa di seluruh kelas.</p>
                        </div>
                        <button type="button" id="btn-input-nonacademic" onclick="openModal('modal-non-academic')" class="rs-btn rs-btn-primary rs-btn-sm">+ Catat Non-Akademik</button>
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
                            <tbody>
                                @forelse ($attendance as $att)
                                    <tr>
                                        <td class="num whitespace-nowrap text-slate-700">
                                            {{ \Carbon\Carbon::parse($att['date'])->locale('id')->translatedFormat('d M Y') . ' · ' . str_replace(':', '.', $att['time'] ?? '00:00') }}
                                        </td>
                                        <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $att['student_name'] }}</td>
                                        <td class="whitespace-nowrap text-slate-600">{{ $att['class_name'] }}</td>
                                        <td><span class="rs-badge {{ $attBadge($att['status']) }}">{{ $att['status'] }}</span></td>
                                        <td class="max-w-[280px] truncate text-slate-500" title="{{ $att['note'] ?? '' }}">{{ !empty($att['note']) ? $att['note'] : '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-slate-400 py-8">Belum ada data kehadiran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid lg:grid-cols-2 gap-5">
                    <div class="rs-card space-y-4">
                        <div>
                            <h2 class="rs-card-title">Partisipasi Kelas</h2>
                            <p class="rs-card-desc">Skor keaktifan siswa terbaru.</p>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse (array_slice($participation, 0, 8) as $p)
                                <li class="py-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $p['student_name'] }}</div>
                                        <div class="text-xs text-slate-500">{{ $p['class_name'] }}</div>
                                        @if (!empty($p['note']))
                                            <p class="text-xs text-slate-600 line-clamp-2 mt-0.5" title="{{ $p['note'] }}">{{ $p['note'] }}</p>
                                        @endif
                                    </div>
                                    <span class="num text-sm shrink-0 {{ $p['score'] >= $kkm ? 'text-[#047857]' : 'text-[#92400E]' }}">
                                        {{ $p['score'] }}<span class="text-slate-400">/100</span>
                                    </span>
                                </li>
                            @empty
                                <li class="py-8 text-center text-sm text-slate-400">Belum ada data partisipasi.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="rs-card space-y-4">
                        <div>
                            <h2 class="rs-card-title">Reflection Check-in</h2>
                            <p class="rs-card-desc">Suasana hati dan catatan refleksi siswa.</p>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse (array_slice($reflections, 0, 8) as $ref)
                                <li class="py-3 space-y-1">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-sm font-semibold text-slate-900 truncate">{{ $ref['student_name'] }}</span>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-xs text-slate-400">{{ $ref['time_human'] }}</span>
                                            <span class="rs-badge {{ $ref['mood'] === 'Butuh Bantuan' ? 'rs-badge-danger' : 'rs-badge-info' }}">{{ $ref['mood'] }}</span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 line-clamp-2" title="{{ $ref['note'] }}">{{ $ref['note'] }}</p>
                                </li>
                            @empty
                                <li class="py-8 text-center text-sm text-slate-400">Belum ada catatan refleksi.</li>
                            @endforelse
                        </ul>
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
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 sticky top-0 bg-white z-10">
            <div>
                <h2 id="drawer-missing-title" class="rs-card-title">Belum Mengumpulkan Tugas</h2>
                <p class="rs-card-desc"><span class="num">{{ $submissionStats['missing'] ?? 0 }}</span> pengumpulan menunggu tindak lanjut.</p>
            </div>
            <button type="button" onclick="closeModal('drawer-missing-subs')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 text-xl leading-none flex items-center justify-center" aria-label="Tutup panel">&times;</button>
        </div>
        <div class="p-5 flex-1">
            <ul class="divide-y divide-slate-100">
                @forelse ($submissionStats['missing_list'] ?? [] as $m)
                    @php
                        $mDue = !empty($m['due_date']) ? \Carbon\Carbon::parse($m['due_date'])->locale('id')->translatedFormat('d M Y') : '-';
                    @endphp
                    <li class="py-3 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $m['student_name'] }}</div>
                            <div class="text-xs text-slate-500 truncate">{{ $m['class_name'] }}</div>
                            <div class="text-xs text-slate-700 mt-1 truncate" title="{{ $m['assignment_title'] }}">{{ $m['assignment_title'] }}</div>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            <div class="text-[11px] num text-slate-500">{{ $mDue }}</div>
                            <span class="rs-badge {{ ($m['status'] ?? '') === 'Proses' ? 'rs-badge-warning' : 'rs-badge-danger' }}">
                                {{ $m['status'] ?? 'Belum Mulai' }}
                            </span>
                        </div>
                    </li>
                @empty
                    <li class="py-12 text-center space-y-2">
                        <span class="rs-badge rs-badge-success">Semua Tuntas</span>
                        <p class="text-sm text-slate-500">Seluruh siswa telah mengumpulkan semua tugas.</p>
                    </li>
                @endforelse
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
            <div class="grid grid-cols-3 gap-2">
                <select name="type" class="rs-input">
                    <option value="Tugas">Tugas</option>
                    <option value="Kuis">Kuis</option>
                    <option value="Praktikum">Praktikum</option>
                    <option value="Ujian">Ujian</option>
                </select>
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
    renderSemesterChart(
        'teacherSemesterChart',
        @json($semesterChart['labels'] ?? []),
        @json($semesterChart['ganjil'] ?? []),
        @json($semesterChart['genap'] ?? []),
        @json($semesterChart['kkm'] ?? $kkm)
    );
    @if ($selectedStudent)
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
</script>
@endpush
@endsection
