@extends('layouts.app')

@section('title', 'Parent Hub — RuangSekolah')
@section('meta_description', 'Parent Hub RuangSekolah: pantau perkembangan belajar, kehadiran, nilai, dan laporan guru anak dengan mudah.')

@php
    $resolvedTab = $highlightReportId ? 'reports' : ($activeTab ?? 'home');
    $kkm = (int) ($school['kkm_default'] ?? $gradeChart['kkm'] ?? 75);
    $schoolName = $school['name'] ?? 'SMK 1';

    $parentName = $parent['name'] ?? 'Orang Tua';
    $parentInitials = collect(preg_split('/\s+/', trim($parentName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
        ->implode('');
    if ($parentInitials === '') {
        $parentInitials = 'OT';
    }

    $unreadCount = collect($reports)->filter(fn ($r) => empty($r['parent_acknowledged']))->count();
    $featuredReport = $unreadPriorityReport ?? ($reports[0] ?? null);
    $pendingCount = collect($assignments)->filter(fn ($a) => ($a['progress_status'] ?? '') !== 'Selesai')->count();
    $nudgeDone = collect($nudges)->where('done', true)->count();

    $avgScore = $risk['avg_score'] ?? 0;
    $riskLevel = $risk['risk_level'] ?? null;

    $attPercent = max(0, min(100, (int) ($attendanceSummary['percent'] ?? 0)));
    $attCircumference = 263.9;
    $attDashOffset = round($attCircumference * (1 - ($attPercent / 100)), 1);

    $attBadge = fn ($status) => match ($status) {
        'Hadir' => 'rs-badge-success',
        'Alpha' => 'rs-badge-danger',
        default => 'rs-badge-warning',
    };

    $repBadge = fn ($report) => ($report['status'] ?? '') === 'approved'
        ? ['rs-badge-success', 'Terverifikasi Guru']
        : ['rs-badge-danger', 'Belum Diverifikasi Guru'];

    $formatShortDate = function ($dateStr) {
        if (empty($dateStr)) {
            return '-';
        }
        try {
            return \Carbon\Carbon::parse($dateStr)->locale('id')->translatedFormat('d M');
        } catch (\Throwable $e) {
            return $dateStr;
        }
    };

    $formatFullDate = function ($dateStr) {
        if (empty($dateStr)) {
            return '-';
        }
        try {
            return \Carbon\Carbon::parse($dateStr)->locale('id')->translatedFormat('d M Y');
        } catch (\Throwable $e) {
            return $dateStr;
        }
    };

    $formatTime = function ($timeStr) {
        if (empty($timeStr)) {
            return '';
        }
        return str_replace(':', '.', \Illuminate\Support\Str::substr((string) $timeStr, 0, 5));
    };

    $classesById = collect($classes)->keyBy('id');

    $childQuery = $activeChild ? ['child_id' => $activeChild['id']] : [];

    $tabMeta = [
        'home' => [
            'title' => 'Ringkasan Anak',
            'desc' => $activeChild
                ? 'Pantau perkembangan belajar, kehadiran, dan panduan pendampingan ' . $activeChild['name'] . '.'
                : 'Parent Hub untuk memantau perkembangan belajar anak di sekolah.',
        ],
        'reports' => [
            'title' => 'Laporan Guru',
            'desc' => 'Baca hasil evaluasi guru, langkah pendampingan di rumah, dan kirim tanggapan Anda.',
        ],
        'academic' => [
            'title' => 'Kehadiran & Nilai',
            'desc' => 'Lihat rincian lengkap nilai penilaian, daftar tugas, dan riwayat kehadiran harian.',
        ],
    ];
    $currentMeta = $tabMeta[$resolvedTab] ?? $tabMeta['home'];
@endphp

@section('content')
<div class="rs-shell">
    {{-- Mobile Backdrop --}}
    <div id="rs-backdrop" class="rs-backdrop hidden lg:hidden" onclick="rsToggleSidebar(true)"></div>

    {{-- Left Sidebar --}}
    <aside id="rs-sidebar" class="rs-sidebar shrink-0">
        <div class="px-5 pt-6 pb-5 border-b border-slate-100">
            <a href="{{ route('landing') }}" class="inline-flex items-center">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
            </a>
            <div>
                <span class="inline-block mt-2 bg-slate-100 text-slate-600 rounded-full px-3 py-1 text-xs font-medium">{{ $schoolName }}</span>
            </div>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto" aria-label="Navigasi Parent Hub">
            <a href="{{ route('parent.dashboard', array_merge($childQuery, ['tab' => 'home'])) }}"
               class="rs-nav-item"
               data-tab-btn="parent"
               data-tab="home"
               data-tab-title="{{ $tabMeta['home']['title'] }}"
               data-tab-desc="{{ $tabMeta['home']['desc'] }}"
               aria-selected="{{ $resolvedTab === 'home' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('parent','home',event)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5L12 3l9 7.5"></path>
                    <path d="M5 9.5V19a1.5 1.5 0 0 0 1.5 1.5h11A1.5 1.5 0 0 0 19 19V9.5"></path>
                    <path d="M9.5 20.5v-6h5v6"></path>
                </svg>
                <span>Ringkasan Anak</span>
            </a>

            <a href="{{ route('parent.dashboard', array_merge($childQuery, ['tab' => 'reports'])) }}"
               class="rs-nav-item"
               data-tab-btn="parent"
               data-tab="reports"
               data-tab-title="{{ $tabMeta['reports']['title'] }}"
               data-tab-desc="{{ $tabMeta['reports']['desc'] }}"
               aria-selected="{{ $resolvedTab === 'reports' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('parent','reports',event)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <path d="M14 2v6h6"></path>
                    <path d="M8 13h8"></path>
                    <path d="M8 17h5"></path>
                </svg>
                <span>Laporan Guru</span>
                @if ($unreadCount > 0)
                    <span class="rs-nav-count" aria-label="{{ $unreadCount }} laporan belum dibaca">{{ $unreadCount }}</span>
                @endif
            </a>

            <a href="{{ route('parent.dashboard', array_merge($childQuery, ['tab' => 'academic'])) }}"
               class="rs-nav-item"
               data-tab-btn="parent"
               data-tab="academic"
               data-tab-title="{{ $tabMeta['academic']['title'] }}"
               data-tab-desc="{{ $tabMeta['academic']['desc'] }}"
               aria-selected="{{ $resolvedTab === 'academic' ? 'true' : 'false' }}"
               onclick="rsSwitchTab('parent','academic',event)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"></path>
                    <path d="M7 14l4-4 3 3 5-6"></path>
                </svg>
                <span>Kehadiran &amp; Nilai</span>
            </a>
        </nav>

        <div class="p-4 border-t border-slate-100 space-y-3">
            <div class="flex items-center gap-3 px-1">
                <div class="rs-avatar">{{ $parentInitials }}</div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $parentName }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $parent['email'] ?? 'Parent Hub' }}</div>
                </div>
            </div>
            <form action="{{ route('auth.logout') }}" method="POST">
                @csrf
                <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm w-full justify-center text-slate-600 hover:text-slate-900">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Area --}}
    <div class="rs-main">
        {{-- Top Bar --}}
        <header class="rs-topbar">
            <div class="px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="rsToggleSidebar()" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 shrink-0" aria-label="Buka menu navigasi">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 id="rs-topbar-title" class="rs-page-title truncate">{{ $currentMeta['title'] }}</h1>
                        <p id="rs-topbar-desc" class="text-xs sm:text-[13px] text-slate-500 truncate">{{ $currentMeta['desc'] }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 ml-auto">
                    @if (count($children) > 1)
                        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-white border border-slate-200/90" role="tablist" aria-label="Pilih anak">
                            @foreach ($children as $ch)
                                <a href="{{ route('parent.dashboard', ['child_id' => $ch['id'], 'tab' => $resolvedTab]) }}"
                                   class="rs-tab !py-1.5 !px-3 !text-xs sm:!text-[13px]"
                                   aria-selected="{{ $activeChild && $activeChild['id'] === $ch['id'] ? 'true' : 'false' }}">
                                    {{ $ch['name'] }}
                                </a>
                            @endforeach
                        </div>
                    @elseif ($activeChild)
                        <span class="rs-tab !py-1.5 !px-3 !text-xs sm:!text-[13px]" aria-selected="true">
                            {{ $activeChild['name'] }}
                        </span>
                    @endif

                    <button type="button" onclick="openModal('linkChildModal')" class="rs-btn rs-btn-outline rs-btn-sm">
                        + Tautkan Anak
                    </button>

                    <span class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200/90 px-3 py-1.5 text-xs font-medium text-slate-600">
                        <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>{{ $todayLabel }}</span>
                    </span>

                    <div class="rs-avatar hidden sm:inline-flex" title="{{ $parentName }}">{{ $parentInitials }}</div>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-[1400px] w-full mx-auto">
            @if (!$activeChild)
                <section class="rs-card max-w-lg mx-auto my-12 text-center py-12 px-6 space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-[#EAF4FF] text-[#1769AA] flex items-center justify-center">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <line x1="19" y1="8" x2="19" y2="14"></line>
                            <line x1="22" y1="11" x2="16" y2="11"></line>
                        </svg>
                    </div>
                    <h2 class="font-display text-xl font-bold text-slate-900">Belum ada akun anak tertaut</h2>
                    <p class="rs-card-desc max-w-sm mx-auto">
                        Masukkan Kode Tautan Anak yang tersedia di Student Hub untuk mulai memantau nilai, kehadiran, dan laporan guru.
                    </p>
                    <div class="pt-2">
                        <button type="button" onclick="openModal('linkChildModal')" class="rs-btn rs-btn-primary">
                            + Tautkan Anak
                        </button>
                    </div>
                </section>
            @else
                {{-- TAB 1: Ringkasan Anak --}}
                <div data-tab-panel="parent" data-tab="home" class="space-y-5 {{ $resolvedTab === 'home' ? '' : 'hidden' }}">
                    {{-- Row 1: Status Perkembangan Anak + Parent Nudge --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        {{-- Left: Status Perkembangan Anak --}}
                        @php
                            if ($featuredReport) {
                                [$statusBadgeCls, $statusBadgeTxt] = $repBadge($featuredReport);
                            } else {
                                $statusBadgeCls = 'rs-badge-neutral';
                                $statusBadgeTxt = 'Stabil';
                            }

                            $headline = match ($riskLevel) {
                                'Tinggi' => $activeChild['name'] . ' membutuhkan pendampingan belajar lebih dekat minggu ini.',
                                'Sedang' => $activeChild['name'] . ' menunjukkan beberapa hal yang perlu dipantau bersama.',
                                default => 'Perkembangan belajar ' . $activeChild['name'] . ' berjalan baik dan stabil.',
                            };

                            $summaryLine = $featuredReport
                                ? 'Laporan terbaru: ' . $featuredReport['title'] . ' (' . ($featuredReport['time_human'] ?? '') . ').'
                                : 'Rata-rata nilai saat ini ' . $avgScore . ' dengan kehadiran ' . $attPercent . '%.';
                        @endphp
                        <section class="rs-card-blue flex flex-col justify-between gap-5">
                            <div class="space-y-3.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="rs-card-title text-slate-900">Status Perkembangan Anak</h2>
                                    <span class="rs-badge {{ $statusBadgeCls }}">{{ $statusBadgeTxt }}</span>
                                </div>
                                <p class="font-display text-lg sm:text-xl font-bold text-slate-900 leading-snug">
                                    {{ $headline }}
                                </p>
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    {{ $summaryLine }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <button type="button" onclick="rsSwitchTab('parent','reports')" class="rs-btn rs-btn-primary">
                                    Lihat Laporan
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                        <polyline points="12 5 19 12 12 19"></polyline>
                                    </svg>
                                </button>
                                @if ($unreadCount > 0)
                                    <span class="text-xs font-medium text-[#1769AA]">
                                        <span class="num">{{ $unreadCount }}</span> laporan menunggu tanggapan
                                    </span>
                                @endif
                            </div>
                        </section>

                        {{-- Right: Parent Nudge --}}
                        <section class="rs-card-yellow flex flex-col gap-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="rs-card-title text-[#92400E]">Parent Nudge</h2>
                                    <p class="text-xs text-[#92400E]/80 italic">Panduan aksi di rumah</p>
                                </div>
                                <span class="rs-badge rs-badge-warning bg-white/80">
                                    <span class="num">{{ $nudgeDone }}/{{ count($nudges) }}</span> selesai
                                </span>
                            </div>

                            <div class="space-y-2.5 flex-1">
                                @forelse (array_slice($nudges, 0, 3) as $ndg)
                                    <form action="{{ route('parent.nudges.toggle', $ndg['key']) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $activeChild['id'] }}">
                                        <button type="submit" class="w-full text-left flex items-start gap-3 p-3 rounded-xl border transition {{ !empty($ndg['done']) ? 'bg-white/70 border-[#8DD6B0]' : 'bg-white border-[#F7C95C]/70 hover:border-[#1769AA]/40' }}">
                                            <span class="mt-0.5 w-5 h-5 rounded-md border-2 flex items-center justify-center shrink-0 text-[11px] font-bold transition {{ !empty($ndg['done']) ? 'bg-[#047857] border-[#047857] text-white' : 'border-amber-400 bg-[#FFFBEB] text-transparent' }}" aria-hidden="true">&#10003;</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-semibold leading-snug {{ !empty($ndg['done']) ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                                    {{ $ndg['title'] }}
                                                </span>
                                                @if (!empty($ndg['detail']))
                                                    <span class="block text-xs text-slate-500 mt-0.5 line-clamp-1" title="{{ $ndg['detail'] }}">
                                                        {{ $ndg['detail'] }}
                                                    </span>
                                                @endif
                                            </span>
                                            @if (!empty($ndg['tag']))
                                                <span class="shrink-0 text-[11px] font-medium px-2 py-0.5 rounded-full bg-amber-100/80 text-[#92400E]">
                                                    {{ $ndg['tag'] }}
                                                </span>
                                            @endif
                                        </button>
                                    </form>
                                @empty
                                    <div class="rounded-xl bg-white/70 border border-[#F7C95C]/60 p-4 text-sm text-[#92400E]/80">
                                        Belum ada panduan pendampingan untuk minggu ini.
                                    </div>
                                @endforelse
                            </div>

                            @if (count($nudges) > 3)
                                <div class="text-right">
                                    <button type="button" onclick="rsSwitchTab('parent','academic')" class="text-xs font-semibold text-[#92400E] hover:underline">
                                        Lihat semua (<span class="num">{{ count($nudges) }}</span> panduan) &rarr;
                                    </button>
                                </div>
                            @endif
                        </section>
                    </div>

                    {{-- Row 2: Merged Nilai Chart + Kehadiran Ring & Terbaru --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        {{-- Left (8 cols): Perkembangan Nilai --}}
                        <section class="rs-card lg:col-span-8 flex flex-col gap-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="rs-card-title">Perkembangan Nilai (KKM <span class="num">{{ $kkm }}</span>)</h2>
                                    <p class="rs-card-desc mt-0.5">Rata-rata nilai seluruh penilaian {{ $activeChild['name'] }}.</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="rs-stat-value num text-[#1769AA]">{{ $avgScore }}</span>
                                    @if ($avgScore >= $kkm)
                                        <span class="rs-badge rs-badge-success">Tuntas KKM</span>
                                    @else
                                        <span class="rs-badge rs-badge-warning">Perlu Ditingkatkan</span>
                                    @endif
                                </div>
                            </div>

                            <div class="h-64 sm:h-72 w-full">
                                <canvas id="parentGradeChart"></canvas>
                            </div>
                        </section>

                        {{-- Right (4 cols): Kehadiran Anak --}}
                        <section class="rs-card lg:col-span-4 flex flex-col gap-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="rs-card-title">Kehadiran Anak</h2>
                                <span class="rs-label num">{{ $attendanceSummary['hadir'] ?? 0 }}/{{ $attendanceSummary['total'] ?? 0 }} hari</span>
                            </div>

                            <div class="flex items-center gap-4 py-1">
                                <div class="relative w-24 h-24 shrink-0">
                                    <svg class="w-full h-full" viewBox="0 0 100 100" aria-label="Persentase kehadiran {{ $attPercent }} persen">
                                        <circle cx="50" cy="50" r="42" fill="none" stroke="#E2E8F0" stroke-width="9"></circle>
                                        <circle cx="50" cy="50" r="42" fill="none" stroke="#8DD6B0" stroke-width="9" stroke-linecap="round"
                                                stroke-dasharray="{{ $attCircumference }}"
                                                stroke-dashoffset="{{ $attDashOffset }}"
                                                transform="rotate(-90 50 50)"></circle>
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="font-display text-lg font-bold num text-[#047857]">{{ $attPercent }}%</span>
                                    </div>
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="text-sm font-semibold text-slate-900">{{ $attendanceSummary['label'] ?? 'Hadir bulan ini' }}</div>
                                    <div class="text-xs text-slate-500 num">{{ $attendanceSummary['hadir'] ?? 0 }}/{{ $attendanceSummary['total'] ?? 0 }} hari</div>
                                    @if (($attendanceSummary['izin'] ?? 0) > 0 || ($attendanceSummary['alpha'] ?? 0) > 0)
                                        <div class="flex flex-wrap gap-2 text-[11px] text-slate-500 pt-0.5">
                                            <span>Izin: <strong class="num text-amber-700">{{ $attendanceSummary['izin'] ?? 0 }}</strong></span>
                                            <span>Alpha: <strong class="num text-rose-600">{{ $attendanceSummary['alpha'] ?? 0 }}</strong></span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="border-t border-slate-100 pt-3 flex-1 flex flex-col">
                                <div class="rs-label mb-1.5">Terbaru</div>
                                <ul class="divide-y divide-slate-100">
                                    @forelse (array_slice($attendance, 0, 5) as $att)
                                        @php $tStr = $formatTime($att['time'] ?? ''); @endphp
                                        <li class="flex items-center justify-between gap-2 py-2 text-sm">
                                            <span class="text-slate-700 num truncate">
                                                {{ $formatShortDate($att['date'] ?? '') }}@if ($tStr !== '') &middot; {{ $tStr }}@endif
                                            </span>
                                            <span class="rs-badge {{ $attBadge($att['status'] ?? '') }} shrink-0">{{ $att['status'] ?? '-' }}</span>
                                        </li>
                                    @empty
                                        <li class="py-3 text-xs text-slate-500">Belum ada catatan kehadiran.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </section>
                    </div>
                </div>

                {{-- TAB 2: Laporan Guru --}}
                <div data-tab-panel="parent" data-tab="reports" class="space-y-5 {{ $resolvedTab === 'reports' ? '' : 'hidden' }}">
                    <section class="rs-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="rs-card-title">Daftar Laporan Guru</h2>
                                <p class="rs-card-desc">Laporan perkembangan belajar {{ $activeChild['name'] }}, diurutkan dari yang terbaru.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($unreadCount > 0)
                                    <span class="rs-badge rs-badge-warning"><span class="num">{{ $unreadCount }}</span> belum dibaca</span>
                                @endif
                                <span class="rs-badge rs-badge-neutral"><span class="num">{{ count($reports) }}</span> laporan</span>
                            </div>
                        </div>

                        <div class="space-y-4">
                            @forelse ($reports as $rep)
                                @php
                                    [$rCls, $rTxt] = $repBadge($rep);
                                    $isHighlighted = $highlightReportId && $highlightReportId === $rep['id'];
                                    $isAck = !empty($rep['parent_acknowledged']);
                                @endphp
                                <details id="report-{{ $rep['id'] }}"
                                         class="group rounded-2xl border bg-white p-4 sm:p-5 transition {{ $isHighlighted ? 'border-[#1769AA] ring-2 ring-[#1769AA]' : 'border-slate-200' }}"
                                         {{ ($isHighlighted || (!$isAck && $loop->first)) ? 'open' : '' }}>
                                    <summary class="cursor-pointer list-none space-y-2">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0 space-y-0.5">
                                                <h3 class="font-display text-base font-bold text-slate-900">{{ $rep['title'] }}</h3>
                                                <div class="text-xs text-slate-500">
                                                    {{ $rep['class_name'] ?? '-' }} &middot; <span class="num">{{ $rep['time_human'] ?? '' }}</span>
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                @if ($isAck)
                                                    <span class="rs-badge rs-badge-success">Sudah Dibaca</span>
                                                @else
                                                    <span class="rs-badge rs-badge-warning">Menunggu Tanggapan</span>
                                                @endif
                                                <span class="rs-badge {{ $rCls }}">{{ $rTxt }}</span>
                                            </div>
                                        </div>
                                        @if (!empty($rep['message']))
                                            <p class="text-sm text-slate-600 leading-relaxed line-clamp-3 group-open:hidden" title="{{ $rep['message'] }}">
                                                {{ $rep['message'] }}
                                            </p>
                                        @endif
                                    </summary>

                                    <div class="mt-4 pt-4 border-t border-slate-100 space-y-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-sm">
                                            <div class="rounded-xl bg-slate-50 p-4 space-y-1">
                                                <div class="rs-label">Pesan Laporan</div>
                                                <p class="text-slate-700 leading-relaxed line-clamp-3" title="{{ $rep['message'] ?? '' }}">{{ $rep['message'] ?? '-' }}</p>
                                            </div>
                                            <div class="rounded-xl bg-[#EAF4FF]/70 p-4 space-y-1">
                                                <div class="rs-label text-[#1769AA]">Langkah Pendampingan di Rumah</div>
                                                <p class="text-slate-700 leading-relaxed">{{ $rep['action_steps'] ?? '-' }}</p>
                                            </div>
                                            @if (!empty($rep['goal']) || !empty($rep['achievement']))
                                                <div class="rounded-xl bg-[#FFFBEB] p-4 space-y-1">
                                                    <div class="rs-label text-[#92400E]">Tujuan</div>
                                                    <p class="text-slate-700 leading-relaxed">{{ $rep['goal'] ?? '-' }}</p>
                                                </div>
                                                <div class="rounded-xl bg-emerald-50/70 p-4 space-y-1">
                                                    <div class="rs-label text-[#047857]">Capaian</div>
                                                    <p class="text-slate-700 leading-relaxed">{{ $rep['achievement'] ?? '-' }}</p>
                                                </div>
                                            @endif
                                        </div>

                                        @if (!empty($rep['teacher_note']))
                                            <div class="rounded-xl bg-sky-50 border border-sky-200/70 px-4 py-3 text-sm text-sky-900">
                                                <strong>Catatan Guru:</strong> {{ $rep['teacher_note'] }}
                                            </div>
                                        @endif

                                        @if ($isAck)
                                            <div class="rounded-xl bg-emerald-50 border border-[#8DD6B0]/60 px-4 py-3 text-sm text-[#047857]">
                                                <strong>Tanggapan Anda:</strong> {{ $rep['parent_reply'] ?? 'Laporan telah dibaca.' }}
                                            </div>
                                        @else
                                            <form action="{{ route('parent.reports.acknowledge', $rep['id']) }}" method="POST" class="flex flex-col sm:flex-row gap-2.5">
                                                @csrf
                                                <input type="text" name="parent_reply" maxlength="300" placeholder="Tulis tanggapan singkat untuk guru (opsional)" class="rs-input flex-1">
                                                <button type="submit" class="rs-btn rs-btn-primary">Konfirmasi Sudah Dibaca</button>
                                            </form>
                                        @endif
                                    </div>
                                </details>
                            @empty
                                <div class="rounded-2xl border border-dashed border-slate-200 p-10 text-center">
                                    <p class="text-sm font-medium text-slate-600">Belum ada laporan guru untuk {{ $activeChild['name'] }}.</p>
                                    <p class="text-xs text-slate-400 mt-1">Laporan yang telah dikirim guru akan muncul di halaman ini.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                </div>

                {{-- TAB 3: Kehadiran & Nilai --}}
                <div data-tab-panel="parent" data-tab="academic" class="space-y-5 {{ $resolvedTab === 'academic' ? '' : 'hidden' }}">
                    {{-- Full Grades Table (DESC) --}}
                    <section class="rs-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="rs-card-title">Daftar Nilai</h2>
                                <p class="rs-card-desc">Seluruh nilai penilaian {{ $activeChild['name'] }} dari yang terbaru (KKM <span class="num">{{ $kkm }}</span>).</p>
                            </div>
                            <span class="rs-badge {{ $avgScore >= $kkm ? 'rs-badge-success' : 'rs-badge-warning' }}">
                                Rata-rata: <span class="num">{{ $avgScore }}</span>
                            </span>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="rs-table">
                                <thead>
                                    <tr>
                                        <th>Penilaian</th>
                                        <th>Kelas / Mata Pelajaran</th>
                                        <th>Tanggal</th>
                                        <th>Nilai</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($grades as $g)
                                        @php
                                            $gScore = (int) ($g['score'] ?? 0);
                                            $gClass = isset($g['class_id']) ? $classesById->get($g['class_id']) : null;
                                            $gSubject = $g['subject'] ?? $g['class_name'] ?? ($gClass['subject'] ?? $gClass['name'] ?? '-');
                                        @endphp
                                        <tr>
                                            <td class="font-semibold text-slate-900">{{ $g['assignment_title'] ?? '-' }}</td>
                                            <td class="text-slate-600">{{ $gSubject }}</td>
                                            <td class="num text-slate-500">{{ $formatFullDate($g['graded_at'] ?? '') }}</td>
                                            <td class="num font-bold {{ $gScore >= $kkm ? 'text-[#047857]' : 'text-[#E11D48]' }}">{{ $gScore }}</td>
                                            <td>
                                                @if ($gScore >= $kkm)
                                                    <span class="rs-badge rs-badge-success">Tuntas</span>
                                                @else
                                                    <span class="rs-badge rs-badge-warning">Perlu Ditingkatkan</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-6 text-slate-500">Belum ada data nilai.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Full Assignments & Progress Table (ASC) --}}
                    <section class="rs-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="rs-card-title">Tugas &amp; Progres</h2>
                                <p class="rs-card-desc">Urutan berdasarkan tenggat pengumpulan terdekat.</p>
                            </div>
                            <span class="rs-badge {{ $pendingCount > 0 ? 'rs-badge-warning' : 'rs-badge-success' }}">
                                <span class="num">{{ $pendingCount }}</span> belum selesai
                            </span>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="rs-table">
                                <thead>
                                    <tr>
                                        <th>Tugas</th>
                                        <th>Jenis</th>
                                        <th>Tenggat</th>
                                        <th>Status</th>
                                        <th>Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($assignments as $a)
                                        @php
                                            $aDone = ($a['progress_status'] ?? '') === 'Selesai';
                                            $aKkm = (int) ($a['kkm'] ?? $kkm);
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="font-semibold text-slate-900">{{ $a['title'] }}</div>
                                                <div class="text-xs text-slate-500">{{ $a['subject'] ?? '-' }}</div>
                                            </td>
                                            <td class="text-slate-600">{{ $a['type'] ?? '-' }}</td>
                                            <td class="num text-slate-600">{{ $formatFullDate($a['due_date'] ?? '') }}</td>
                                            <td>
                                                <span class="rs-badge {{ $aDone ? 'rs-badge-success' : 'rs-badge-warning' }}">{{ $a['progress_status'] ?? 'Belum Mulai' }}</span>
                                            </td>
                                            <td class="num font-semibold {{ $a['score'] !== null ? ((int) $a['score'] >= $aKkm ? 'text-[#047857]' : 'text-[#E11D48]') : 'text-slate-400' }}">
                                                {{ $a['score'] !== null ? $a['score'] : '—' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-6 text-slate-500">Belum ada tugas tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Full Attendance Table (DESC) --}}
                    <section class="rs-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="rs-card-title">Riwayat Kehadiran</h2>
                                <p class="rs-card-desc">Catatan kehadiran kronologis dari yang terbaru.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rs-badge rs-badge-success">Hadir: <span class="num">{{ $attendanceSummary['hadir'] ?? 0 }}</span></span>
                                <span class="rs-badge rs-badge-warning">Izin: <span class="num">{{ $attendanceSummary['izin'] ?? 0 }}</span></span>
                                <span class="rs-badge rs-badge-danger">Alpha: <span class="num">{{ $attendanceSummary['alpha'] ?? 0 }}</span></span>
                            </div>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="rs-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Waktu</th>
                                        <th>Kelas</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($attendance as $att)
                                        @php $tStr = $formatTime($att['time'] ?? ''); @endphp
                                        <tr>
                                            <td class="num font-medium text-slate-900">{{ $formatFullDate($att['date'] ?? '') }}</td>
                                            <td class="num text-slate-600">{{ $tStr !== '' ? $tStr : '—' }}</td>
                                            <td class="text-slate-700">{{ $att['class_name'] ?? '-' }}</td>
                                            <td>
                                                <span class="rs-badge {{ $attBadge($att['status'] ?? '') }}">{{ $att['status'] ?? '-' }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-6 text-slate-500">Belum ada catatan kehadiran.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- All Parent Nudge Items (when more than 3) --}}
                    @if (count($nudges) > 3)
                        <section class="rs-card-yellow space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="rs-card-title text-[#92400E]">Semua Parent Nudge</h2>
                                    <p class="text-xs text-[#92400E]/80 italic">Daftar lengkap panduan aksi di rumah untuk {{ $activeChild['name'] }}.</p>
                                </div>
                                <span class="rs-badge rs-badge-warning bg-white/80">
                                    <span class="num">{{ $nudgeDone }}/{{ count($nudges) }}</span> selesai
                                </span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach ($nudges as $ndg)
                                    <form action="{{ route('parent.nudges.toggle', $ndg['key']) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $activeChild['id'] }}">
                                        <button type="submit" class="w-full h-full text-left flex items-start gap-3 p-3.5 rounded-xl border transition {{ !empty($ndg['done']) ? 'bg-white/70 border-[#8DD6B0]' : 'bg-white border-[#F7C95C]/70 hover:border-[#1769AA]/40' }}">
                                            <span class="mt-0.5 w-5 h-5 rounded-md border-2 flex items-center justify-center shrink-0 text-[11px] font-bold transition {{ !empty($ndg['done']) ? 'bg-[#047857] border-[#047857] text-white' : 'border-amber-400 bg-[#FFFBEB] text-transparent' }}" aria-hidden="true">&#10003;</span>
                                            <span class="min-w-0 flex-1">
                                                @if (!empty($ndg['tag']))
                                                    <span class="inline-block text-[11px] font-medium px-2 py-0.5 rounded-full bg-amber-100/80 text-[#92400E] mb-1">{{ $ndg['tag'] }}</span>
                                                @endif
                                                <span class="block text-sm font-semibold leading-snug {{ !empty($ndg['done']) ? 'line-through text-slate-400' : 'text-slate-900' }}">{{ $ndg['title'] }}</span>
                                                @if (!empty($ndg['detail']))
                                                    <span class="block text-xs text-slate-500 mt-0.5 leading-relaxed">{{ $ndg['detail'] }}</span>
                                                @endif
                                            </span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>
            @endif
        </main>
    </div>
</div>

{{-- Modal Tautkan Anak --}}
<div id="linkChildModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-5 bg-slate-900/40 backdrop-blur-sm" onclick="if (event.target === this) closeModal('linkChildModal')">
    <div class="rs-card w-full max-w-md space-y-4 shadow-xl">
        <div class="flex items-center justify-between gap-3">
            <h2 class="rs-card-title">Tautkan Anak</h2>
            <button type="button" onclick="closeModal('linkChildModal')" class="w-8 h-8 rounded-lg inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 text-xl leading-none" aria-label="Tutup modal">&times;</button>
        </div>
        <p class="rs-card-desc">Masukkan Kode Tautan Anak yang tersedia di Student Hub anak.</p>
        <form action="{{ route('parent.link-child') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="parent_code" required maxlength="20" placeholder="WALI-XXXX" class="rs-input num uppercase">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Tautkan</button>
        </form>
    </div>
</div>

@if ($activeChild)
@push('scripts')
<script>
    renderSmoothLineChart(
        'parentGradeChart',
        @json($gradeChart['labels'] ?? []),
        @json($gradeChart['scores'] ?? []),
        {
            label: 'Nilai',
            color: '#1769AA',
            kkm: @json($kkm),
            max: 100,
            showPointLabels: true
        }
    );

    @if ($highlightReportId)
        (function () {
            const target = document.getElementById(@json('report-' . $highlightReportId));
            if (target) {
                target.setAttribute('open', '');
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        })();
    @endif
</script>
@endpush
@endif
@endsection
