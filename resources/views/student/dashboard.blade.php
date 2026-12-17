@extends('layouts.app')

@section('title', 'Student Hub — RuangSekolah ' . ($school['name'] ?? 'SMK 1'))
@section('meta_description', 'Student Hub RuangSekolah: Smart Attendance, Smart Scheduler, progres tugas, nilai, dan Reflection Check-in.')

@php
    $tab = in_array($activeTab, ['today', 'tasks', 'feedback'], true) ? $activeTab : 'today';
    $schoolName = $school['name'] ?? 'SMK 1';
    $kkm = (int) ($school['kkm_default'] ?? $gradeChart['kkm'] ?? 75);
    $today = \Carbon\Carbon::today();

    $nameParts = preg_split('/\s+/', trim($student['name'] ?? 'S'));
    $firstInitial = mb_substr($nameParts[0] ?? 'S', 0, 1);
    $secondInitial = isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : mb_substr($nameParts[0] ?? '', 1, 1);
    $initials = strtoupper($firstInitial . $secondInitial);

    $pendingClasses = array_values(array_filter($classes, fn ($c) => !in_array($c['id'], $checkedInTodayClassIds, true)));
    $totalClasses = count($classes);
    $checkedInCount = max(0, $totalClasses - count($pendingClasses));

    $attBadge = fn ($s) => match ($s) {
        'Hadir' => 'rs-badge-success',
        'Izin', 'Sakit' => 'rs-badge-warning',
        'Alpha' => 'rs-badge-danger',
        default => 'rs-badge-neutral',
    };

    $stages = ['Belum Mulai', 'Dikerjakan', 'Selesai'];
    $gradedCount = count($grades);
    $tuntasCount = count(array_filter($grades, fn ($g) => (int) $g['score'] >= $kkm));
    $belowKkmCount = max(0, $gradedCount - $tuntasCount);
    $hasAttChart = !empty($attChart['labels'] ?? []);

    $totalTasks = (int) ($metrics['total_tasks'] ?? 0);
    $completedTasks = (int) ($metrics['completed_tasks'] ?? 0);
    $taskPct = $totalTasks > 0 ? max(0, min(100, (int) round(($completedTasks / $totalTasks) * 100))) : 0;
    $attPct = max(0, min(100, (int) round((float) ($metrics['attendance_rate'] ?? 0))));
    $avgScore = $metrics['avg_score'] ?? 0;
    $avgPass = (float) $avgScore >= $kkm;

    $ringRadius = 40;
    $ringCirc = round(2 * M_PI * $ringRadius, 2);
    $taskOffset = round($ringCirc * (1 - $taskPct / 100), 2);
    $attOffset = round($ringCirc * (1 - $attPct / 100), 2);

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
    $suggestedSlots = array_slice($priorityTasks ?? [], 0, 3);

    $tabMeta = [
        'today' => [
            'title' => 'Halo, ' . ($student['name'] ?? 'Siswa'),
            'desc' => 'Pantau presensi, jadwal belajar, dan aktivitas pribadimu hari ini.',
        ],
        'tasks' => [
            'title' => 'Tugas & Nilai',
            'desc' => 'Kelola progres tugas, tenggat waktu, dan perkembangan nilaimu.',
        ],
        'feedback' => [
            'title' => 'Masukan & Refleksi',
            'desc' => 'Baca masukan guru dan catat refleksi belajarmu hari ini.',
        ],
    ];
    $reportsCount = count($reports);
@endphp

@section('content')
<div class="rs-shell">
    {{-- Mobile Backdrop --}}
    <div id="rs-backdrop" class="rs-backdrop hidden lg:hidden" onclick="rsToggleSidebar(true)"></div>

    {{-- Left Sidebar --}}
    <aside id="rs-sidebar" class="rs-sidebar shrink-0" aria-label="Navigasi Student Hub">
        <div class="p-5 border-b border-slate-100">
            <a href="{{ route('landing') }}" class="inline-block">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
            </a>
            <div>
                <span class="inline-block mt-2 bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto" role="tablist">
            <a href="{{ route('student.dashboard', ['tab' => 'today']) }}"
               id="tab-today"
               role="tab"
               class="rs-nav-item"
               data-tab-btn="student"
               data-tab="today"
               data-tab-title="{{ $tabMeta['today']['title'] }}"
               data-tab-desc="{{ $tabMeta['today']['desc'] }}"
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
               class="rs-nav-item"
               data-tab-btn="student"
               data-tab="tasks"
               data-tab-title="{{ $tabMeta['tasks']['title'] }}"
               data-tab-desc="{{ $tabMeta['tasks']['desc'] }}"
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
               class="rs-nav-item"
               data-tab-btn="student"
               data-tab="feedback"
               data-tab-title="{{ $tabMeta['feedback']['title'] }}"
               data-tab-desc="{{ $tabMeta['feedback']['desc'] }}"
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
            {{-- Parent Link Code --}}
            <div class="rounded-xl bg-[#F7FAFC] border border-slate-200/80 p-3">
                <div class="rs-label">Kode Tautan Orang Tua</div>
                <div class="mt-1.5 flex items-center justify-between gap-2">
                    <code class="num font-mono text-sm text-slate-900 tracking-wide truncate">{{ $student['parent_link_code'] ?? '-' }}</code>
                    @if (!empty($student['parent_link_code']))
                        <button type="button"
                                onclick="copyText('{{ $student['parent_link_code'] }}', this)"
                                class="rs-btn rs-btn-outline rs-btn-sm shrink-0">Salin</button>
                    @endif
                </div>
            </div>

            {{-- Student Identity + Logout --}}
            <div class="flex items-center justify-between gap-2 pt-1">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="rs-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $student['name'] }}</div>
                        <div class="text-xs text-slate-500">Student Hub</div>
                    </div>
                </div>
                <form action="{{ route('auth.logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" id="btn-logout" class="rs-btn rs-btn-ghost rs-btn-sm text-slate-600 hover:text-[#E11D48]">Keluar</button>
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
                            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 id="rs-topbar-title" class="rs-page-title truncate">{{ $tabMeta[$tab]['title'] }}</h1>
                        <p id="rs-topbar-desc" class="rs-card-desc truncate">{{ $tabMeta[$tab]['desc'] }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <button type="button" id="btn-open-join" onclick="openModal('modal-join-class')" class="rs-btn rs-btn-primary rs-btn-sm">
                        <span>+ Gabung Kelas</span>
                    </button>
                    <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200/90 px-3 py-1.5 text-xs font-medium text-slate-600 num">
                        <svg class="w-3.5 h-3.5 text-[#1769AA]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        {{ $todayLabel }}
                    </span>
                    <span class="rs-avatar" title="{{ $student['name'] }}">{{ $initials }}</span>
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
            {{-- ============ TAB: HARI INI ============ --}}
            <section data-tab-panel="student" data-tab="today" class="{{ $tab === 'today' ? '' : 'hidden' }} space-y-5">
                {{-- Top Row: Smart Attendance + Progress Belajar --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    {{-- Smart Attendance --}}
                    <div class="lg:col-span-7 rs-card flex flex-col gap-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="rs-card-title">Smart Attendance</h2>
                                <p class="rs-card-desc">Presensi cepat 1 klik untuk kelasmu hari ini.</p>
                            </div>
                            <span class="rs-badge num {{ $totalClasses === 0 ? 'rs-badge-neutral' : (count($pendingClasses) > 0 ? 'rs-badge-warning' : 'rs-badge-success') }}">
                                {{ $checkedInCount }}/{{ $totalClasses }} tercatat
                            </span>
                        </div>

                        <div class="space-y-2.5">
                            @forelse ($pendingClasses as $cls)
                                <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-[#F7FAFC]">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-9 h-9 rounded-xl bg-[#EAF4FF] text-[#1769AA] flex items-center justify-center shrink-0" aria-hidden="true">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $cls['name'] }}</div>
                                            @if (!empty($cls['subject']))
                                                <div class="text-xs text-slate-500 truncate">{{ $cls['subject'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-end">
                                        <form action="{{ route('student.attendance.checkin') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="class_id" value="{{ $cls['id'] }}">
                                            <input type="hidden" name="status" value="Hadir">
                                            <button type="submit" class="rs-btn rs-btn-success rs-btn-sm">Hadir</button>
                                        </form>
                                        <form action="{{ route('student.attendance.checkin') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="class_id" value="{{ $cls['id'] }}">
                                            <input type="hidden" name="status" value="Izin">
                                            <input type="hidden" name="note" value="Izin berhalangan hadir.">
                                            <button type="submit" class="rs-btn rs-btn-warning rs-btn-sm">Izin</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                @if ($totalClasses === 0)
                                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                                        <p class="text-sm text-slate-600">Kamu belum tergabung di kelas mana pun.</p>
                                        <button type="button" onclick="openModal('modal-join-class')" class="rs-btn rs-btn-primary rs-btn-sm">+ Gabung Kelas</button>
                                    </div>
                                @else
                                    <div class="p-4 rounded-xl bg-emerald-50/90 border border-[#8DD6B0] flex items-center gap-3 text-sm font-medium text-[#047857]">
                                        <span class="w-6 h-6 rounded-full bg-[#8DD6B0]/40 flex items-center justify-center shrink-0 font-bold" aria-hidden="true">&#10003;</span>
                                        <span>Mantap! Semua kelas hari ini sudah tercatat.</span>
                                    </div>
                                @endif
                            @endforelse
                        </div>

                        <div class="pt-4 border-t border-slate-100 mt-auto">
                            <div class="rs-label mb-2">Riwayat Presensi Terbaru</div>
                            @if (count($attendance) > 0)
                                <div class="divide-y divide-slate-100">
                                    @foreach (array_slice($attendance, 0, 4) as $att)
                                        <div class="py-2.5 first:pt-1 last:pb-0 flex items-center justify-between gap-3 text-sm">
                                            <div class="min-w-0">
                                                <span class="font-medium text-slate-800 truncate block sm:inline">{{ $att['class_name'] }}</span>
                                                <span class="num text-xs text-slate-400 sm:ml-2">{{ $att['date'] }}{{ !empty($att['time']) ? ' · ' . $att['time'] : '' }}</span>
                                            </div>
                                            <span class="rs-badge {{ $attBadge($att['status']) }} shrink-0">{{ $att['status'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-sm text-slate-400">Belum ada riwayat presensi.</p>
                            @endif
                        </div>
                    </div>

                    {{-- Progress Belajar --}}
                    <div class="lg:col-span-5 rs-card flex flex-col justify-between gap-5">
                        <div>
                            <h2 class="rs-card-title">Progress Belajar</h2>
                            <p class="rs-card-desc">Ringkasan capaian tugas dan kehadiranmu.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4 py-1">
                            {{-- Ring 1: Tugas Selesai --}}
                            <div class="flex flex-col items-center text-center p-3 rounded-2xl bg-[#F7FAFC] border border-slate-100">
                                <div class="relative w-24 h-24">
                                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 96 96" aria-hidden="true">
                                        <circle cx="48" cy="48" r="{{ $ringRadius }}" fill="none" stroke="#E2E8F0" stroke-width="8"/>
                                        <circle cx="48" cy="48" r="{{ $ringRadius }}" fill="none" stroke="#8DD6B0" stroke-width="8" stroke-linecap="round"
                                                stroke-dasharray="{{ $ringCirc }}" stroke-dashoffset="{{ $taskOffset }}"/>
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="num text-xl font-bold text-slate-900">{{ $taskPct }}%</span>
                                    </div>
                                </div>
                                <div class="mt-2.5 text-sm font-semibold text-slate-900">Tugas Selesai</div>
                                <div class="num text-xs text-slate-500">{{ $completedTasks }}/{{ $totalTasks }} tugas</div>
                            </div>

                            {{-- Ring 2: Kehadiran --}}
                            <div class="flex flex-col items-center text-center p-3 rounded-2xl bg-[#F7FAFC] border border-slate-100">
                                <div class="relative w-24 h-24">
                                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 96 96" aria-hidden="true">
                                        <circle cx="48" cy="48" r="{{ $ringRadius }}" fill="none" stroke="#E2E8F0" stroke-width="8"/>
                                        <circle cx="48" cy="48" r="{{ $ringRadius }}" fill="none" stroke="#8DD6B0" stroke-width="8" stroke-linecap="round"
                                                stroke-dasharray="{{ $ringCirc }}" stroke-dashoffset="{{ $attOffset }}"/>
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="num text-xl font-bold text-slate-900">{{ $attPct }}%</span>
                                    </div>
                                </div>
                                <div class="mt-2.5 text-sm font-semibold text-slate-900">Kehadiran</div>
                                <div class="num text-xs text-slate-500">{{ $totalClasses }} kelas aktif</div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                            <div>
                                <div class="rs-label">Rata-rata Nilai</div>
                                <div class="flex items-baseline gap-1.5 mt-0.5">
                                    <span class="rs-stat-value num text-2xl {{ $avgPass ? 'text-[#1769AA]' : 'text-[#E11D48]' }}">{{ $avgScore }}</span>
                                    <span class="num text-xs text-slate-400">/ KKM {{ $kkm }}</span>
                                </div>
                            </div>
                            <span class="rs-badge {{ $avgPass ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                {{ $avgPass ? 'Di atas KKM ' . $kkm : 'Di bawah KKM ' . $kkm }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Main Row: Smart Scheduler Timeline + Aktivitas Pribadi & Rekomendasi --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Smart Scheduler Timeline --}}
                    <div class="lg:col-span-7 rs-card space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="rs-card-title">Smart Scheduler</h2>
                                <p class="rs-card-desc">Susunan waktu belajar dan saran prioritas harianmu.</p>
                            </div>
                            <button type="button" onclick="focusAddActivity()" class="rs-btn rs-btn-outline rs-btn-sm">
                                + Tambah Aktivitas
                            </button>
                        </div>

                        @if (count($activities) > 0 || count($suggestedSlots) > 0)
                            <div class="border-l-2 border-slate-200 pl-5 ml-2 space-y-4">
                                @foreach ($activities as $idx => $act)
                                    @php
                                        $isDone = !empty($act['completed']);
                                        $isNext = !$isDone && $idx === $firstIncompleteIdx;
                                        $dotClass = $isDone
                                            ? 'bg-emerald-500 ring-4 ring-emerald-50 border-white'
                                            : ($isNext
                                                ? 'bg-[#1769AA] ring-4 ring-[#EAF4FF] border-white'
                                                : 'bg-slate-300 ring-4 ring-slate-100 border-white');
                                        $cardClass = $isNext
                                            ? 'bg-[#EAF4FF]/45 border-[#BFDBFE]'
                                            : ($isDone
                                                ? 'bg-slate-50/70 border-slate-200/70'
                                                : 'bg-white border-slate-200/80');
                                    @endphp
                                    <div class="relative">
                                        <span class="absolute -left-[27px] top-4 w-3 h-3 rounded-full border-2 {{ $dotClass }}" aria-hidden="true"></span>
                                        <div class="p-3.5 rounded-xl border {{ $cardClass }} flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="num text-xs font-semibold {{ $isNext ? 'text-[#1769AA]' : 'text-slate-500' }}">
                                                    {{ $act['time_slot'] }}
                                                </div>
                                                <div class="text-sm font-semibold mt-0.5 {{ $isDone ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                                    {{ $act['title'] }}
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5">{{ $act['category'] }}</div>
                                            </div>
                                            @if ($isDone)
                                                <span class="rs-badge rs-badge-success shrink-0">Selesai</span>
                                            @elseif ($isNext)
                                                <span class="rs-badge rs-badge-info shrink-0">Berikutnya</span>
                                            @else
                                                <span class="rs-badge rs-badge-neutral shrink-0">Terjadwal</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                @foreach ($suggestedSlots as $pt)
                                    @php $isHigh = ($pt['priority'] ?? '') === 'Tinggi'; @endphp
                                    <div class="relative">
                                        <span class="absolute -left-[27px] top-4 w-3 h-3 rounded-full border-2 border-white {{ $isHigh ? 'bg-[#FDA4AF] ring-4 ring-rose-50' : 'bg-[#F7C95C] ring-4 ring-[#FFFBEB]' }}" aria-hidden="true"></span>
                                        <div class="p-3.5 rounded-xl border border-dashed {{ $isHigh ? 'border-[#FDA4AF] bg-[#FFF1F2]/40' : 'border-[#F7C95C] bg-[#FFFBEB]/50' }} flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="num text-xs font-semibold text-slate-600">
                                                    Saran slot · {{ $pt['slot'] ?? 'Fleksibel' }}
                                                </div>
                                                <div class="text-sm font-semibold text-slate-900 mt-0.5">{{ $pt['title'] }}</div>
                                                @if (!empty($pt['reason']))
                                                    <div class="text-xs text-slate-600 mt-0.5 line-clamp-1" title="{{ $pt['reason'] }}">{{ $pt['reason'] }}</div>
                                                @endif
                                            </div>
                                            <div class="flex flex-col items-end gap-1.5 shrink-0">
                                                <span class="rs-badge {{ $isHigh ? 'rs-badge-danger' : 'rs-badge-warning' }}">
                                                    {{ $pt['priority'] ?? 'Saran' }}
                                                </span>
                                                <button type="button"
                                                        data-title="{{ $pt['title'] }}"
                                                        data-slot="{{ $pt['slot'] ?? '' }}"
                                                        onclick="scheduleTask(this.dataset.title, this.dataset.slot)"
                                                        class="text-xs font-semibold text-[#1769AA] hover:underline">
                                                    + Jadwalkan
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-5 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center space-y-2">
                                <p class="text-sm text-slate-500">Belum ada jadwal aktivitas hari ini.</p>
                                <button type="button" onclick="focusAddActivity()" class="rs-btn rs-btn-primary rs-btn-sm">Buat Jadwal Pertama</button>
                            </div>
                        @endif
                    </div>

                    {{-- Right Column: Aktivitas Pribadi + Rekomendasi Belajar --}}
                    <div class="lg:col-span-5 space-y-5">
                        {{-- Aktivitas Pribadi --}}
                        <div class="rs-card space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="rs-card-title">Aktivitas Pribadi</h2>
                                <span class="rs-badge rs-badge-success num">{{ $actCompleted }}/{{ $actTotal }}</span>
                            </div>

                            <div class="space-y-1.5">
                                <div class="rs-progress" role="progressbar" aria-valuenow="{{ $actPct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="rs-progress-bar" style="width: {{ $actPct }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-xs text-slate-500">
                                    <span>Progres daftar aktivitas</span>
                                    <span class="num text-[#047857]">{{ $actPct }}%</span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                @forelse ($activities as $act)
                                    @php $done = !empty($act['completed']); @endphp
                                    <form action="{{ route('student.scheduler.toggle', $act['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="w-full text-left flex items-center gap-3 p-3 rounded-xl border transition {{ $done ? 'bg-emerald-50/50 border-[#8DD6B0]/60' : 'bg-[#F7FAFC] border-slate-200/80 hover:border-[#BFDBFE] hover:bg-white' }}">
                                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 text-xs font-bold border {{ $done ? 'bg-[#047857] border-[#047857] text-white' : 'bg-white border-slate-300 text-transparent' }}" aria-hidden="true">&#10003;</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-medium truncate {{ $done ? 'line-through text-slate-400' : 'text-slate-900' }}">{{ $act['title'] }}</span>
                                                <span class="block text-xs text-slate-500 truncate"><span class="num">{{ $act['time_slot'] }}</span> &middot; {{ $act['category'] }}</span>
                                            </span>
                                        </button>
                                    </form>
                                @empty
                                    <p class="text-sm text-slate-400 py-1">Tambahkan aktivitas atau jadwal belajarmu di bawah ini.</p>
                                @endforelse
                            </div>

                            <form id="form-add-activity" action="{{ route('student.scheduler.activity') }}" method="POST" class="pt-3 border-t border-slate-100 space-y-2.5 rounded-xl transition">
                                @csrf
                                <div class="rs-label">Tambah Aktivitas Baru</div>
                                <input type="text" id="act-title" name="title" required placeholder="Contoh: Latihan soal Matematika" class="rs-input">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" id="act-slot" name="time_slot" required placeholder="Waktu (cth: 16:00)" class="rs-input">
                                    <input type="text" id="act-category" name="category" value="Aktivitas Pribadi" required placeholder="Kategori" class="rs-input">
                                </div>
                                <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm w-full">+ Simpan Aktivitas</button>
                            </form>
                        </div>

                        {{-- Rekomendasi Belajar --}}
                        @if ($recommendedTask)
                            <div class="rs-card-blue space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1769AA]">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z"/>
                                        </svg>
                                        Rekomendasi Belajar
                                    </span>
                                    @if (!empty($recommendedTask['priority']))
                                        <span class="rs-badge {{ $recommendedTask['priority'] === 'Tinggi' ? 'rs-badge-danger' : 'rs-badge-warning' }}">
                                            {{ $recommendedTask['priority'] }}
                                        </span>
                                    @endif
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $recommendedTask['title'] }}</h3>
                                    @if (!empty($recommendedTask['reason']))
                                        <p class="text-sm text-slate-600 mt-1 line-clamp-1" title="{{ $recommendedTask['reason'] }}">{{ $recommendedTask['reason'] }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-3 pt-1">
                                    <span class="num text-xs font-semibold text-[#1769AA]">{{ $recommendedTask['slot'] ?? 'Hari ini' }}</span>
                                    <button type="button"
                                            data-title="{{ $recommendedTask['title'] }}"
                                            data-slot="{{ $recommendedTask['slot'] ?? '' }}"
                                            onclick="scheduleTask(this.dataset.title, this.dataset.slot)"
                                            class="rs-btn rs-btn-primary rs-btn-sm">
                                        Jadwalkan
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ============ TAB: TUGAS & NILAI ============ --}}
            <section data-tab-panel="student" data-tab="tasks" class="{{ $tab === 'tasks' ? '' : 'hidden' }} space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Progress Tracker --}}
                    <div class="lg:col-span-7 rs-card space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="rs-card-title">Progres Tugas</h2>
                                <p class="rs-card-desc">Diurutkan dari tenggat waktu terdekat.</p>
                            </div>
                            <span class="rs-badge rs-badge-info num">{{ $completedTasks }}/{{ $totalTasks }} selesai</span>
                        </div>

                        <div class="space-y-4">
                            @forelse ($assignments as $a)
                                @php
                                    $stageIdx = array_search($a['progress_status'], $stages, true);
                                    $stageIdx = $stageIdx === false ? 0 : $stageIdx;
                                    $done = $a['progress_status'] === 'Selesai';
                                    $daysLeft = null;
                                    try {
                                        $daysLeft = $today->diffInDays(\Carbon\Carbon::parse($a['due_date'])->startOfDay(), false);
                                    } catch (\Throwable $e) {
                                    }
                                    $overdue = !$done && $daysLeft !== null && $daysLeft < 0;
                                    $itemKkm = (int) ($a['kkm'] ?? $kkm);
                                @endphp
                                <div class="p-4 sm:p-5 rounded-xl border {{ $overdue ? 'border-[#FDA4AF] bg-[#FFF1F2]/40' : 'border-slate-200/80 bg-white' }} space-y-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <span class="text-xs font-semibold text-[#1769AA]">{{ $a['subject'] }} &middot; {{ $a['type'] ?? 'Tugas' }}</span>
                                            <h3 class="text-sm font-semibold text-slate-900 mt-0.5">{{ $a['title'] }}</h3>
                                            @if (!empty($a['description']))
                                                <p class="text-xs text-slate-500 mt-0.5 line-clamp-1" title="{{ $a['description'] }}">{{ $a['description'] }}</p>
                                            @endif
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="num text-xs text-slate-500">{{ $a['due_date'] }}</div>
                                            @if ($done)
                                                <span class="rs-badge rs-badge-success mt-1">Selesai</span>
                                            @elseif ($daysLeft === null)
                                            @elseif ($overdue)
                                                <span class="rs-badge rs-badge-danger num mt-1">Lewat {{ abs((int) $daysLeft) }} hari</span>
                                            @elseif ((int) $daysLeft === 0)
                                                <span class="rs-badge rs-badge-warning mt-1">Hari ini</span>
                                            @else
                                                <span class="rs-badge {{ $daysLeft <= 3 ? 'rs-badge-warning' : 'rs-badge-neutral' }} num mt-1">{{ (int) $daysLeft }} hari lagi</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 3-Stage Stepper --}}
                                    <ol class="flex items-center gap-2">
                                        @foreach ($stages as $i => $st)
                                            <li class="flex items-center gap-1.5 sm:gap-2 {{ $i < 2 ? 'flex-1' : '' }}">
                                                <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold num shrink-0 {{ $i <= $stageIdx ? ($done ? 'bg-[#047857] text-white' : 'bg-[#1769AA] text-white') : 'bg-slate-100 text-slate-400' }}">
                                                    {{ $i < $stageIdx || $done ? '✓' : $i + 1 }}
                                                </span>
                                                <span class="text-xs font-medium whitespace-nowrap {{ $i <= $stageIdx ? 'text-slate-900' : 'text-slate-400' }}">{{ $st }}</span>
                                                @if ($i < 2)
                                                    <span class="flex-1 h-0.5 rounded-full {{ $i < $stageIdx ? ($done ? 'bg-[#8DD6B0]' : 'bg-[#1769AA]') : 'bg-slate-200' }}"></span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>

                                    @if (!empty($a['grade']))
                                        @php $pass = (int) $a['grade']['score'] >= $itemKkm; @endphp
                                        <div class="flex items-center justify-between text-sm px-3 py-2 rounded-lg bg-[#F7FAFC] border border-slate-100">
                                            <span class="text-slate-600">
                                                Nilai <strong class="num text-slate-900">{{ $a['grade']['score'] }}</strong>
                                                <span class="num text-slate-400">/ KKM {{ $itemKkm }}</span>
                                            </span>
                                            <span class="rs-badge {{ $pass ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                                {{ $pass ? 'Tuntas' : 'Perlu Latihan' }}
                                            </span>
                                        </div>
                                    @endif

                                    <form action="{{ route('student.assignments.progress', $a['id']) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <select name="status" class="rs-input w-auto" aria-label="Status progres {{ $a['title'] }}">
                                            @foreach ($stages as $st)
                                                <option value="{{ $st }}" {{ $a['progress_status'] === $st ? 'selected' : '' }}>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="note" value="{{ $a['submission']['note'] ?? '' }}" placeholder="Catatan progres..." class="rs-input flex-1 min-w-[10rem]">
                                        <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm">Simpan</button>
                                    </form>
                                </div>
                            @empty
                                <p class="text-sm text-slate-400">Belum ada tugas yang tersedia.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Grade Summary & Charts --}}
                    <div class="lg:col-span-5 space-y-5">
                        <div class="rs-card space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="rs-card-title">Ringkasan Nilai</h2>
                                <span class="rs-badge rs-badge-neutral num">KKM {{ $kkm }}</span>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div class="p-3 rounded-xl bg-[#F7FAFC] border border-slate-100">
                                    <div class="rs-label">Rata-rata</div>
                                    <div class="rs-stat-value num text-2xl mt-0.5 {{ $avgPass ? 'text-[#1769AA]' : 'text-[#E11D48]' }}">{{ $avgScore }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-[#F7FAFC] border border-slate-100">
                                    <div class="rs-label">Tuntas</div>
                                    <div class="rs-stat-value num text-2xl mt-0.5 text-[#047857]">{{ $tuntasCount }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-[#F7FAFC] border border-slate-100">
                                    <div class="rs-label">Belum Tuntas</div>
                                    <div class="rs-stat-value num text-2xl mt-0.5 {{ $belowKkmCount > 0 ? 'text-[#E11D48]' : 'text-slate-400' }}">{{ $belowKkmCount }}</div>
                                </div>
                            </div>
                            <div class="h-60"><canvas id="studentGradeChart"></canvas></div>
                        </div>

                        @if ($hasAttChart)
                            <div class="rs-card space-y-4">
                                <div class="flex items-center justify-between gap-3">
                                    <h2 class="rs-card-title">Tren Kehadiran</h2>
                                    <span class="rs-badge rs-badge-success num">{{ $metrics['attendance_rate'] }}%</span>
                                </div>
                                <div class="h-44"><canvas id="studentAttChart"></canvas></div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ============ TAB: MASUKAN & REFLEKSI ============ --}}
            <section data-tab-panel="student" data-tab="feedback" class="{{ $tab === 'feedback' ? '' : 'hidden' }} space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Analysis Reports from Teacher --}}
                    <div class="lg:col-span-7 rs-card space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="rs-card-title">Masukan Guru</h2>
                                <p class="rs-card-desc">Laporan analisis belajar terbaru dari gurumu.</p>
                            </div>
                            <span class="rs-badge rs-badge-info num">{{ $reportsCount }} laporan</span>
                        </div>

                        <div class="space-y-4">
                            @forelse ($reports as $rep)
                                @php $approved = ($rep['status'] ?? '') === 'approved'; @endphp
                                <article class="p-4 sm:p-5 rounded-xl border border-slate-200/80 bg-white space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="rs-badge {{ $approved ? 'rs-badge-success' : 'rs-badge-danger' }}">
                                            {{ $approved ? 'Terverifikasi Guru' : 'Belum Diverifikasi Guru' }}
                                        </span>
                                        <span class="num text-xs text-slate-400">{{ $rep['time_human'] }}</span>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900">{{ $rep['title'] }}</h3>
                                        <div class="text-xs text-slate-500">{{ $rep['class_name'] }}</div>
                                    </div>
                                    <p class="text-sm text-slate-600 line-clamp-2" title="{{ $rep['message'] }}">{{ $rep['message'] }}</p>
                                    @if (!empty($rep['action_steps']))
                                        <div class="p-3 rounded-xl bg-[#EAF4FF]/70 border border-[#BFDBFE]/60 text-sm">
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
                            @empty
                                <p class="text-sm text-slate-400">Belum ada masukan dari guru.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Reflection Check-in + History --}}
                    <div class="lg:col-span-5 space-y-5">
                        <div class="rs-card space-y-4">
                            <div>
                                <h2 class="rs-card-title">Reflection Check-in</h2>
                                <p class="rs-card-desc">Ceritakan perasaan dan pemahaman belajarmu hari ini.</p>
                            </div>
                            <form action="{{ route('student.reflection.store') }}" method="POST" class="space-y-4">
                                @csrf
                                <div class="space-y-1.5">
                                    <label for="ref-class" class="rs-label block">Pilih Kelas</label>
                                    <select id="ref-class" name="class_id" required class="rs-input">
                                        @forelse ($classes as $cls)
                                            <option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>
                                        @empty
                                            <option value="" disabled selected>Belum ada kelas</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div class="space-y-1.5">
                                    <span class="rs-label block">Bagaimana perasaanmu hari ini?</span>
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach (['Semangat', 'Fokus', 'Lelah', 'Butuh Bantuan'] as $moodOpt)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="mood" value="{{ $moodOpt }}" class="sr-only peer" {{ $loop->first ? 'checked' : '' }} required>
                                                <span class="block text-center text-xs font-semibold px-3 py-2 rounded-xl border border-slate-200 bg-[#F7FAFC] text-slate-600 transition peer-checked:bg-[#EAF4FF] peer-checked:border-[#1769AA] peer-checked:text-[#1769AA] hover:border-slate-300">
                                                    {{ $moodOpt }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <span class="rs-label block">Tingkat Pemahaman (1–5)</span>
                                    <div class="grid grid-cols-5 gap-2">
                                        @for ($u = 1; $u <= 5; $u++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="understanding" value="{{ $u }}" class="sr-only peer" {{ $u === 5 ? 'checked' : '' }} required>
                                                <span class="num block text-center text-sm font-semibold py-2 rounded-xl border border-slate-200 bg-[#F7FAFC] text-slate-600 transition peer-checked:bg-[#1769AA] peer-checked:border-[#1769AA] peer-checked:text-white hover:border-slate-300">
                                                    {{ $u }}
                                                </span>
                                            </label>
                                        @endfor
                                    </div>
                                    <div class="flex justify-between text-[11px] text-slate-400">
                                        <span>Masih bingung</span>
                                        <span>Sangat paham</span>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <label for="ref-note" class="rs-label block">Catatan Refleksi</label>
                                    <textarea id="ref-note" name="note" required rows="3" placeholder="Materi apa yang sudah dikuasai atau masih perlu dibantu?" class="rs-input"></textarea>
                                </div>

                                <button type="submit" class="rs-btn rs-btn-primary w-full" {{ $totalClasses === 0 ? 'disabled' : '' }}>Kirim Refleksi</button>
                            </form>
                        </div>

                        <div class="rs-card space-y-3">
                            <h2 class="rs-card-title">Riwayat Refleksi</h2>
                            @if (count($reflections) > 0)
                                <div class="divide-y divide-slate-100">
                                    @foreach (array_slice($reflections, 0, 6) as $ref)
                                        @php $needHelp = ($ref['mood'] ?? '') === 'Butuh Bantuan' || (int) ($ref['understanding'] ?? 5) <= 2; @endphp
                                        <div class="py-3 first:pt-1 last:pb-0 space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-sm font-medium text-slate-800 truncate">{{ $ref['class_name'] }}</span>
                                                <span class="num text-xs text-slate-400 shrink-0">{{ $ref['time_human'] }}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="rs-badge {{ $needHelp ? 'rs-badge-danger' : (($ref['mood'] ?? '') === 'Lelah' ? 'rs-badge-warning' : 'rs-badge-success') }}">
                                                    {{ $ref['mood'] }}
                                                </span>
                                                <span class="num text-xs text-slate-500">Paham {{ $ref['understanding'] }}/5</span>
                                            </div>
                                            <p class="text-xs text-slate-500 line-clamp-2" title="{{ $ref['note'] }}">{{ $ref['note'] }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-sm text-slate-400">Belum ada refleksi yang dikirim.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

{{-- Modal: Gabung Kelas --}}
<div id="modal-join-class" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-join-title">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal('modal-join-class')"></div>
    <div class="relative rs-card w-full max-w-sm space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h2 id="modal-join-title" class="rs-card-title">Gabung Kelas</h2>
            <button type="button" onclick="closeModal('modal-join-class')" aria-label="Tutup modal" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <p class="rs-card-desc">Masukkan kode kelas yang dibagikan oleh gurumu.</p>
        <form action="{{ route('student.classes.join') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="class_code" required placeholder="RS-XXXX" class="rs-input num font-mono uppercase tracking-wider">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Gabung</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function highlightActivityForm() {
        const form = document.getElementById('form-add-activity');
        if (!form) return;
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.classList.add('ring-2', 'ring-offset-4', 'ring-[#0EA5E9]/40');
        setTimeout(() => {
            form.classList.remove('ring-2', 'ring-offset-4', 'ring-[#0EA5E9]/40');
        }, 1600);
    }

    function focusAddActivity() {
        highlightActivityForm();
        const titleInput = document.getElementById('act-title');
        if (titleInput) titleInput.focus({ preventScroll: true });
    }

    function scheduleTask(title, slot) {
        const titleInput = document.getElementById('act-title');
        const slotInput = document.getElementById('act-slot');
        const catInput = document.getElementById('act-category');
        if (titleInput) titleInput.value = title || '';
        if (slotInput) slotInput.value = slot || '';
        if (catInput) catInput.value = 'Belajar Prioritas';
        highlightActivityForm();
        if (slotInput && title && !slot) {
            slotInput.focus({ preventScroll: true });
        } else if (titleInput) {
            titleInput.focus({ preventScroll: true });
        }
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal('modal-join-class');
    });

    renderSmoothLineChart('studentGradeChart', @json($gradeChart['labels'] ?? []), @json($gradeChart['scores'] ?? []), {
        label: 'Nilai Saya',
        color: '#1769AA',
        kkm: {{ $kkm }},
        max: 100,
        showPointLabels: true
    });

    @if ($hasAttChart)
    renderSmoothLineChart('studentAttChart', @json($attChart['labels'] ?? []), @json($attChart['values'] ?? []), {
        label: 'Kehadiran (%)',
        color: '#0EA5E9',
        max: 100,
        fillTop: 'rgba(14, 165, 233, 0.18)',
        fillBottom: 'rgba(14, 165, 233, 0)'
    });
    @endif
</script>
@endpush
@endsection
