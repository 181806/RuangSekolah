@extends('layouts.app')

@section('title', 'Student Hub — RuangSekolah ' . ($school['name'] ?? 'SMK 1'))
@section('meta_description', 'Student Hub RuangSekolah: Smart Attendance, Smart Scheduler, pelacak progres tugas, statistik nilai, dan Reflection Check-in.')

@php
    $tab = in_array($activeTab, ['today', 'tasks', 'feedback'], true) ? $activeTab : 'today';
    $schoolName = $school['name'] ?? 'SMK 1';
    $kkm = (int) ($school['kkm_default'] ?? $subjectChart['kkm'] ?? 75);
    $today = \Carbon\Carbon::today();
    $todayStr = $today->format('Y-m-d');
    $studentName = $student['name'] ?? 'Siswa';
    $subtitle = !empty($studentSubtitle) ? $studentSubtitle : 'Student Hub · ' . $schoolName;

    $nameParts = preg_split('/\s+/', trim($studentName));
    $firstInitial = mb_substr($nameParts[0] ?? 'S', 0, 1);
    $secondInitial = isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : mb_substr($nameParts[0] ?? '', 1, 1);
    $initials = strtoupper($firstInitial . $secondInitial);

    $subjectPalette = [
        'Dasar Desain Grafis' => ['bg' => 'bg-[#EAF4FF]/70', 'border' => 'border-blue-200/80', 'badge' => 'bg-blue-100 text-[#1769AA]', 'hex' => '#1769AA'],
        'Matematika'          => ['bg' => 'bg-indigo-50/70', 'border' => 'border-indigo-200/80', 'badge' => 'bg-indigo-100 text-indigo-700', 'hex' => '#4F46E5'],
        'Bahasa Indonesia'    => ['bg' => 'bg-emerald-50/70', 'border' => 'border-emerald-200/80', 'badge' => 'bg-emerald-100 text-emerald-700', 'hex' => '#059669'],
        'Bahasa Inggris'      => ['bg' => 'bg-amber-50/70', 'border' => 'border-amber-200/80', 'badge' => 'bg-amber-100 text-amber-700', 'hex' => '#D97706'],
        'Informatika'         => ['bg' => 'bg-sky-50/70', 'border' => 'border-sky-200/80', 'badge' => 'bg-sky-100 text-sky-700', 'hex' => '#0284C7'],
    ];
    $defaultPal = ['bg' => 'bg-slate-50', 'border' => 'border-slate-200/80', 'badge' => 'bg-slate-100 text-slate-700', 'hex' => '#64748B'];
    $getPal = fn (?string $subj) => $subjectPalette[$subj ?? ''] ?? $defaultPal;

    $subjectList = array_values(array_unique(array_filter(
        array_map(fn ($c) => $c['subject'] ?? null, !empty($subjectCards) ? $subjectCards : $classes)
    )));
    if (empty($subjectList)) {
        $subjectList = array_keys($subjectPalette);
    }

    $totalClasses = count($classes);
    $checkedInIds = $checkedInTodayClassIds ?? [];
    $pendingCheckIn = isset($pendingCheckInClasses)
        ? array_values($pendingCheckInClasses)
        : array_values(array_filter($classes, fn ($c) => !in_array($c['id'], $checkedInIds, true)));

    $todayAttByClass = [];
    foreach ($attendance as $attRow) {
        if (($attRow['date'] ?? '') === $todayStr && !empty($attRow['class_id']) && !isset($todayAttByClass[$attRow['class_id']])) {
            $todayAttByClass[$attRow['class_id']] = [
                'status' => $attRow['status'] ?? 'Hadir',
                'time' => !empty($attRow['time']) ? str_replace(':', '.', substr((string) $attRow['time'], 0, 5)) : '',
            ];
        }
    }

    $defaultAttClass = $pendingCheckIn[0] ?? ($classes[0] ?? null);
    $defaultAttClassId = $defaultAttClass['id'] ?? '';
    $defaultAttRecord = $defaultAttClassId !== '' ? ($todayAttByClass[$defaultAttClassId] ?? null) : null;
    $allCheckedInToday = $totalClasses > 0 && count($pendingCheckIn) === 0;

    $attBadge = fn ($s) => match ($s) {
        'Hadir' => 'rs-badge-success',
        'Izin', 'Sakit' => 'rs-badge-warning',
        'Alpha' => 'rs-badge-danger',
        default => 'rs-badge-neutral',
    };

    $totalTasks = (int) ($metrics['total_tasks'] ?? 0);
    $completedTasks = (int) ($metrics['completed_tasks'] ?? 0);
    $taskPct = isset($metrics['task_percent'])
        ? max(0, min(100, (int) round((float) $metrics['task_percent'])))
        : ($totalTasks > 0 ? max(0, min(100, (int) round(($completedTasks / $totalTasks) * 100))) : 0);
    $attPct = max(0, min(100, (int) round((float) ($metrics['attendance_rate'] ?? 0))));
    $avgScore = $metrics['avg_score'] ?? 0;
    $avgPass = (float) $avgScore >= $kkm;

    $ringRadius = 36;
    $ringCirc = 226.2;
    $taskOffset = round($ringCirc * (1 - $taskPct / 100), 2);

    $actCompleted = (int) ($activityStats['completed'] ?? 0);
    $actTotal = (int) ($activityStats['total'] ?? 0);
    $actPct = max(0, min(100, (int) ($activityStats['percent'] ?? 0)));

    $firstIncompleteIdx = null;
    foreach ($activities as $idx => $actItem) {
        if (empty($actItem['completed'])) {
            $firstIncompleteIdx = $idx;
            break;
        }
    }
    $suggestedSlots = array_slice($priorityTasks ?? [], 0, 2);
    $reportsCount = count($reports);

    $tabTitles = [
        'today' => 'Halo, ' . $studentName,
        'tasks' => 'Tugas & Nilai',
        'feedback' => 'Masukan & Refleksi',
    ];

    $stages = [
        ['value' => 'Belum Mulai', 'label' => 'Belum'],
        ['value' => 'Dikerjakan', 'label' => 'Dikerjakan'],
        ['value' => 'Selesai', 'label' => 'Selesai'],
    ];

    $statusDotClass = fn (string $st) => match ($st) {
        'aman' => 'bg-emerald-500',
        'pantau' => 'bg-amber-500',
        'risiko' => 'bg-rose-500',
        default => 'bg-slate-400',
    };
    $statusLabel = fn (string $st) => match ($st) {
        'aman' => 'Tuntas',
        'pantau' => 'Pantau',
        'risiko' => 'Perlu Fokus',
        default => 'Belum dinilai',
    };
@endphp

@section('content')
<div class="rs-shell">
    {{-- Mobile Backdrop --}}
    <div id="rs-backdrop" class="rs-backdrop hidden lg:hidden" onclick="rsToggleSidebar(true)"></div>

    {{-- Left Sidebar --}}
    <aside id="rs-sidebar" class="rs-sidebar w-64 shrink-0" aria-label="Navigasi Student Hub">
        <div class="p-5 border-b border-slate-100">
            <a href="{{ route('landing') }}" class="inline-block">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
            </a>
            <div>
                <span class="inline-block mt-2.5 bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto" role="tablist">
            <a href="{{ route('student.dashboard', ['tab' => 'today']) }}"
               id="tab-today"
               role="tab"
               class="rs-nav-item !rounded-full"
               data-tab-btn="student"
               data-tab="today"
               data-tab-title="{{ $tabTitles['today'] }}"
               data-tab-desc="{{ $subtitle }}"
               aria-selected="{{ $tab === 'today' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('student','today',event)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                </svg>
                <span>Hari Ini</span>
            </a>

            <a href="{{ route('student.dashboard', ['tab' => 'tasks']) }}"
               id="tab-tasks"
               role="tab"
               class="rs-nav-item !rounded-full"
               data-tab-btn="student"
               data-tab="tasks"
               data-tab-title="{{ $tabTitles['tasks'] }}"
               data-tab-desc="{{ $subtitle }}"
               aria-selected="{{ $tab === 'tasks' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('student','tasks',event)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 11l3 3L22 4"/>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                <span>Tugas &amp; Nilai</span>
            </a>

            <a href="{{ route('student.dashboard', ['tab' => 'feedback']) }}"
               id="tab-feedback"
               role="tab"
               class="rs-nav-item !rounded-full"
               data-tab-btn="student"
               data-tab="feedback"
               data-tab-title="{{ $tabTitles['feedback'] }}"
               data-tab-desc="{{ $subtitle }}"
               aria-selected="{{ $tab === 'feedback' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('student','feedback',event)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                <span>Masukan &amp; Refleksi</span>
                @if ($reportsCount > 0)
                    <span class="rs-nav-count">{{ $reportsCount }}</span>
                @endif
            </a>
        </nav>

        {{-- Sidebar Footer --}}
        <div class="p-4 border-t border-slate-100 space-y-3">
            <div class="rounded-2xl bg-[#F7FAFC] border border-slate-200/80 p-3.5">
                <div class="rs-label">Kode Tautan Orang Tua</div>
                <div class="mt-1.5 flex items-center justify-between gap-2">
                    <code class="num font-mono text-sm text-slate-900 tracking-wide truncate">{{ $student['parent_link_code'] ?? '-' }}</code>
                    @if (!empty($student['parent_link_code']))
                        <button type="button"
                                onclick="copyText('{{ $student['parent_link_code'] }}', this)"
                                class="rs-btn rs-btn-outline rs-btn-sm !rounded-full shrink-0">Salin</button>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="rs-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $studentName }}</div>
                        <div class="text-xs text-slate-500">Student Hub</div>
                    </div>
                </div>
                <form action="{{ route('auth.logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" id="btn-logout" class="rs-btn rs-btn-ghost rs-btn-sm !rounded-full text-slate-600 hover:text-[#E11D48]">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Area --}}
    <div class="rs-main">
        {{-- Top Bar --}}
        <header class="rs-topbar">
            <div class="px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            onclick="rsToggleSidebar()"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 id="rs-topbar-title" class="rs-page-title truncate">{{ $tabTitles[$tab] }}</h1>
                        <p id="rs-topbar-desc" class="rs-card-desc truncate">{{ $subtitle }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <button type="button" id="btn-open-join" onclick="openModal('modal-join-class')" class="rs-btn rs-btn-outline rs-btn-sm !rounded-full">
                        + Gabung Kelas
                    </button>
                    <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200/90 px-3.5 py-1.5 text-xs font-medium text-slate-600 num">
                        <svg class="w-3.5 h-3.5 text-[#1769AA]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        {{ $todayLabel }}
                    </span>
                    <span class="rs-avatar" title="{{ $studentName }}">{{ $initials }}</span>
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main id="student-main-content" class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
            {{-- ============ TAB 1: HARI INI ============ --}}
            <section data-tab-panel="student" data-tab="today" class="{{ $tab === 'today' ? '' : 'hidden' }} space-y-5">
                {{-- Row 1: 3 Soft-Colored Summary Cards --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    {{-- 1. Smart Attendance --}}
                    <div class="rounded-3xl bg-[#EAF4FF]/65 border border-blue-200/80 rs-shadow-soft p-5 sm:p-6 flex flex-col justify-between gap-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="rs-card-title text-slate-900">Smart Attendance</h2>
                            <button type="button" onclick="openModal('modal-att-history')" class="text-xs font-semibold text-[#1769AA] hover:underline shrink-0">
                                Riwayat
                            </button>
                        </div>

                        @if ($totalClasses > 0)
                            <div class="space-y-3">
                                <div>
                                    <label for="att-class-select" class="sr-only">Pilih mata pelajaran untuk presensi</label>
                                    <select id="att-class-select" onchange="syncAttendanceClass(this.value)" class="rs-input !rounded-2xl bg-white/95 border-blue-200/80 text-sm font-medium text-slate-800">
                                        @foreach ($classes as $cls)
                                            @php $isChecked = in_array($cls['id'], $checkedInIds, true); @endphp
                                            <option value="{{ $cls['id'] }}" {{ $cls['id'] === $defaultAttClassId ? 'selected' : '' }}>
                                                {{ $cls['subject'] ?? $cls['name'] }} ({{ $cls['name'] }}){{ $isChecked ? ' (Sudah)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div id="att-status-wrap" class="flex items-center gap-2 flex-wrap">
                                    @if ($defaultAttRecord)
                                        @php $isPres = ($defaultAttRecord['status'] ?? 'Hadir') === 'Hadir'; @endphp
                                        <span class="rs-badge {{ $isPres ? 'rs-badge-success' : 'rs-badge-warning' }}">
                                            {{ $isPres ? 'Sudah Hadir' : $defaultAttRecord['status'] }}
                                        </span>
                                        @if (!empty($defaultAttRecord['time']))
                                            <span class="num text-xs text-slate-600">Pukul {{ $defaultAttRecord['time'] }}</span>
                                        @endif
                                    @else
                                        <span class="rs-badge rs-badge-warning">Belum Absen Hari Ini</span>
                                        <span class="num text-xs text-slate-600">{{ count($checkedInIds) }}/{{ $totalClasses }} mapel tercatat</span>
                                    @endif
                                </div>
                            </div>

                            <div class="space-y-2 pt-0.5">
                                <div id="att-action-row" class="flex items-center gap-2 {{ $defaultAttRecord ? 'hidden' : '' }}">
                                    <form action="{{ route('student.attendance.checkin') }}" method="POST" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="class_id" id="att-class-hadir" value="{{ $defaultAttClassId }}">
                                        <input type="hidden" name="status" value="Hadir">
                                        <button type="submit" class="rs-btn !rounded-full w-full justify-center bg-[#1769AA] hover:bg-[#12558C] text-white shadow-sm">
                                            Check-in Sekarang
                                        </button>
                                    </form>
                                    <form action="{{ route('student.attendance.checkin') }}" method="POST" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="class_id" id="att-class-izin" value="{{ $defaultAttClassId }}">
                                        <input type="hidden" name="status" value="Izin">
                                        <input type="hidden" name="note" value="Izin berhalangan hadir.">
                                        <button type="submit" class="rs-btn !rounded-full bg-white/85 hover:bg-white border border-blue-200/80 text-slate-700 text-xs sm:text-sm px-3.5">
                                            Izin
                                        </button>
                                    </form>
                                </div>
                                <div id="att-done-note" class="{{ $defaultAttRecord ? 'flex' : 'hidden' }} items-center justify-between gap-2 rounded-2xl bg-white/75 border border-emerald-200/80 px-3.5 py-2 text-xs text-emerald-800 font-medium">
                                    <span id="att-done-text">
                                        {{ $allCheckedInToday ? 'Semua mata pelajaran hari ini sudah tercatat.' : 'Presensi mata pelajaran ini sudah tercatat.' }}
                                    </span>
                                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 inline-flex items-center justify-center shrink-0 font-bold" aria-hidden="true">&#10003;</span>
                                </div>
                            </div>
                        @else
                            <div class="py-2 space-y-1.5">
                                <p class="text-sm font-medium text-slate-700">Belum ada kelas aktif.</p>
                                <p class="text-xs text-slate-500">Gabung ke kelasmu dulu untuk mulai presensi harian.</p>
                            </div>
                            <div>
                                <button type="button" onclick="openModal('modal-join-class')" class="rs-btn rs-btn-primary rs-btn-sm !rounded-full">
                                    + Gabung Kelas
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- 2. Progress Belajar --}}
                    <div class="rounded-3xl bg-emerald-50/60 border border-emerald-200/80 rs-shadow-soft p-5 sm:p-6 flex flex-col justify-between gap-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="rs-card-title text-slate-900">Progress Belajar</h2>
                            <span class="rs-badge {{ $avgPass ? 'rs-badge-success' : 'rs-badge-warning' }} num">
                                Rata-rata {{ $avgScore }}
                            </span>
                        </div>

                        <div class="flex items-center gap-5 py-1">
                            <div class="relative w-[88px] h-[88px] shrink-0">
                                <svg class="w-[88px] h-[88px] -rotate-90" viewBox="0 0 88 88" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="rs-progress-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#8DD6B0"/>
                                            <stop offset="100%" stop-color="#1769AA"/>
                                        </linearGradient>
                                    </defs>
                                    <circle cx="44" cy="44" r="{{ $ringRadius }}" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="8"/>
                                    <circle cx="44" cy="44" r="{{ $ringRadius }}" fill="none" stroke="url(#rs-progress-grad)" stroke-width="8" stroke-linecap="round"
                                            stroke-dasharray="{{ $ringCirc }}" stroke-dashoffset="{{ $taskOffset }}"/>
                                </svg>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <span class="num text-xl font-bold text-slate-900">{{ $taskPct }}%</span>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2 min-w-0">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 border border-blue-200/70 text-[#1769AA] px-3 py-1.5 text-xs font-semibold num w-fit">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#1769AA]" aria-hidden="true"></span>
                                    {{ $completedTasks }}/{{ $totalTasks }} Tugas Selesai
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 border border-emerald-200/80 text-[#047857] px-3 py-1.5 text-xs font-semibold num w-fit">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#059669]" aria-hidden="true"></span>
                                    {{ $attPct }}% Hadir
                                </span>
                            </div>
                        </div>

                        <div class="text-xs text-slate-600">
                            Capaian gabungan di <span class="num font-semibold text-slate-800">{{ $totalClasses }}</span> mata pelajaran aktif.
                        </div>
                    </div>

                    {{-- 3. Rekomendasi Belajar --}}
                    <div class="rounded-3xl bg-amber-50/75 border border-[#F7C95C] rs-shadow-soft p-5 sm:p-6 flex flex-col justify-between gap-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <svg class="w-4 h-4 text-[#92400E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z"/>
                                </svg>
                                <h2 class="rs-card-title text-slate-900 truncate">Rekomendasi Belajar</h2>
                            </div>
                            @if (!empty($recommendedTask['priority']))
                                <span class="rs-badge {{ $recommendedTask['priority'] === 'Tinggi' ? 'rs-badge-danger' : 'rs-badge-warning' }} shrink-0">
                                    {{ $recommendedTask['priority'] }}
                                </span>
                            @endif
                        </div>

                        @if ($recommendedTask)
                            @php
                                $recSubject = $recommendedTask['subject'] ?? '';
                                $recPal = $getPal($recSubject);
                            @endphp
                            <div class="space-y-1.5">
                                @if ($recSubject !== '')
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $recPal['badge'] }}">
                                        {{ $recSubject }}
                                    </span>
                                @endif
                                <h3 class="text-base font-bold text-slate-900 leading-snug line-clamp-1" title="{{ $recommendedTask['title'] }}">
                                    {{ $recommendedTask['title'] }}
                                </h3>
                                @if (!empty($recommendedTask['reason']))
                                    <p class="text-sm text-slate-700 line-clamp-2" title="{{ $recommendedTask['reason'] }}">
                                        {{ $recommendedTask['reason'] }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                <span class="num text-xs font-semibold text-[#92400E] truncate">
                                    {{ $recommendedTask['slot'] ?? 'Hari ini' }}
                                </span>
                                <button type="button"
                                        data-title="{{ $recommendedTask['title'] }}"
                                        data-slot="{{ $recommendedTask['slot'] ?? '' }}"
                                        data-subject="{{ $recSubject }}"
                                        onclick="openScheduleModal(this.dataset.title, this.dataset.slot, 'Belajar Mandiri', this.dataset.subject)"
                                        class="inline-flex items-center justify-center rounded-full bg-[#1769AA] hover:bg-[#12558C] text-white px-4 py-1.5 text-xs font-semibold transition shrink-0 shadow-sm">
                                    Jadwalkan
                                </button>
                            </div>
                        @else
                            <div class="py-2 space-y-1">
                                <p class="text-sm font-medium text-slate-800">Belum ada rekomendasi khusus.</p>
                                <p class="text-xs text-slate-600">Semua prioritas belajarmu sudah rapi untuk hari ini.</p>
                            </div>
                            <div>
                                <button type="button"
                                        onclick="openScheduleModal('', '', 'Belajar Mandiri', '')"
                                        class="inline-flex items-center justify-center rounded-full bg-white/90 hover:bg-white border border-[#F7C95C] text-[#92400E] px-4 py-1.5 text-xs font-semibold transition">
                                    + Atur Sendiri
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Row 2: Strip 5 Mata Pelajaran Saya --}}
                @if (!empty($subjectCards))
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2 px-0.5">
                            <h2 class="rs-card-title text-slate-900">Mata Pelajaran Saya</h2>
                            <span class="text-xs text-slate-500">Klik kartu untuk melihat tugas terkait</span>
                        </div>
                        <div class="flex lg:grid lg:grid-cols-5 gap-3.5 overflow-x-auto rs-no-scrollbar pb-1">
                            @foreach ($subjectCards as $sc)
                                @php
                                    $scSubj = $sc['subject'] ?? 'Umum';
                                    $pal = $getPal($scSubj);
                                    $scStatus = $sc['status'] ?? 'netral';
                                    $scPending = (int) ($sc['pending_tasks'] ?? 0);
                                @endphp
                                <button type="button"
                                        data-jump-subject="{{ $scSubj }}"
                                        onclick="jumpToSubjectTasks(this.dataset.jumpSubject)"
                                        style="border-top: 3px solid {{ $pal['hex'] }}"
                                        class="group text-left rounded-2xl min-w-[200px] lg:min-w-0 {{ $pal['bg'] }} border {{ $pal['border'] }} rs-shadow-soft p-4 flex flex-col justify-between gap-3 transition hover:-translate-y-0.5 hover:shadow-md cursor-pointer">
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="text-sm font-bold text-slate-900 leading-snug line-clamp-1 group-hover:text-[#1769AA] transition" title="{{ $scSubj }}">
                                            {{ $scSubj }}
                                        </div>
                                        <div class="text-xs text-slate-600 truncate" title="{{ $sc['teacher_name'] ?? '' }}">
                                            {{ $sc['teacher_short'] ?? 'Guru' }}
                                        </div>
                                    </div>

                                    <div class="flex items-end justify-between gap-2 pt-1">
                                        <div>
                                            <div class="text-[11px] text-slate-500 font-medium">Rata-rata</div>
                                            <div class="num text-2xl font-bold text-slate-900 leading-none mt-0.5">
                                                {{ $sc['avg_score'] !== null ? $sc['avg_score'] : '—' }}
                                            </div>
                                        </div>
                                        <div class="text-right space-y-1">
                                            <div class="inline-flex items-center gap-1.5 rounded-full bg-white/85 border border-slate-200/70 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                <span class="w-2 h-2 rounded-full {{ $statusDotClass($scStatus) }}" aria-hidden="true"></span>
                                                {{ $statusLabel($scStatus) }}
                                            </div>
                                            <div class="text-[11px] text-slate-600 num">
                                                {{ $scPending }} tugas aktif
                                            </div>
                                        </div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Row 3: Asymmetric 8/4 Grid --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Left (8/12): Smart Scheduler --}}
                    <div class="lg:col-span-8 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="rs-card-title text-slate-900">Smart Scheduler</h2>
                                <p class="rs-card-desc">Atur blok waktu belajarmu agar tetap fokus sepanjang hari.</p>
                            </div>
                            <button type="button" onclick="openScheduleModal()" class="rs-btn rs-btn-primary rs-btn-sm !rounded-full shrink-0">
                                + Tambah Blok Belajar
                            </button>
                        </div>

                        {{-- Filter Pills --}}
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter kategori jadwal">
                            <button type="button" data-sched-filter="all" onclick="filterScheduler('all')"
                                    class="rs-sched-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-[#EAF4FF] text-[#1769AA] border border-[#BFDBFE]">
                                Semua
                            </button>
                            <button type="button" data-sched-filter="akademik" onclick="filterScheduler('akademik')"
                                    class="rs-sched-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                                Akademik
                            </button>
                            <button type="button" data-sched-filter="mandiri" onclick="filterScheduler('mandiri')"
                                    class="rs-sched-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                                Mandiri
                            </button>
                        </div>

                        {{-- Vertical Timeline --}}
                        @if (count($activities) > 0)
                            <div id="sched-list" class="space-y-3">
                                @foreach ($activities as $idx => $act)
                                    @php
                                        $isDone = !empty($act['completed']);
                                        $isNext = !$isDone && $idx === $firstIncompleteIdx;
                                        $catRaw = (string) ($act['category'] ?? '');
                                        $isAkademik = preg_match('/belajar|review|akademik|tugas|tinjau/i', $catRaw) === 1;
                                        $schedCat = $isAkademik ? 'akademik' : 'mandiri';
                                        $actSubject = trim((string) ($act['subject'] ?? ''));
                                        $actPal = $getPal($actSubject);
                                        $leftAccentHex = $isDone ? '#10B981' : $actPal['hex'];
                                        $rowBg = $isDone ? 'bg-slate-50/80' : ($isNext ? 'bg-[#FFFBEB]/40' : 'bg-white');
                                    @endphp
                                    <div data-sched-item data-sched-cat="{{ $schedCat }}"
                                         style="border-left: 4px solid {{ $leftAccentHex }}"
                                         class="rounded-2xl border border-slate-200/80 {{ $rowBg }} p-3.5 sm:px-4 flex items-center justify-between gap-3 transition">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <form action="{{ route('student.scheduler.toggle', $act['id']) }}" method="POST" class="shrink-0">
                                                @csrf
                                                <button type="submit"
                                                        aria-label="{{ $isDone ? 'Tandai belum selesai' : 'Tandai selesai' }}: {{ $act['title'] }}"
                                                        class="w-6 h-6 rounded-full border-2 flex items-center justify-center text-xs font-bold transition {{ $isDone ? 'bg-[#047857] border-[#047857] text-white' : ($isNext ? 'bg-white border-[#F7C95C] text-transparent hover:bg-[#FFFBEB]' : 'bg-white border-slate-300 text-transparent hover:border-[#1769AA]') }}">
                                                    &#10003;
                                                </button>
                                            </form>
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                    <span class="num font-semibold {{ $isNext ? 'text-[#92400E]' : 'text-slate-600' }}">{{ $act['time_slot'] }}</span>
                                                    @if ($actSubject !== '')
                                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $actPal['badge'] }}">
                                                            {{ $actSubject }}
                                                        </span>
                                                    @endif
                                                    <span class="text-slate-300">&middot;</span>
                                                    <span class="text-slate-500">{{ $act['category'] }}</span>
                                                </div>
                                                <div class="text-sm font-semibold mt-1 truncate {{ $isDone ? 'line-through text-slate-400' : 'text-slate-900' }}" title="{{ $act['title'] }}">
                                                    {{ $act['title'] }}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="shrink-0">
                                            @if ($isDone)
                                                <span class="rs-badge rs-badge-success">Selesai</span>
                                            @elseif ($isNext)
                                                <span class="rs-badge rs-badge-warning">Berikutnya</span>
                                            @else
                                                <span class="rs-badge rs-badge-neutral">Terjadwal</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <p id="sched-empty-filter" class="hidden text-sm text-slate-400 text-center py-4">
                                Tidak ada blok belajar pada kategori ini.
                            </p>
                        @else
                            <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center space-y-2.5">
                                <p class="text-sm text-slate-500">Belum ada blok belajar terjadwal hari ini.</p>
                                <button type="button" onclick="openScheduleModal()" class="rs-btn rs-btn-primary rs-btn-sm !rounded-full">
                                    + Tambah Blok Pertama
                                </button>
                            </div>
                        @endif

                        {{-- Suggested Priority Tasks (up to 2) --}}
                        @if (count($suggestedSlots) > 0)
                            <div class="pt-4 border-t border-slate-100 space-y-2.5">
                                <div class="rs-label">Saran Prioritas</div>
                                <div class="space-y-2">
                                    @foreach ($suggestedSlots as $pt)
                                        @php
                                            $ptSubject = $pt['subject'] ?? '';
                                            $ptPrio = $pt['priority'] ?? 'Sedang';
                                            $ptBadge = match ($ptPrio) {
                                                'Tinggi' => 'rs-badge-danger',
                                                'Sedang' => 'rs-badge-warning',
                                                default => 'rs-badge-info',
                                            };
                                        @endphp
                                        <div class="rounded-2xl border border-dashed border-[#BFDBFE] bg-[#EAF4FF]/35 px-3.5 py-2.5 flex items-center justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="rs-badge {{ $ptBadge }} text-[10px]">Prioritas {{ $ptPrio }}</span>
                                                    @if (!empty($pt['saw_label']))
                                                        <span class="rounded-full bg-white border border-blue-200 px-2 py-0.5 text-[10px] font-semibold text-[#1769AA] num">{{ $pt['saw_label'] }}</span>
                                                    @endif
                                                    <span class="num text-xs text-slate-500 truncate">{{ $pt['slot'] ?? 'Fleksibel' }}</span>
                                                </div>
                                                <div class="text-sm font-semibold text-slate-900 mt-0.5 truncate" title="{{ $pt['title'] }}">{{ $pt['title'] }}</div>
                                                @if (!empty($pt['reason']))
                                                    <div class="text-xs text-slate-500 truncate" title="{{ $pt['reason'] }}">{{ $pt['reason'] }}</div>
                                                @endif
                                            </div>
                                            <button type="button"
                                                    data-title="{{ $pt['title'] }}"
                                                    data-slot="{{ $pt['slot'] ?? '' }}"
                                                    data-subject="{{ $ptSubject }}"
                                                    onclick="openScheduleModal(this.dataset.title, this.dataset.slot, 'Belajar Mandiri', this.dataset.subject)"
                                                    class="rs-btn rs-btn-outline rs-btn-sm !rounded-full bg-white shrink-0">
                                                + Tambah
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Right (4/12): Aktivitas Pribadi --}}
                    <div class="lg:col-span-4 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="rs-card-title text-slate-900">Aktivitas Pribadi</h2>
                            <span class="num text-xs font-semibold text-[#047857]">{{ $actCompleted }}/{{ $actTotal }} selesai</span>
                        </div>

                        <div class="rs-progress h-2" role="progressbar" aria-valuenow="{{ $actPct }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="rs-progress-bar bg-[#8DD6B0]" style="width: {{ $actPct }}%; background-color: #8DD6B0;"></div>
                        </div>

                        @if (count($activities) > 0)
                            <div class="space-y-2">
                                @foreach ($activities as $act)
                                    @php $done = !empty($act['completed']); @endphp
                                    <form action="{{ route('student.scheduler.toggle', $act['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full text-left rounded-2xl border border-slate-200/70 px-3 py-2.5 flex items-center gap-3 group transition {{ $done ? 'bg-slate-50/80' : 'bg-white hover:bg-slate-50' }}">
                                            <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 text-[11px] font-bold border transition {{ $done ? 'bg-[#047857] border-[#047857] text-white' : 'bg-white border-slate-300 text-transparent group-hover:border-[#1769AA]' }}" aria-hidden="true">&#10003;</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-medium truncate {{ $done ? 'line-through text-slate-400' : 'text-slate-800 group-hover:text-slate-950' }}">{{ $act['title'] }}</span>
                                                <span class="block num text-[11px] text-slate-400 truncate">{{ $act['time_slot'] }}</span>
                                            </span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-400 py-2">Belum ada aktivitas. Tambah cepat di bawah ini.</p>
                        @endif

                        {{-- Quick-Add Form --}}
                        <form action="{{ route('student.scheduler.activity') }}" method="POST" class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            @csrf
                            <input type="text" name="title" required placeholder="Tambah aktivitas cepat..." aria-label="Tambah aktivitas cepat" class="rs-input !rounded-2xl flex-1 text-sm">
                            <input type="hidden" name="time_slot" value="Hari Ini • 19:00 - 19:30">
                            <input type="hidden" name="category" value="Aktivitas Pribadi">
                            <input type="hidden" name="subject" value="Umum">
                            <button type="submit" aria-label="Simpan aktivitas cepat" class="rs-btn rs-btn-primary !rounded-full w-10 h-10 p-0 shrink-0 font-bold text-base">+</button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- ============ TAB 2: TUGAS & NILAI ============ --}}
            <section data-tab-panel="student" data-tab="tasks" class="{{ $tab === 'tasks' ? '' : 'hidden' }} space-y-5">
                {{-- Filter Bar --}}
                <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter mata pelajaran">
                        <button type="button" data-task-subj-filter="all" onclick="setTaskSubjectFilter('all')"
                                class="rs-task-subj-pill rounded-full px-3.5 py-1.5 text-xs font-semibold transition bg-[#1769AA] text-white border border-[#1769AA]">
                            Semua Mapel
                        </button>
                        @foreach ($subjectList as $subj)
                            <button type="button" data-task-subj-filter="{{ $subj }}" onclick="setTaskSubjectFilter(this.dataset.taskSubjFilter)"
                                    class="rs-task-subj-pill rounded-full px-3.5 py-1.5 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                                {{ $subj }}
                            </button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100" role="group" aria-label="Filter status tugas">
                        <span class="text-xs font-medium text-slate-500 mr-1">Status:</span>
                        <button type="button" data-task-filter="all" onclick="setTaskStatusFilter('all')"
                                class="rs-task-pill rounded-full px-3 py-1 text-xs font-semibold transition bg-[#EAF4FF] text-[#1769AA] border border-[#BFDBFE]">
                            Semua
                        </button>
                        <button type="button" data-task-filter="Belum Mulai" onclick="setTaskStatusFilter('Belum Mulai')"
                                class="rs-task-pill rounded-full px-3 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                            Belum
                        </button>
                        <button type="button" data-task-filter="Dikerjakan" onclick="setTaskStatusFilter('Dikerjakan')"
                                class="rs-task-pill rounded-full px-3 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                            Dikerjakan
                        </button>
                        <button type="button" data-task-filter="Selesai" onclick="setTaskStatusFilter('Selesai')"
                                class="rs-task-pill rounded-full px-3 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                            Selesai
                        </button>
                    </div>
                </div>

                {{-- Pelacak Progres Tugas 3-Tahap --}}
                <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="rs-card-title text-slate-900">Pelacak Progres Tugas</h2>
                            <p class="rs-card-desc">Diurutkan dari tenggat waktu terdekat.</p>
                        </div>
                        <span class="rs-badge rs-badge-info num">{{ $completedTasks }}/{{ $totalTasks }} selesai</span>
                    </div>

                    @if (count($assignments) > 0)
                        <div id="task-list" class="space-y-3">
                            @foreach ($assignments as $a)
                                @php
                                    $status = $a['progress_status'] ?? 'Belum Mulai';
                                    $done = $status === 'Selesai';
                                    $aSubj = $a['subject'] ?? 'Umum';
                                    $aPal = $getPal($aSubj);
                                    $daysLeft = null;
                                    try {
                                        $daysLeft = $today->diffInDays(\Carbon\Carbon::parse($a['due_date'])->startOfDay(), false);
                                    } catch (\Throwable $e) {
                                    }
                                    $overdue = !$done && $daysLeft !== null && $daysLeft < 0;
                                    $dueSoon = !$done && $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 3;
                                    $dueBadgeClass = $overdue ? 'rs-badge-danger' : ($dueSoon ? 'rs-badge-warning' : 'rs-badge-neutral');
                                    $itemKkm = (int) ($a['kkm'] ?? $kkm);
                                    $hasGrade = !empty($a['grade']) && isset($a['grade']['score']);
                                    $gradePass = $hasGrade && (float) $a['grade']['score'] >= $itemKkm;
                                @endphp
                                <div data-task-row data-task-status="{{ $status }}" data-task-subject="{{ $aSubj }}"
                                     class="rounded-2xl border border-slate-200/70 bg-white hover:bg-slate-50/50 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 transition">
                                    <div class="min-w-0 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $aPal['badge'] }}">
                                                {{ $aSubj }}
                                            </span>
                                            <span class="rs-badge rs-badge-neutral text-[11px]">{{ $a['type'] ?? 'Tugas' }}</span>
                                            @if ($hasGrade)
                                                <span class="rs-badge num {{ $gradePass ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                                    Nilai {{ $a['grade']['score'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="text-sm sm:text-[15px] font-semibold text-slate-900">{{ $a['title'] }}</h3>
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                            @if (!empty($a['teacher_name']))
                                                <span class="font-medium text-slate-600">{{ $a['teacher_name'] }}</span>
                                                <span class="text-slate-300">&middot;</span>
                                            @endif
                                            @if (!empty($a['due_date']))
                                                <span class="rs-badge {{ $dueBadgeClass }} num">
                                                    @if ($overdue)
                                                        Lewat {{ abs((int) $daysLeft) }} hari ({{ $a['due_date'] }})
                                                    @elseif ($daysLeft === 0)
                                                        Hari ini ({{ $a['due_date'] }})
                                                    @elseif ($dueSoon)
                                                        {{ (int) $daysLeft }} hari lagi ({{ $a['due_date'] }})
                                                    @else
                                                        Tenggat {{ $a['due_date'] }}
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 3-Stage Segmented Control --}}
                                    <form action="{{ route('student.assignments.progress', $a['id']) }}" method="POST"
                                          class="inline-flex items-center rounded-full bg-slate-100 p-1 gap-1 shrink-0 self-start lg:self-center">
                                        @csrf
                                        <input type="hidden" name="note" value="{{ $a['submission']['note'] ?? '' }}">
                                        @foreach ($stages as $st)
                                            @php
                                                $active = $status === $st['value'];
                                                $btnClass = $active
                                                    ? ($st['value'] === 'Selesai'
                                                        ? 'bg-[#047857] text-white shadow-sm'
                                                        : ($st['value'] === 'Dikerjakan'
                                                            ? 'bg-[#1769AA] text-white shadow-sm'
                                                            : 'bg-white text-slate-900 shadow-sm'))
                                                    : 'text-slate-600 hover:text-slate-900';
                                            @endphp
                                            <button type="submit" name="status" value="{{ $st['value'] }}"
                                                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap {{ $btnClass }}">
                                                {{ $st['label'] }}
                                            </button>
                                        @endforeach
                                    </form>
                                </div>
                            @endforeach
                        </div>
                        <p id="task-empty-filter" class="hidden text-sm text-slate-400 text-center py-6">
                            Tidak ada tugas yang sesuai dengan filter.
                        </p>
                    @else
                        <p class="text-sm text-slate-400 py-4">Belum ada tugas yang tersedia.</p>
                    @endif
                </div>

                {{-- Statistik & Riwayat Nilai --}}
                <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="rs-card-title text-slate-900">Statistik &amp; Riwayat Nilai (vs KKM {{ $kkm }})</h2>
                            <p class="rs-card-desc">Perbandingan rata-rata nilai di setiap mata pelajaran terhadap batas KKM.</p>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <div class="rs-label">Rata-rata</div>
                                <div class="rs-stat-value num text-2xl sm:text-3xl {{ $avgPass ? 'text-[#1769AA]' : 'text-[#92400E]' }}">{{ $avgScore }}</div>
                            </div>
                            <span class="rs-badge {{ $avgPass ? 'rs-badge-success' : 'rs-badge-warning' }}">
                                {{ $avgPass ? 'Tuntas KKM' : 'Perlu Perbaikan' }}
                            </span>
                        </div>
                    </div>

                    <div class="h-64 w-full">
                        <canvas id="studentSubjectChart"></canvas>
                    </div>

                    <div class="overflow-x-auto pt-3 border-t border-slate-100">
                        @if (count($grades) > 0)
                            <table class="rs-table w-full text-left">
                                <thead>
                                    <tr>
                                        <th class="rounded-tl-2xl">Tugas</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Nilai</th>
                                        <th>Status</th>
                                        <th class="rounded-tr-2xl">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($grades as $g)
                                        @php
                                            $gKkm = (int) ($g['kkm'] ?? $kkm);
                                            $gPass = (float) ($g['score'] ?? 0) >= $gKkm;
                                            $gSubj = $g['subject'] ?? 'Umum';
                                            $gPal = $getPal($gSubj);
                                        @endphp
                                        <tr data-grade-row data-grade-subject="{{ $gSubj }}">
                                            <td class="font-medium text-slate-900">{{ $g['assignment_title'] }}</td>
                                            <td>
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $gPal['badge'] }}">
                                                    {{ $gSubj }}
                                                </span>
                                            </td>
                                            <td class="num text-slate-900">{{ $g['score'] }}</td>
                                            <td>
                                                <span class="rs-badge {{ $gPass ? 'rs-badge-success' : 'rs-badge-warning' }}">
                                                    {{ $gPass ? 'Tuntas' : 'Perlu Perbaikan' }}
                                                </span>
                                            </td>
                                            <td class="num text-xs text-slate-500 whitespace-nowrap">{{ $g['graded_at'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p id="grade-empty-filter" class="hidden text-sm text-slate-400 text-center py-4">
                                Belum ada nilai untuk mata pelajaran ini.
                            </p>
                        @else
                            <p class="text-sm text-slate-400 py-3">Belum ada riwayat nilai yang tercatat.</p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ============ TAB 3: MASUKAN & REFLEKSI ============ --}}
            <section data-tab-panel="student" data-tab="feedback" class="{{ $tab === 'feedback' ? '' : 'hidden' }} space-y-5">
                {{-- Laporan Analisis Guru (Lintas 5 Mapel) --}}
                <div class="rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="rs-card-title text-slate-900">Laporan Analisis Guru (Lintas 5 Mapel)</h2>
                            <p class="rs-card-desc">Evaluasi belajar terbaru yang dibagikan untukmu.</p>
                        </div>
                        <span class="rs-badge rs-badge-info num shrink-0">{{ $reportsCount }} laporan</span>
                    </div>

                    @if ($reportsCount > 0)
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter mata pelajaran laporan">
                            <button type="button" data-rep-subj-filter="all" onclick="setReportSubjectFilter('all')"
                                    class="rs-rep-subj-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-[#1769AA] text-white border border-[#1769AA]">
                                Semua Mapel
                            </button>
                            @foreach ($subjectList as $subj)
                                <button type="button" data-rep-subj-filter="{{ $subj }}" onclick="setReportSubjectFilter(this.dataset.repSubjFilter)"
                                        class="rs-rep-subj-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70">
                                    {{ $subj }}
                                </button>
                            @endforeach
                        </div>

                        <div id="report-list" class="space-y-3">
                            @foreach ($reports as $repIdx => $rep)
                                @php
                                    $approved = ($rep['status'] ?? '') === 'approved';
                                    $msg = (string) ($rep['message'] ?? '');
                                    $isLong = mb_strlen($msg) > 160;
                                    $repSubj = $rep['subject'] ?? 'Umum';
                                    $repPal = $getPal($repSubj);
                                @endphp
                                <article data-report-row data-report-subject="{{ $repSubj }}"
                                         class="rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $repPal['badge'] }}">
                                                {{ $repSubj }}
                                            </span>
                                            <span class="text-xs font-medium text-slate-600">{{ $rep['teacher_name'] ?? 'Guru' }}</span>
                                            @if (!empty($rep['time_human']))
                                                <span class="text-slate-300">&middot;</span>
                                                <span class="num text-xs text-slate-400">{{ $rep['time_human'] }}</span>
                                            @endif
                                        </div>
                                        @php $isVerifiedRep = in_array($rep['status'] ?? '', ['approved', 'adjusted'], true); @endphp
                                        <span class="rs-badge rounded-full {{ $isVerifiedRep ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                            {{ ($rep['status'] ?? '') === 'adjusted' ? 'Terverifikasi Guru (Disesuaikan)' : ($isVerifiedRep ? 'Terverifikasi Guru' : 'Belum Diverifikasi Guru') }}
                                        </span>
                                    </div>

                                    <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ $rep['title'] }}</h3>

                                    @if ($msg !== '')
                                        <div>
                                            <p id="rep-msg-{{ $repIdx }}" class="text-sm text-slate-600 leading-relaxed line-clamp-3">{{ $msg }}</p>
                                            @if ($isLong)
                                                <button type="button" onclick="toggleReportMessage('rep-msg-{{ $repIdx }}', this)"
                                                        class="mt-1 text-xs font-semibold text-[#1769AA] hover:underline">
                                                    Baca selengkapnya
                                                </button>
                                            @endif
                                        </div>
                                    @endif

                                    @if (!empty($rep['action_steps']))
                                        <div class="p-3.5 rounded-2xl bg-[#EAF4FF]/70 border border-[#BFDBFE]/60 text-sm">
                                            <div class="rs-label text-[#1769AA] font-semibold">Langkah Belajar</div>
                                            <div class="text-slate-700 mt-0.5">{{ $rep['action_steps'] }}</div>
                                        </div>
                                    @endif

                                    @if (!empty($rep['teacher_note']))
                                        <div class="text-sm text-slate-600 border-l-2 border-[#8DD6B0] pl-3">
                                            <span class="font-semibold text-slate-800">Catatan Guru:</span> {{ $rep['teacher_note'] }}
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                        <p id="report-empty-filter" class="hidden text-sm text-slate-400 text-center py-4">
                            Belum ada laporan analisis untuk mata pelajaran ini.
                        </p>
                    @else
                        <p class="text-sm text-slate-400 py-3">Belum ada masukan atau laporan analisis dari guru.</p>
                    @endif
                </div>

                {{-- Reflection Check-in + History --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Left (6/12): Form --}}
                    <div class="lg:col-span-6 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                        <div>
                            <h2 class="rs-card-title text-slate-900">Reflection Check-in</h2>
                            <p class="rs-card-desc">Ceritakan perasaan dan tingkat pemahamanmu hari ini.</p>
                        </div>

                        <form action="{{ route('student.reflection.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <div class="space-y-1.5">
                                <label for="ref-class" class="rs-label block">Pilih Mata Pelajaran</label>
                                <select id="ref-class" name="class_id" required class="rs-input !rounded-2xl">
                                    @forelse ($classes as $cls)
                                        <option value="{{ $cls['id'] }}">{{ $cls['subject'] ?? $cls['name'] }} ({{ $cls['name'] }})</option>
                                    @empty
                                        <option value="" disabled selected>Belum ada kelas</option>
                                    @endforelse
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <span class="rs-label block">Perasaan Belajar</span>
                                <input type="hidden" name="mood" id="ref-mood" value="Biasa Saja">
                                <div class="grid grid-cols-3 gap-2" role="group" aria-label="Pilih perasaan belajar">
                                    @foreach (['Semangat', 'Biasa Saja', 'Butuh Bantuan'] as $moodOpt)
                                        @php $isDefaultMood = $moodOpt === 'Biasa Saja'; @endphp
                                        <button type="button"
                                                data-mood-btn="{{ $moodOpt }}"
                                                onclick="selectMood(this.dataset.moodBtn)"
                                                class="rs-mood-chip rounded-full px-3 py-2 text-xs font-semibold border transition {{ $isDefaultMood ? 'bg-[#EAF4FF] border-[#1769AA] text-[#1769AA]' : 'bg-[#F7FAFC] border-slate-200 text-slate-600 hover:border-slate-300' }}">
                                            {{ $moodOpt }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <span class="rs-label block">Tingkat Pemahaman (1–5)</span>
                                <input type="hidden" name="understanding" id="ref-understanding" value="4">
                                <div class="grid grid-cols-5 gap-2" role="group" aria-label="Pilih tingkat pemahaman">
                                    @for ($u = 1; $u <= 5; $u++)
                                        @php $isDefaultU = $u === 4; @endphp
                                        <button type="button"
                                                data-understanding-btn="{{ $u }}"
                                                onclick="selectUnderstanding({{ $u }})"
                                                class="rs-und-pill num rounded-full py-2 text-sm font-semibold border transition {{ $isDefaultU ? 'bg-[#1769AA] border-[#1769AA] text-white' : 'bg-[#F7FAFC] border-slate-200 text-slate-600 hover:border-slate-300' }}">
                                            {{ $u }}
                                        </button>
                                    @endfor
                                </div>
                                <div class="flex justify-between text-[11px] text-slate-400">
                                    <span>Masih bingung</span>
                                    <span>Sangat paham</span>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label for="ref-note" class="rs-label block">Catatan Refleksi</label>
                                <textarea id="ref-note" name="note" required rows="3" placeholder="Materi apa yang sudah dikuasai atau masih perlu dibantu?" class="rs-input !rounded-2xl"></textarea>
                            </div>

                            <button type="submit" class="rs-btn rs-btn-primary !rounded-full w-full" {{ $totalClasses === 0 ? 'disabled' : '' }}>
                                Kirim Refleksi
                            </button>
                        </form>
                    </div>

                    {{-- Right (6/12): Riwayat Refleksi --}}
                    <div class="lg:col-span-6 rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-5 sm:p-6 space-y-4">
                        <h2 class="rs-card-title text-slate-900">Riwayat Refleksi</h2>
                        @if (count($reflections) > 0)
                            <div class="space-y-2.5">
                                @foreach ($reflections as $ref)
                                    @php
                                        $mood = $ref['mood'] ?? 'Biasa Saja';
                                        $needHelp = $mood === 'Butuh Bantuan' || (int) ($ref['understanding'] ?? 5) <= 2;
                                        $moodBadge = $needHelp ? 'rs-badge-danger' : (in_array($mood, ['Lelah', 'Biasa Saja'], true) ? 'rs-badge-warning' : 'rs-badge-success');
                                        $refSubj = $ref['subject'] ?? $ref['class_name'] ?? 'Umum';
                                        $refPal = $getPal($refSubj);
                                    @endphp
                                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/50 p-3.5 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 flex-wrap">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $refPal['badge'] }}">
                                                {{ $refSubj }}
                                            </span>
                                            <span class="num text-xs text-slate-400 shrink-0">{{ $ref['time_human'] ?? '' }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="rs-badge {{ $moodBadge }}">{{ $mood }}</span>
                                            <span class="num text-xs text-slate-600">Pemahaman {{ $ref['understanding'] ?? '-' }}/5</span>
                                        </div>
                                        <p class="text-xs text-slate-600 line-clamp-2" title="{{ $ref['note'] ?? '' }}">{{ $ref['note'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-400 py-3">Belum ada refleksi yang dikirim.</p>
                        @endif
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

{{-- Modal 1: Gabung Kelas --}}
<div id="modal-join-class" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-join-title">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal('modal-join-class')"></div>
    <div class="relative rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-6 w-full max-w-sm space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h2 id="modal-join-title" class="rs-card-title text-slate-900">Gabung Kelas</h2>
            <button type="button" onclick="closeModal('modal-join-class')" aria-label="Tutup modal" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 text-xl leading-none">&times;</button>
        </div>
        <p class="rs-card-desc">Masukkan kode kelas yang dibagikan oleh gurumu.</p>
        <form action="{{ route('student.classes.join') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="class_code" required placeholder="RS-XXXX" class="rs-input !rounded-2xl num font-mono uppercase tracking-wider">
            <button type="submit" class="rs-btn rs-btn-primary !rounded-full w-full">Gabung</button>
        </form>
    </div>
</div>

{{-- Modal 2: Tambah Blok Belajar / Aktivitas --}}
<div id="modal-add-activity" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-sched-title">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal('modal-add-activity')"></div>
    <div class="relative rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-6 w-full max-w-md space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h2 id="modal-sched-title" class="rs-card-title text-slate-900">Tambah Blok Belajar</h2>
            <button type="button" onclick="closeModal('modal-add-activity')" aria-label="Tutup modal" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 text-xl leading-none">&times;</button>
        </div>
        <p class="rs-card-desc">Susun jadwal belajar atau aktivitas baru ke Smart Scheduler.</p>
        <form action="{{ route('student.scheduler.activity') }}" method="POST" class="space-y-3">
            @csrf
            <div class="space-y-1">
                <label for="sched-title" class="rs-label block">Nama Aktivitas</label>
                <input type="text" id="sched-title" name="title" required placeholder="Contoh: Latihan soal Dasar Desain Grafis" class="rs-input !rounded-2xl">
            </div>
            <div class="space-y-1">
                <label for="sched-slot" class="rs-label block">Slot Waktu</label>
                <input type="text" id="sched-slot" name="time_slot" required placeholder="Contoh: Hari Ini • 16:00 - 17:00" class="rs-input !rounded-2xl">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label for="sched-category" class="rs-label block">Kategori</label>
                    <select id="sched-category" name="category" required class="rs-input !rounded-2xl">
                        <option value="Belajar Mandiri">Belajar Mandiri</option>
                        <option value="Tugas">Tugas</option>
                        <option value="Review Materi">Ulasan Materi</option>
                        <option value="Akademik">Akademik</option>
                        <option value="Aktivitas Pribadi">Aktivitas Pribadi</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="sched-subject" class="rs-label block">Mata Pelajaran</label>
                    <select id="sched-subject" name="subject" class="rs-input !rounded-2xl">
                        <option value="Umum">Umum</option>
                        @foreach ($subjectList as $subj)
                            <option value="{{ $subj }}">{{ $subj }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-add-activity')" class="rs-btn rs-btn-ghost rs-btn-sm !rounded-full">Batal</button>
                <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm !rounded-full">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 3: Riwayat Presensi --}}
<div id="modal-att-history" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-att-title">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal('modal-att-history')"></div>
    <div class="relative rounded-3xl bg-white border border-slate-200/70 rs-shadow-soft p-6 w-full max-w-lg space-y-4 shadow-xl max-h-[85vh] flex flex-col">
        <div class="flex items-center justify-between shrink-0">
            <h2 id="modal-att-title" class="rs-card-title text-slate-900">Riwayat Presensi</h2>
            <button type="button" onclick="closeModal('modal-att-history')" aria-label="Tutup modal" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 text-xl leading-none">&times;</button>
        </div>
        <div class="overflow-y-auto overflow-x-auto flex-1">
            @if (count($attendance) > 0)
                <table class="rs-table w-full text-left">
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_slice($attendance, 0, 15) as $att)
                            @php
                                $attSubj = $att['subject'] ?? $att['class_name'] ?? '-';
                                $attPal = $getPal($attSubj);
                            @endphp
                            <tr>
                                <td>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $attPal['badge'] }}">
                                        {{ $attSubj }}
                                    </span>
                                </td>
                                <td class="num text-xs text-slate-500 whitespace-nowrap">
                                    {{ $att['date'] ?? '-' }}@if (!empty($att['time'])) · {{ str_replace(':', '.', substr((string) $att['time'], 0, 5)) }}@endif
                                </td>
                                <td>
                                    <span class="rs-badge {{ $attBadge($att['status'] ?? '') }}">{{ $att['status'] ?? '-' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-sm text-slate-400 py-4 text-center">Belum ada riwayat presensi.</p>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    const RS_TODAY_ATT = @json($todayAttByClass);
    const RS_TOTAL_CLASSES = {{ $totalClasses }};
    const RS_CHECKED_COUNT = {{ count($checkedInIds) }};

    function syncAttendanceClass(classId) {
        const hadir = document.getElementById('att-class-hadir');
        const izin = document.getElementById('att-class-izin');
        if (hadir) hadir.value = classId;
        if (izin) izin.value = classId;

        const rec = RS_TODAY_ATT[classId] || null;
        const statusWrap = document.getElementById('att-status-wrap');
        const actionRow = document.getElementById('att-action-row');
        const doneNote = document.getElementById('att-done-note');
        const doneText = document.getElementById('att-done-text');

        if (rec) {
            const isPres = rec.status === 'Hadir';
            if (statusWrap) {
                statusWrap.innerHTML =
                    `<span class="rs-badge ${isPres ? 'rs-badge-success' : 'rs-badge-warning'}">${isPres ? 'Sudah Hadir' : rec.status}</span>` +
                    (rec.time ? `<span class="num text-xs text-slate-600">Pukul ${rec.time}</span>` : '');
            }
            if (actionRow) actionRow.classList.add('hidden');
            if (doneNote) {
                doneNote.classList.remove('hidden');
                doneNote.classList.add('flex');
            }
            if (doneText) {
                doneText.textContent = RS_CHECKED_COUNT >= RS_TOTAL_CLASSES
                    ? 'Semua mata pelajaran hari ini sudah tercatat.'
                    : 'Presensi mata pelajaran ini sudah tercatat.';
            }
        } else {
            if (statusWrap) {
                statusWrap.innerHTML =
                    `<span class="rs-badge rs-badge-warning">Belum Absen Hari Ini</span>` +
                    `<span class="num text-xs text-slate-600">${RS_CHECKED_COUNT}/${RS_TOTAL_CLASSES} mapel tercatat</span>`;
            }
            if (actionRow) actionRow.classList.remove('hidden');
            if (doneNote) {
                doneNote.classList.add('hidden');
                doneNote.classList.remove('flex');
            }
        }
    }

    function openScheduleModal(title = '', slot = '', category = 'Belajar Mandiri', subject = '') {
        const titleEl = document.getElementById('sched-title');
        const slotEl = document.getElementById('sched-slot');
        const catEl = document.getElementById('sched-category');
        const subjEl = document.getElementById('sched-subject');
        if (titleEl) titleEl.value = title || '';
        if (slotEl) slotEl.value = slot || 'Hari Ini • 16:00 - 17:00';
        if (catEl) {
            const exists = Array.from(catEl.options).some((opt) => opt.value === category);
            catEl.value = exists ? category : 'Belajar Mandiri';
        }
        if (subjEl) {
            const targetSubj = subject || 'Umum';
            const exists = Array.from(subjEl.options).some((opt) => opt.value === targetSubj);
            subjEl.value = exists ? targetSubj : 'Umum';
        }
        openModal('modal-add-activity');
        if (titleEl) setTimeout(() => titleEl.focus(), 50);
    }

    function filterScheduler(cat) {
        document.querySelectorAll('.rs-sched-pill').forEach((btn) => {
            const active = btn.dataset.schedFilter === cat;
            btn.className = active
                ? 'rs-sched-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-[#EAF4FF] text-[#1769AA] border border-[#BFDBFE]'
                : 'rs-sched-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70';
        });
        let visible = 0;
        document.querySelectorAll('[data-sched-item]').forEach((item) => {
            const show = cat === 'all' || item.dataset.schedCat === cat;
            item.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        const emptyEl = document.getElementById('sched-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
    }

    let currentTaskStatus = 'all';
    let currentTaskSubject = 'all';

    function setTaskSubjectFilter(subject) {
        currentTaskSubject = subject;
        document.querySelectorAll('.rs-task-subj-pill').forEach((btn) => {
            const active = btn.dataset.taskSubjFilter === subject;
            btn.className = active
                ? 'rs-task-subj-pill rounded-full px-3.5 py-1.5 text-xs font-semibold transition bg-[#1769AA] text-white border border-[#1769AA]'
                : 'rs-task-subj-pill rounded-full px-3.5 py-1.5 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70';
        });
        filterTasks();
    }

    function setTaskStatusFilter(status) {
        currentTaskStatus = status;
        document.querySelectorAll('.rs-task-pill').forEach((btn) => {
            const active = btn.dataset.taskFilter === status;
            btn.className = active
                ? 'rs-task-pill rounded-full px-3 py-1 text-xs font-semibold transition bg-[#EAF4FF] text-[#1769AA] border border-[#BFDBFE]'
                : 'rs-task-pill rounded-full px-3 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70';
        });
        filterTasks();
    }

    function filterTasks() {
        let visible = 0;
        document.querySelectorAll('[data-task-row]').forEach((row) => {
            const matchStatus = currentTaskStatus === 'all' || row.dataset.taskStatus === currentTaskStatus;
            const matchSubj = currentTaskSubject === 'all' || row.dataset.taskSubject === currentTaskSubject;
            const show = matchStatus && matchSubj;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        const emptyEl = document.getElementById('task-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);

        let visibleGrades = 0;
        document.querySelectorAll('[data-grade-row]').forEach((row) => {
            const show = currentTaskSubject === 'all' || row.dataset.gradeSubject === currentTaskSubject;
            row.classList.toggle('hidden', !show);
            if (show) visibleGrades++;
        });
        const emptyGradeEl = document.getElementById('grade-empty-filter');
        if (emptyGradeEl) emptyGradeEl.classList.toggle('hidden', visibleGrades > 0);
    }

    function jumpToSubjectTasks(subject) {
        if (typeof rsSwitchTab === 'function') {
            rsSwitchTab('student', 'tasks');
        }
        setTaskStatusFilter('all');
        setTaskSubjectFilter(subject);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function setReportSubjectFilter(subject) {
        document.querySelectorAll('.rs-rep-subj-pill').forEach((btn) => {
            const active = btn.dataset.repSubjFilter === subject;
            btn.className = active
                ? 'rs-rep-subj-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-[#1769AA] text-white border border-[#1769AA]'
                : 'rs-rep-subj-pill rounded-full px-3.5 py-1 text-xs font-semibold transition bg-slate-100 text-slate-600 border border-transparent hover:bg-slate-200/70';
        });
        let visible = 0;
        document.querySelectorAll('[data-report-row]').forEach((row) => {
            const show = subject === 'all' || row.dataset.reportSubject === subject;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        const emptyEl = document.getElementById('report-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
    }

    function toggleReportMessage(id, btn) {
        const el = document.getElementById(id);
        if (!el) return;
        const clamped = el.classList.toggle('line-clamp-3');
        btn.textContent = clamped ? 'Baca selengkapnya' : 'Ringkas';
    }

    function selectMood(mood) {
        const input = document.getElementById('ref-mood');
        if (input) input.value = mood;
        document.querySelectorAll('.rs-mood-chip').forEach((btn) => {
            const active = btn.dataset.moodBtn === mood;
            btn.className = active
                ? 'rs-mood-chip rounded-full px-3 py-2 text-xs font-semibold border transition bg-[#EAF4FF] border-[#1769AA] text-[#1769AA]'
                : 'rs-mood-chip rounded-full px-3 py-2 text-xs font-semibold border transition bg-[#F7FAFC] border-slate-200 text-slate-600 hover:border-slate-300';
        });
    }

    function selectUnderstanding(val) {
        const input = document.getElementById('ref-understanding');
        if (input) input.value = String(val);
        document.querySelectorAll('.rs-und-pill').forEach((btn) => {
            const active = Number(btn.dataset.understandingBtn) === Number(val);
            btn.className = active
                ? 'rs-und-pill num rounded-full py-2 text-sm font-semibold border transition bg-[#1769AA] border-[#1769AA] text-white'
                : 'rs-und-pill num rounded-full py-2 text-sm font-semibold border transition bg-[#F7FAFC] border-slate-200 text-slate-600 hover:border-slate-300';
        });
    }

    let studentSubjectChartReady = false;
    function initStudentSubjectChart() {
        if (studentSubjectChartReady) return;
        const canvas = document.getElementById('studentSubjectChart');
        if (!canvas || !window.Chart) return;
        studentSubjectChartReady = true;

        if (typeof rsChartDefaults === 'function') rsChartDefaults();

        const rawLabels = @json($subjectChart['labels'] ?? []);
        const rawScores = @json($subjectChart['scores'] ?? []);
        const rawColors = @json($subjectChart['colors'] ?? []);
        const kkmVal = {{ $kkm }};

        const labels = rawLabels.length ? rawLabels : ['Belum ada data'];
        const scores = rawScores.length ? rawScores : [0];
        const colors = rawColors.length ? rawColors : ['#1769AA'];

        const plugins = [];
        if (typeof rsPointValuePlugin !== 'undefined' && rawScores.length) {
            plugins.push(rsPointValuePlugin);
        }

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Rata-rata Nilai',
                        data: scores,
                        backgroundColor: colors.map((c) => c + 'CC'),
                        hoverBackgroundColor: colors,
                        borderColor: colors,
                        borderWidth: 1.5,
                        borderRadius: { topLeft: 12, topRight: 12 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 52,
                        _hideLabels: !rawScores.length
                    },
                    {
                        type: 'line',
                        label: 'KKM ' + kkmVal,
                        data: labels.map(() => kkmVal),
                        borderColor: '#F7C95C',
                        borderDash: [6, 5],
                        borderWidth: 2.5,
                        pointRadius: 0,
                        tension: 0.35,
                        fill: false
                    }
                ]
            },
            plugins,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20 } },
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        border: { display: false },
                        grid: { color: 'rgba(148,163,184,0.18)', drawTicks: false },
                        ticks: { padding: 8, stepSize: 25 }
                    },
                    x: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: { padding: 8, maxRotation: 0, autoSkip: false }
                    }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                    tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 10 }
                }
            }
        });
    }

    const tasksPanel = document.querySelector('[data-tab-panel="student"][data-tab="tasks"]');
    if (tasksPanel) {
        if (!tasksPanel.classList.contains('hidden')) {
            requestAnimationFrame(initStudentSubjectChart);
        }
        const observer = new MutationObserver(() => {
            if (!tasksPanel.classList.contains('hidden')) {
                requestAnimationFrame(initStudentSubjectChart);
                observer.disconnect();
            }
        });
        observer.observe(tasksPanel, { attributes: true, attributeFilter: ['class'] });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeModal('modal-join-class');
            closeModal('modal-add-activity');
            closeModal('modal-att-history');
        }
    });
</script>
@endpush
@endsection
