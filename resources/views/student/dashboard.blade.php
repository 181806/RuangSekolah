@extends('layouts.app')

@section('title', 'Student Hub — RuangSekolah SMK 1')
@section('meta_description', 'Student Hub RuangSekolah: Smart Attendance, Smart Scheduler, progres tugas, nilai, dan Reflection Check-in.')

@php
    $tab = in_array($activeTab, ['today', 'tasks', 'feedback'], true) ? $activeTab : 'today';
    $today = \Carbon\Carbon::today();
    $pendingClasses = array_values(array_filter($classes, fn ($c) => !in_array($c['id'], $checkedInTodayClassIds, true)));
    $attBadge = fn ($s) => match ($s) { 'Hadir' => 'rs-badge-success', 'Izin', 'Sakit' => 'rs-badge-warning', 'Alpha' => 'rs-badge-danger', default => 'rs-badge-neutral' };
    $stages = ['Belum Mulai', 'Dikerjakan', 'Selesai'];
    $gradedCount = count($grades);
    $tuntasCount = count(array_filter($grades, fn ($g) => (int) $g['score'] >= 75));
    $hasAttChart = !empty($attChart['labels'] ?? []);
@endphp

@section('content')
<div class="min-h-screen pb-16">
    {{-- Header --}}
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/70">
        <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
                <span class="hidden sm:inline border-l border-slate-200 pl-3 text-xs font-medium text-slate-500">SMK 1 &middot; Student Hub</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                @if (!empty($student['parent_link_code']))
                    <div class="hidden md:flex items-center gap-2 pl-3 pr-1.5 py-1 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <span class="text-slate-500 font-medium">Kode Orang Tua</span>
                        <strong class="num font-mono text-slate-900">{{ $student['parent_link_code'] }}</strong>
                        <button type="button" onclick="copyText('{{ $student['parent_link_code'] }}', this)" class="rs-btn rs-btn-ghost rs-btn-sm">Salin</button>
                    </div>
                @endif
                <button type="button" id="btn-open-join" onclick="openModal('modal-join-class')" class="rs-btn rs-btn-primary rs-btn-sm">+ Gabung Kelas</button>
                <form action="{{ route('auth.logout') }}" method="POST">@csrf
                    <button type="submit" id="btn-logout" class="rs-btn rs-btn-outline rs-btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 pt-8 space-y-6">
        {{-- Greeting + stat strip --}}
        <section class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 rs-fade-up">
            <div>
                <span class="rs-label">Student Hub</span>
                <h1 class="rs-page-title mt-1">Halo, {{ $student['name'] }}</h1>
            </div>
            <div class="grid grid-cols-3 gap-3 sm:gap-5 w-full lg:w-auto">
                <div class="rs-card px-5 py-4">
                    <div class="rs-label">Rata-rata Nilai</div>
                    <div class="rs-stat-value num {{ $metrics['avg_score'] >= 75 ? 'text-brand' : 'text-rose-600' }}">{{ $metrics['avg_score'] }}</div>
                </div>
                <div class="rs-card px-5 py-4">
                    <div class="rs-label">Kehadiran</div>
                    <div class="rs-stat-value num text-emerald-600">{{ $metrics['attendance_rate'] }}%</div>
                </div>
                <div class="rs-card px-5 py-4">
                    <div class="rs-label">Tugas Selesai</div>
                    <div class="rs-stat-value num text-slate-900">{{ $metrics['completed_tasks'] }}<span class="text-slate-400 text-base">/{{ $metrics['total_tasks'] }}</span></div>
                </div>
            </div>
        </section>

        {{-- Tabs --}}
        <nav class="flex flex-wrap gap-2 border-b border-slate-200/70 pb-px" role="tablist">
            <a href="{{ route('student.dashboard', ['tab' => 'today']) }}" id="tab-today" role="tab" class="rs-tab" data-tab-btn="student" data-tab="today" aria-selected="{{ $tab === 'today' ? 'true' : 'false' }}" onclick="event.preventDefault(); rsSwitchTab('student','today')">Hari Ini</a>
            <a href="{{ route('student.dashboard', ['tab' => 'tasks']) }}" id="tab-tasks" role="tab" class="rs-tab" data-tab-btn="student" data-tab="tasks" aria-selected="{{ $tab === 'tasks' ? 'true' : 'false' }}" onclick="event.preventDefault(); rsSwitchTab('student','tasks')">Tugas &amp; Nilai</a>
            <a href="{{ route('student.dashboard', ['tab' => 'feedback']) }}" id="tab-feedback" role="tab" class="rs-tab" data-tab-btn="student" data-tab="feedback" aria-selected="{{ $tab === 'feedback' ? 'true' : 'false' }}" onclick="event.preventDefault(); rsSwitchTab('student','feedback')">
                Masukan &amp; Refleksi
                @if (count($reports) > 0)<span class="rs-tab-count num">{{ count($reports) }}</span>@endif
            </a>
        </nav>

        {{-- ============ TAB: HARI INI ============ --}}
        <section data-tab-panel="student" data-tab="today" class="{{ $tab === 'today' ? '' : 'hidden' }} space-y-6">
            <div class="grid lg:grid-cols-12 gap-6">
                {{-- Smart Attendance --}}
                <div class="lg:col-span-5 rs-card p-6 space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="rs-card-title">Smart Attendance</h2>
                            <p class="rs-card-desc">Presensi 1 klik untuk kelas hari ini.</p>
                        </div>
                        <span class="rs-badge {{ count($pendingClasses) ? 'rs-badge-warning' : 'rs-badge-success' }} num">{{ count($classes) - count($pendingClasses) }}/{{ count($classes) }} tercatat</span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($pendingClasses as $cls)
                            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/60">
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $cls['name'] }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ $cls['subject'] ?? '' }}</div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <form action="{{ route('student.attendance.checkin') }}" method="POST">@csrf
                                        <input type="hidden" name="class_id" value="{{ $cls['id'] }}">
                                        <input type="hidden" name="status" value="Hadir">
                                        <button type="submit" class="rs-btn rs-btn-success rs-btn-sm">Hadir</button>
                                    </form>
                                    <form action="{{ route('student.attendance.checkin') }}" method="POST">@csrf
                                        <input type="hidden" name="class_id" value="{{ $cls['id'] }}">
                                        <input type="hidden" name="status" value="Izin">
                                        <input type="hidden" name="note" value="Izin berhalangan hadir.">
                                        <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm">Izin</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-medium text-emerald-700">Semua kelas hari ini sudah tercatat.</div>
                        @endforelse
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-2">
                        <div class="rs-label">Riwayat Terbaru</div>
                        @forelse (array_slice($attendance, 0, 5) as $att)
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <div class="min-w-0">
                                    <span class="font-medium text-slate-800 truncate">{{ $att['class_name'] }}</span>
                                    <span class="num text-xs text-slate-400 ml-1">{{ $att['date'] }} {{ $att['time'] ?? '' }}</span>
                                </div>
                                <span class="rs-badge {{ $attBadge($att['status']) }}">{{ $att['status'] }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">Belum ada riwayat presensi.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Smart Scheduler --}}
                <div class="lg:col-span-7 rs-card p-6 space-y-5">
                    <div class="min-w-0">
                        <h2 class="rs-card-title">Smart Scheduler</h2>
                        <p class="rs-card-desc">Prioritas belajar disusun otomatis dari nilai dan tenggat.</p>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($priorityTasks as $pt)
                            <div class="p-4 rounded-xl border border-slate-200/80 bg-white flex items-start justify-between gap-3 hover:border-brand-100 transition">
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-slate-900">{{ $pt['title'] }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5 line-clamp-1" title="{{ $pt['reason'] }}">{{ $pt['reason'] }}</div>
                                    <div class="num text-xs font-semibold text-brand mt-1.5">{{ $pt['slot'] }}</div>
                                </div>
                                <span class="rs-badge {{ $pt['priority'] === 'Tinggi' ? 'rs-badge-danger' : 'rs-badge-warning' }} shrink-0">{{ $pt['priority'] }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">Tidak ada prioritas mendesak.</p>
                        @endforelse
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-2.5">
                        <div class="rs-label">Aktivitas Pribadi</div>
                        @foreach ($activities as $act)
                            <form action="{{ route('student.scheduler.toggle', $act['id']) }}" method="POST" class="flex items-center justify-between gap-3 p-3 rounded-xl border {{ $act['completed'] ? 'bg-emerald-50/50 border-emerald-100' : 'bg-slate-50/60 border-slate-200/80' }}">
                                @csrf
                                <div class="min-w-0">
                                    <div class="text-sm font-medium truncate {{ $act['completed'] ? 'line-through text-slate-400' : 'text-slate-900' }}">{{ $act['title'] }}</div>
                                    <div class="text-xs text-slate-500"><span class="num">{{ $act['time_slot'] }}</span> &middot; {{ $act['category'] }}</div>
                                </div>
                                <button type="submit" class="rs-btn rs-btn-sm {{ $act['completed'] ? 'rs-btn-success' : 'rs-btn-outline' }}">{{ $act['completed'] ? 'Selesai' : 'Tandai Selesai' }}</button>
                            </form>
                        @endforeach

                        <form action="{{ route('student.scheduler.activity') }}" method="POST" class="grid sm:grid-cols-[1.4fr_1fr_1fr_auto] gap-2 pt-1">
                            @csrf
                            <input type="text" name="title" required placeholder="Tambah aktivitas/les..." class="rs-input">
                            <input type="text" name="time_slot" required placeholder="Waktu (cth: Kamis 16:00)" class="rs-input">
                            <input type="text" name="category" value="Aktivitas Pribadi" required class="rs-input">
                            <button type="submit" class="rs-btn rs-btn-primary">Tambah</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============ TAB: TUGAS & NILAI ============ --}}
        <section data-tab-panel="student" data-tab="tasks" class="{{ $tab === 'tasks' ? '' : 'hidden' }} space-y-6">
            <div class="grid lg:grid-cols-12 gap-6">
                {{-- Progress tracker --}}
                <div class="lg:col-span-7 rs-card p-6 space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="rs-card-title">Progres Tugas</h2>
                            <p class="rs-card-desc">Tenggat terdekat di urutan teratas.</p>
                        </div>
                        <span class="rs-badge rs-badge-info num">{{ $metrics['completed_tasks'] }}/{{ $metrics['total_tasks'] }} selesai</span>
                    </div>

                    <div class="space-y-4">
                        @forelse ($assignments as $a)
                            @php
                                $stageIdx = array_search($a['progress_status'], $stages, true);
                                $stageIdx = $stageIdx === false ? 0 : $stageIdx;
                                $done = $a['progress_status'] === 'Selesai';
                                $daysLeft = null;
                                try { $daysLeft = $today->diffInDays(\Carbon\Carbon::parse($a['due_date'])->startOfDay(), false); } catch (\Throwable $e) {}
                                $overdue = !$done && $daysLeft !== null && $daysLeft < 0;
                            @endphp
                            <div class="p-5 rounded-xl border {{ $overdue ? 'border-rose-200 bg-rose-50/30' : 'border-slate-200/80 bg-white' }} space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="text-xs font-semibold text-brand">{{ $a['subject'] }} &middot; {{ $a['type'] ?? 'Tugas' }}</span>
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

                                {{-- Stepper --}}
                                <ol class="flex items-center gap-2">
                                    @foreach ($stages as $i => $st)
                                        <li class="flex items-center gap-2 {{ $i < 2 ? 'flex-1' : '' }}">
                                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold num shrink-0 {{ $i <= $stageIdx ? ($done ? 'bg-emerald-500 text-white' : 'bg-brand text-white') : 'bg-slate-100 text-slate-400' }}">{{ $i < $stageIdx || $done ? '✓' : $i + 1 }}</span>
                                            <span class="text-xs font-medium whitespace-nowrap {{ $i <= $stageIdx ? 'text-slate-900' : 'text-slate-400' }}">{{ $st }}</span>
                                            @if ($i < 2)
                                                <span class="flex-1 h-0.5 rounded-full {{ $i < $stageIdx ? ($done ? 'bg-emerald-400' : 'bg-brand') : 'bg-slate-200' }}"></span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>

                                @if ($a['grade'])
                                    @php $pass = $a['grade']['score'] >= ($a['kkm'] ?? 75); @endphp
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="text-slate-600">Nilai <strong class="num text-slate-900">{{ $a['grade']['score'] }}</strong> <span class="num text-slate-400">/ KKM {{ $a['kkm'] ?? 75 }}</span></span>
                                        <span class="rs-badge {{ $pass ? 'rs-badge-success' : 'rs-badge-danger' }}">{{ $pass ? 'Tuntas' : 'Perlu Latihan' }}</span>
                                    </div>
                                @endif

                                <form action="{{ route('student.assignments.progress', $a['id']) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="status" class="rs-input w-auto">
                                        @foreach ($stages as $st)
                                            <option value="{{ $st }}" {{ $a['progress_status'] === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="note" value="{{ $a['submission']['note'] ?? '' }}" placeholder="Catatan progres..." class="rs-input flex-1 min-w-[10rem]">
                                    <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm">Simpan</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">Belum ada tugas.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Grades --}}
                <div class="lg:col-span-5 space-y-6">
                    <div class="rs-card p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="rs-card-title">Statistik Nilai</h2>
                            <span class="rs-badge rs-badge-neutral num">KKM 75</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <div class="rs-label">Rata-rata</div>
                                <div class="rs-stat-value num {{ $metrics['avg_score'] >= 75 ? 'text-brand' : 'text-rose-600' }}">{{ $metrics['avg_score'] }}</div>
                            </div>
                            <div>
                                <div class="rs-label">Tuntas</div>
                                <div class="rs-stat-value num text-emerald-600">{{ $tuntasCount }}</div>
                            </div>
                            <div>
                                <div class="rs-label">Di Bawah KKM</div>
                                <div class="rs-stat-value num {{ $gradedCount - $tuntasCount ? 'text-rose-600' : 'text-slate-400' }}">{{ $gradedCount - $tuntasCount }}</div>
                            </div>
                        </div>
                        <div class="h-60"><canvas id="studentGradeChart"></canvas></div>
                    </div>

                    @if ($hasAttChart)
                        <div class="rs-card p-6 space-y-4">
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
        <section data-tab-panel="student" data-tab="feedback" class="{{ $tab === 'feedback' ? '' : 'hidden' }} space-y-6">
            <div class="grid lg:grid-cols-12 gap-6">
                {{-- Reports --}}
                <div class="lg:col-span-7 rs-card p-6 space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="rs-card-title">Masukan Guru</h2>
                            <p class="rs-card-desc">Laporan analisis belajar terbaru dari guru.</p>
                        </div>
                        <span class="rs-badge rs-badge-info num">{{ count($reports) }} laporan</span>
                    </div>

                    <div class="space-y-4">
                        @forelse ($reports as $rep)
                            @php $approved = $rep['status'] === 'approved'; @endphp
                            <article class="p-5 rounded-xl border border-slate-200/80 bg-white space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rs-badge {{ $approved ? 'rs-badge-success' : 'rs-badge-danger' }}">{{ $approved ? 'Terverifikasi Guru' : 'Belum Diverifikasi Guru' }}</span>
                                    <span class="num text-xs text-slate-400">{{ $rep['time_human'] }}</span>
                                </div>
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">{{ $rep['title'] }}</h3>
                                    <div class="text-xs text-slate-500">{{ $rep['class_name'] }}</div>
                                </div>
                                <p class="text-sm text-slate-600 line-clamp-2" title="{{ $rep['message'] }}">{{ $rep['message'] }}</p>
                                @if (!empty($rep['action_steps']))
                                    <div class="p-3 rounded-lg bg-brand-50/70 text-sm">
                                        <div class="rs-label text-brand">Langkah Belajar</div>
                                        <div class="text-slate-700 mt-0.5">{{ $rep['action_steps'] }}</div>
                                    </div>
                                @endif
                                @if (!empty($rep['teacher_note']))
                                    <div class="text-sm text-slate-600 border-l-2 border-emerald-300 pl-3"><span class="font-semibold text-slate-800">Catatan Guru:</span> {{ $rep['teacher_note'] }}</div>
                                @endif
                            </article>
                        @empty
                            <p class="text-sm text-slate-400">Belum ada masukan dari guru.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Reflection --}}
                <div class="lg:col-span-5 space-y-6">
                    <div class="rs-card p-6 space-y-4">
                        <div class="min-w-0">
                            <h2 class="rs-card-title">Reflection Check-in</h2>
                            <p class="rs-card-desc">Ceritakan kondisi belajarmu hari ini.</p>
                        </div>
                        <form action="{{ route('student.reflection.store') }}" method="POST" class="space-y-3">
                            @csrf
                            <select name="class_id" required class="rs-input">
                                @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
                            </select>
                            <div class="grid grid-cols-2 gap-2">
                                <select name="mood" class="rs-input">
                                    <option value="Semangat">Semangat</option><option value="Fokus">Fokus</option><option value="Lelah">Lelah</option><option value="Butuh Bantuan">Butuh Bantuan</option>
                                </select>
                                <select name="understanding" class="rs-input">
                                    @for ($u = 5; $u >= 1; $u--)<option value="{{ $u }}">Paham {{ $u }}/5</option>@endfor
                                </select>
                            </div>
                            <textarea name="note" required rows="3" placeholder="Materi apa yang sudah dikuasai atau masih perlu dibantu?" class="rs-input"></textarea>
                            <button type="submit" class="rs-btn rs-btn-primary w-full">Kirim Refleksi</button>
                        </form>
                    </div>

                    <div class="rs-card p-6 space-y-3">
                        <h2 class="rs-card-title">Riwayat Refleksi</h2>
                        @forelse (array_slice($reflections, 0, 6) as $ref)
                            @php $needHelp = $ref['mood'] === 'Butuh Bantuan' || (int) $ref['understanding'] <= 2; @endphp
                            <div class="py-2.5 border-b border-slate-100 last:border-0 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-medium text-slate-800 truncate">{{ $ref['class_name'] }}</span>
                                    <span class="num text-xs text-slate-400 shrink-0">{{ $ref['time_human'] }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rs-badge {{ $needHelp ? 'rs-badge-danger' : ($ref['mood'] === 'Lelah' ? 'rs-badge-warning' : 'rs-badge-success') }}">{{ $ref['mood'] }}</span>
                                    <span class="num text-xs text-slate-500">Paham {{ $ref['understanding'] }}/5</span>
                                </div>
                                <p class="text-xs text-slate-500 line-clamp-1" title="{{ $ref['note'] }}">{{ $ref['note'] }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">Belum ada refleksi.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

{{-- Join class modal --}}
<div id="modal-join-class" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal('modal-join-class')"></div>
    <div class="relative rs-card p-6 w-full max-w-sm space-y-4 rs-fade-up">
        <div class="flex items-center justify-between">
            <h2 class="rs-card-title">Gabung Kelas</h2>
            <button type="button" onclick="closeModal('modal-join-class')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form action="{{ route('student.classes.join') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="class_code" required placeholder="RS-XXXX" class="rs-input num font-mono uppercase tracking-wider">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Gabung</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    renderSmoothLineChart('studentGradeChart', @json($gradeChart['labels']), @json($gradeChart['scores']), {
        label: 'Nilai Saya', color: '#004A99', kkm: 75, max: 100
    });
    @if ($hasAttChart)
    renderSmoothLineChart('studentAttChart', @json($attChart['labels']), @json($attChart['values'] ?? []), {
        label: 'Kehadiran (%)', color: '#0EA5E9', max: 100,
        fillTop: 'rgba(14, 165, 233, 0.18)', fillBottom: 'rgba(14, 165, 233, 0)'
    });
    @endif
</script>
@endpush
@endsection
