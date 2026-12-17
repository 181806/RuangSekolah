@extends('layouts.app')

@section('title', 'Teacher Hub — RuangSekolah SMK 1')
@section('meta_description', 'Teacher Hub RuangSekolah: verifikasi risiko, kelola kelas, tugas, nilai, dan kehadiran siswa.')

@section('content')
@php
    $tabs = [
        ['id' => 'overview', 'label' => 'Beranda', 'count' => null],
        ['id' => 'verification', 'label' => 'Verifikasi Risiko', 'count' => $metrics['pending_reports'] ?: null],
        ['id' => 'classes', 'label' => 'Kelas & Tugas', 'count' => null],
        ['id' => 'monitoring', 'label' => 'Kehadiran & Catatan', 'count' => null],
    ];
    $riskBadge = fn ($lvl) => match ($lvl) {
        'Tinggi' => 'rs-badge-danger',
        'Sedang' => 'rs-badge-warning',
        default => 'rs-badge-success',
    };
    $classNameById = array_column($classes, 'name', 'id');
    $attBadge = fn ($s) => match ($s) {
        'Hadir' => 'rs-badge-success',
        'Izin' => 'rs-badge-warning',
        default => 'rs-badge-danger',
    };
@endphp

{{-- Header --}}
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/80">
    <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('landing') }}" class="shrink-0">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
            </a>
            <span class="hidden sm:inline border-l border-slate-200 pl-3 text-xs font-medium text-slate-500">SMK 1 · Teacher Hub</span>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden md:block text-right leading-tight">
                <div class="text-sm font-semibold text-slate-900 truncate max-w-[200px]">{{ $teacher['name'] }}</div>
                <div class="text-xs text-slate-500 truncate max-w-[200px]">{{ $teacher['email'] }}</div>
            </div>
            <form action="{{ route('auth.logout') }}" method="POST">
                @csrf
                <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 py-6 sm:py-8 space-y-6">
    {{-- Title + Tabs --}}
    <div class="flex flex-col gap-4">
        <h1 class="rs-page-title">Teacher Hub</h1>
        <nav class="flex flex-wrap gap-2 border-b border-slate-200/80 pb-px" role="tablist" aria-label="Navigasi Teacher Hub">
            @foreach ($tabs as $t)
                <a href="{{ route('teacher.dashboard', ['tab' => $t['id']]) }}"
                   id="tab-btn-{{ $t['id'] }}"
                   role="tab"
                   class="rs-tab"
                   data-tab-btn="teacher" data-tab="{{ $t['id'] }}"
                   aria-selected="{{ $activeTab === $t['id'] ? 'true' : 'false' }}"
                   onclick="event.preventDefault(); rsSwitchTab('teacher', '{{ $t['id'] }}')">
                    {{ $t['label'] }}
                    @if ($t['count'])
                        <span class="rs-tab-count num">{{ $t['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    {{-- ============ 1. BERANDA ============ --}}
    <section data-tab-panel="teacher" data-tab="overview" class="space-y-6 rs-fade-up {{ $activeTab === 'overview' ? '' : 'hidden' }}">
        @if ($metrics['pending_reports'] > 0)
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-xl num">{{ $metrics['pending_reports'] }}</div>
                    <div>
                        <div class="font-display font-bold text-slate-900">Laporan menunggu verifikasi Anda</div>
                        <div class="text-sm text-amber-800">Tinjau sebelum batas 48 jam terlewati.</div>
                    </div>
                </div>
                <button type="button" id="btn-review-now" onclick="rsSwitchTab('teacher', 'verification')" class="rs-btn rs-btn-warning">Tinjau Sekarang</button>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rs-card">
                <div class="rs-label">Total Kelas</div>
                <div class="rs-stat-value num text-brand mt-1">{{ $metrics['total_classes'] }}</div>
            </div>
            <div class="rs-card">
                <div class="rs-label">Total Siswa</div>
                <div class="rs-stat-value num text-slate-900 mt-1">{{ $metrics['total_students'] }}</div>
            </div>
            <div class="rs-card">
                <div class="rs-label">Rata-rata Nilai</div>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="rs-stat-value num {{ $metrics['overall_avg'] >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $metrics['overall_avg'] }}</span>
                    <span class="rs-badge {{ $metrics['overall_avg'] >= 75 ? 'rs-badge-success' : 'rs-badge-danger' }}">{{ $metrics['overall_avg'] >= 75 ? 'Tuntas KKM' : 'Di Bawah KKM' }}</span>
                </div>
            </div>
            <div class="rs-card">
                <div class="rs-label">Siswa Risiko Tinggi</div>
                <div class="rs-stat-value num {{ $metrics['high_risk_count'] > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">{{ $metrics['high_risk_count'] }}</div>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 rs-card space-y-4">
                <div>
                    <h2 class="rs-card-title">Performa Rata-rata Kelas</h2>
                    <p class="rs-card-desc">Rata-rata nilai per kelas dibandingkan KKM <span class="num">75</span>.</p>
                </div>
                <div class="h-72"><canvas id="teacherOverviewChart"></canvas></div>
            </div>
            <div class="lg:col-span-5 rs-card space-y-4">
                <div>
                    <h2 class="rs-card-title">Ringkasan Kelas</h2>
                    <p class="rs-card-desc">Siswa, nilai rata-rata, dan risiko per kelas.</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($classSummaries as $cs)
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 truncate">{{ $cs['name'] }}</div>
                                <div class="text-xs text-slate-500 truncate"><span class="num">{{ $cs['student_count'] }}</span> siswa · {{ $cs['schedule'] }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="num text-sm {{ $cs['avg_score'] >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $cs['avg_score'] }}</span>
                                @if ($cs['high_risk_count'] > 0)
                                    <span class="rs-badge rs-badge-danger"><span class="num">{{ $cs['high_risk_count'] }}</span>&nbsp;Risiko Tinggi</span>
                                @else
                                    <span class="rs-badge rs-badge-success">Aman</span>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-400">Belum ada kelas.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Analytics drill-down --}}
        <div class="rs-card space-y-5" id="analitik-siswa">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="rs-card-title">Analitik Siswa</h2>
                    <p class="rs-card-desc">Pilih kelas dan siswa untuk melihat detail risiko.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($classes as $cls)
                        <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $cls['id']]) }}#analitik-siswa"
                           class="rs-btn rs-btn-sm {{ ($selectedClass && $selectedClass['id'] === $cls['id']) ? 'rs-btn-primary' : 'rs-btn-ghost' }}">
                            {{ $cls['name'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-4 space-y-2 max-h-[460px] overflow-y-auto pr-1">
                    @forelse ($classStudents as $cs)
                        <a href="{{ route('teacher.dashboard', ['tab' => 'overview', 'class_id' => $selectedClass['id'], 'student_id' => $cs['id']]) }}#analitik-siswa"
                           class="block p-3.5 rounded-xl border transition {{ ($selectedStudent && $selectedStudent['id'] === $cs['id']) ? 'border-brand bg-brand-50' : 'border-slate-200/80 hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-slate-900 truncate">{{ $cs['name'] }}</span>
                                <span class="rs-badge {{ $riskBadge($cs['risk']['risk_level']) }}">Risiko {{ $cs['risk']['risk_level'] }}</span>
                            </div>
                            <div class="grid grid-cols-3 gap-1 mt-2 text-xs text-slate-500">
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
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900">{{ $selectedStudent['name'] }}</h3>
                                    <div class="text-xs text-slate-500">{{ $selectedClass['name'] ?? '-' }} · Indeks Komposit <span class="num text-slate-800">{{ $selectedStudentRisk['composite_index'] }}/100</span></div>
                                </div>
                                <span class="rs-badge {{ $riskBadge($selectedStudentRisk['risk_level']) }}">Risiko {{ $selectedStudentRisk['risk_level'] }}</span>
                            </div>
                            <div class="grid md:grid-cols-2 gap-5">
                                <div class="space-y-2">
                                    <div class="flex items-baseline justify-between">
                                        <span class="rs-label">Nilai (KKM <span class="num">75</span>)</span>
                                        <span class="num text-brand">{{ $selectedStudentRisk['avg_score'] }}</span>
                                    </div>
                                    <div class="h-48"><canvas id="drillGradeChart"></canvas></div>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex items-baseline justify-between">
                                        <span class="rs-label">Kehadiran</span>
                                        <span class="num text-sky-600">{{ $selectedStudentRisk['attendance_rate'] }}%</span>
                                    </div>
                                    <div class="h-48"><canvas id="drillAttChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="h-full min-h-[200px] flex items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">Pilih siswa untuk melihat analitik.</div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ============ 2. VERIFIKASI RISIKO ============ --}}
    <section data-tab-panel="teacher" data-tab="verification" class="space-y-6 rs-fade-up {{ $activeTab === 'verification' ? '' : 'hidden' }}">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-lg font-bold text-slate-900">Antrean Verifikasi</h2>
                <span class="rs-badge rs-badge-warning"><span class="num">{{ $metrics['pending_reports'] }}</span>&nbsp;Menunggu</span>
            </div>
            <div class="flex flex-wrap gap-2">
                <form action="{{ route('teacher.reports.check-escalation') }}" method="POST">
                    @csrf
                    <button type="submit" id="btn-check-escalation" class="rs-btn rs-btn-outline rs-btn-sm">Cek Eskalasi &gt;<span class="num">48</span> Jam</button>
                </form>
                <button type="button" id="btn-open-report" onclick="openModal('modal-report')" class="rs-btn rs-btn-primary rs-btn-sm">+ Tulis Laporan</button>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-5">
            @forelse ($allReports as $rep)
                @php
                    $isOpen = in_array($rep['status'], ['pending', 'escalated'], true);
                    [$stClass, $stLabel] = match ($rep['status']) {
                        'pending' => ['rs-badge-warning', 'Sisa ' . $rep['hours_remaining'] . ' jam'],
                        'escalated' => ['rs-badge-danger', 'Belum Diverifikasi Guru'],
                        'approved' => ['rs-badge-success', 'Terverifikasi Guru'],
                        default => ['rs-badge-neutral', 'Dibatalkan'],
                    };
                @endphp
                <article class="rs-card flex flex-col gap-4 {{ $rep['status'] === 'escalated' ? 'ring-1 ring-rose-200' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $rep['student_name'] }}</div>
                            <div class="text-xs text-slate-500 truncate">{{ $rep['class_name'] }} · {{ $rep['created_human'] }}</div>
                        </div>
                        <div class="flex flex-wrap justify-end gap-1.5 shrink-0">
                            @if (!empty($rep['risk_level']))
                                <span class="rs-badge {{ $riskBadge($rep['risk_level']) }}">Risiko {{ $rep['risk_level'] }}</span>
                            @endif
                            <span class="rs-badge {{ $stClass }} {{ $rep['status'] === 'pending' ? 'num' : '' }}">{{ $stLabel }}</span>
                        </div>
                    </div>

                    <div>
                        <h3 class="font-bold text-slate-900">{{ $rep['title'] }}</h3>
                        <p class="text-sm text-slate-600 mt-1 line-clamp-2" title="{{ $rep['message'] }}">{{ $rep['message'] }}</p>
                    </div>

                    <div class="rounded-xl bg-brand-50/60 border border-brand-100 px-3.5 py-2.5 text-sm">
                        <span class="rs-label">Tindak Lanjut</span>
                        <p class="text-slate-700 line-clamp-2" title="{{ $rep['action_steps'] }}">{{ $rep['action_steps'] }}</p>
                    </div>

                    @if (!empty($rep['teacher_note']))
                        <p class="text-xs text-slate-600 truncate" title="{{ $rep['teacher_note'] }}"><span class="font-semibold text-slate-800">Catatan Guru:</span> {{ $rep['teacher_note'] }}</p>
                    @endif
                    @if (!empty($rep['parent_reply']))
                        <p class="text-xs text-emerald-700 truncate" title="{{ $rep['parent_reply'] }}"><span class="font-semibold">Tanggapan Orang Tua:</span> {{ $rep['parent_reply'] }}</p>
                    @endif

                    @if ($isOpen)
                        <div class="mt-auto pt-4 border-t border-slate-100 grid grid-cols-3 gap-2">
                            <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="rs-btn rs-btn-success rs-btn-sm w-full">Setujui</button>
                            </form>
                            <button type="button" onclick="document.getElementById('adj-{{ $rep['id'] }}').classList.toggle('hidden')" class="rs-btn rs-btn-warning rs-btn-sm w-full">Sesuaikan</button>
                            <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="rs-btn rs-btn-danger rs-btn-sm w-full">Batalkan</button>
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
                            <button type="submit" class="rs-btn rs-btn-primary rs-btn-sm">Simpan &amp; Teruskan</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="lg:col-span-2 rs-card text-center text-sm text-slate-400 py-10">Tidak ada laporan dalam antrean.</div>
            @endforelse
        </div>
    </section>

    {{-- ============ 3. KELAS & TUGAS ============ --}}
    <section data-tab-panel="teacher" data-tab="classes" class="space-y-6 rs-fade-up {{ $activeTab === 'classes' ? '' : 'hidden' }}">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <h2 class="text-lg font-bold text-slate-900">Kelas Saya <span class="num text-slate-400 font-semibold">({{ count($classes) }})</span></h2>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btn-new-class" onclick="openModal('modal-class')" class="rs-btn rs-btn-primary rs-btn-sm">+ Buat Kelas</button>
                <button type="button" id="btn-new-task" onclick="openModal('modal-assignment')" class="rs-btn rs-btn-outline rs-btn-sm">+ Buat Tugas</button>
                <button type="button" id="btn-input-grade" onclick="openModal('modal-grade')" class="rs-btn rs-btn-outline rs-btn-sm">Input Nilai</button>
                <button type="button" id="btn-import-csv" onclick="openModal('modal-csv')" class="rs-btn rs-btn-ghost rs-btn-sm">Impor CSV</button>
                <a href="{{ route('teacher.import.template') }}" class="text-xs font-semibold text-brand hover:underline px-1">Template CSV &darr;</a>
            </div>
        </div>

        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($classes as $cls)
                <div class="rs-card flex flex-col gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-brand truncate">{{ $cls['subject'] }} · {{ $cls['grade_level'] }}</div>
                            <h3 class="rs-card-title truncate">{{ $cls['name'] }}</h3>
                            <div class="text-xs text-slate-500 truncate">{{ $cls['schedule'] }} · {{ $cls['room'] }}</div>
                        </div>
                        <span class="rs-badge {{ $cls['is_locked'] ? 'rs-badge-danger' : 'rs-badge-success' }}">{{ $cls['is_locked'] ? 'Terkunci' : 'Terbuka' }}</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="rs-label">Kode Kelas</div>
                            <div class="text-lg num tracking-wider text-slate-900">{{ $cls['code'] }}</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="copyText('{{ $cls['code'] }}', this)" class="rs-btn rs-btn-ghost rs-btn-sm">Salin</button>
                            <form action="{{ route('teacher.classes.toggle-lock', $cls['id']) }}" method="POST">@csrf
                                <button type="submit" class="rs-btn rs-btn-outline rs-btn-sm">{{ $cls['is_locked'] ? 'Buka' : 'Kunci' }}</button>
                            </form>
                            <form action="{{ route('teacher.classes.reset-code', $cls['id']) }}" method="POST">@csrf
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
                                       class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-brand-50 hover:text-brand transition">{{ $st['name'] }}</a>
                                @endif
                            @empty
                                <span class="text-xs text-slate-400">Belum ada siswa terdaftar.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 rs-card space-y-4">
                <div>
                    <h2 class="rs-card-title">Tugas &amp; Tenggat</h2>
                    <p class="rs-card-desc">Diurutkan dari tenggat terdekat.</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($assignments as $a)
                        @php
                            $due = \Carbon\Carbon::parse($a['due_date']);
                            $daysLeft = (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
                        @endphp
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 truncate">{{ $a['title'] }}</div>
                                <div class="text-xs text-slate-500 truncate">{{ $a['type'] ?? 'Tugas' }} · KKM <span class="num">{{ $a['kkm'] }}</span> · {{ $classNameById[$a['class_id']] ?? '-' }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs num text-slate-700">{{ $due->locale('id')->translatedFormat('d M Y') }}</div>
                                @if ($daysLeft < 0)
                                    <span class="rs-badge rs-badge-neutral">Lewat</span>
                                @elseif ($daysLeft <= 2)
                                    <span class="rs-badge rs-badge-warning num">{{ $daysLeft === 0 ? 'Hari ini' : $daysLeft . ' hari lagi' }}</span>
                                @else
                                    <span class="rs-badge rs-badge-info num">{{ $daysLeft }} hari lagi</span>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-400">Belum ada tugas.</li>
                    @endforelse
                </ul>
            </div>
            <div class="lg:col-span-5 rs-card space-y-4">
                <div>
                    <h2 class="rs-card-title">Pengumpulan Terbaru</h2>
                    <p class="rs-card-desc">Status pengumpulan tugas siswa.</p>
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
                        <li class="py-6 text-center text-sm text-slate-400">Belum ada pengumpulan.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="rs-card space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="rs-card-title">Buku Nilai</h2>
                    <p class="rs-card-desc">Nilai terbaru beserta status ketuntasan KKM.</p>
                </div>
                <span class="rs-badge rs-badge-neutral"><span class="num">{{ count($grades) }}</span>&nbsp;nilai</span>
            </div>
            <div class="overflow-x-auto -mx-5 sm:-mx-6">
                <table class="rs-table w-full">
                    <thead>
                        <tr><th>Siswa</th><th>Penilaian</th><th>Nilai</th><th>Status KKM</th><th>Umpan Balik</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($grades as $g)
                            <tr>
                                <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $g['student_name'] }}</td>
                                <td>
                                    <div class="text-slate-800">{{ $g['assignment_title'] }}</div>
                                    <div class="text-xs text-slate-400">{{ $g['class_name'] }}</div>
                                </td>
                                <td class="num {{ $g['score'] >= $g['kkm'] ? 'text-emerald-600' : 'text-rose-600' }}">{{ $g['score'] }}</td>
                                <td><span class="rs-badge {{ $g['score'] >= $g['kkm'] ? 'rs-badge-success' : 'rs-badge-danger' }}">{{ $g['score'] >= $g['kkm'] ? 'Tuntas KKM' : 'Di Bawah KKM' }}</span></td>
                                <td class="max-w-[260px] truncate text-slate-500" title="{{ $g['feedback'] }}">{{ $g['feedback'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-400 py-6">Belum ada nilai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ============ 4. KEHADIRAN & CATATAN ============ --}}
    <section data-tab-panel="teacher" data-tab="monitoring" class="space-y-6 rs-fade-up {{ $activeTab === 'monitoring' ? '' : 'hidden' }}">
        <div class="rs-card space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h2 class="rs-card-title">Smart Attendance</h2>
                    <span class="rs-label">Diurutkan dari terbaru</span>
                </div>
                <button type="button" id="btn-input-nonacademic" onclick="openModal('modal-nonacademic')" class="rs-btn rs-btn-primary rs-btn-sm">+ Catat Kehadiran &amp; Partisipasi</button>
            </div>
            <div class="overflow-x-auto -mx-5 sm:-mx-6">
                <table class="rs-table w-full">
                    <thead>
                        <tr><th>Tanggal &amp; Jam</th><th>Nama Siswa</th><th>Kelas</th><th>Status</th><th>Catatan</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($attendance as $att)
                            <tr>
                                <td class="num whitespace-nowrap text-slate-700">{{ \Carbon\Carbon::parse($att['date'].' '.($att['time'] ?? '00:00'))->locale('id')->translatedFormat('d M Y') . ' · ' . ($att['time'] ?? '00:00') }}</td>
                                <td class="font-semibold text-slate-900 whitespace-nowrap">{{ $att['student_name'] }}</td>
                                <td class="whitespace-nowrap text-slate-600">{{ $att['class_name'] }}</td>
                                <td><span class="rs-badge {{ $attBadge($att['status']) }}">{{ $att['status'] }}</span></td>
                                <td class="max-w-[280px] truncate text-slate-500" title="{{ $att['note'] ?? '' }}">{{ $att['note'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-400 py-6">Belum ada data kehadiran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="rs-card space-y-4">
                <div>
                    <h2 class="rs-card-title">Partisipasi Kelas</h2>
                    <p class="rs-card-desc">Skor keaktifan siswa terbaru.</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse (array_slice($participation, 0, 8) as $p)
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 truncate">{{ $p['student_name'] }}</div>
                                <div class="text-xs text-slate-500 truncate" title="{{ $p['note'] }}">{{ $p['class_name'] }} · {{ $p['note'] }}</div>
                            </div>
                            <span class="num text-sm shrink-0 {{ $p['score'] >= 75 ? 'text-emerald-600' : 'text-amber-600' }}">{{ $p['score'] }}<span class="text-slate-400">/100</span></span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-400">Belum ada data partisipasi.</li>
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
                        <li class="py-6 text-center text-sm text-slate-400">Belum ada refleksi.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>
</main>

{{-- ============ MODALS ============ --}}
@php
    $modalWrap = 'hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4';
    $modalBox = 'bg-white rounded-2xl w-full p-6 space-y-5 shadow-xl border border-slate-200/80 max-h-[90vh] overflow-y-auto';
@endphp

<div id="modal-class" class="{{ $modalWrap }}">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Buat Kelas Baru</h3>
            <button type="button" onclick="closeModal('modal-class')" class="text-slate-400 hover:text-slate-700 text-xl" aria-label="Tutup">&times;</button>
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

<div id="modal-assignment" class="{{ $modalWrap }}">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Buat Tugas / Ujian</h3>
            <button type="button" onclick="closeModal('modal-assignment')" class="text-slate-400 hover:text-slate-700 text-xl" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.assignments.create') }}" method="POST" class="space-y-3">
            @csrf
            <select name="class_id" required class="rs-input">
                @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Judul tugas / ujian" class="rs-input">
            <div class="grid grid-cols-3 gap-2">
                <select name="type" class="rs-input">
                    <option value="Tugas">Tugas</option><option value="Kuis">Kuis</option><option value="Praktikum">Praktikum</option><option value="Ujian">Ujian</option>
                </select>
                <input type="date" name="due_date" required value="{{ now()->addDays(4)->format('Y-m-d') }}" class="rs-input num">
                <input type="number" name="kkm" value="75" required class="rs-input num" title="KKM">
            </div>
            <input type="text" name="description" placeholder="Instruksi singkat..." class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Terbitkan Tugas</button>
        </form>
    </div>
</div>

<div id="modal-grade" class="{{ $modalWrap }}">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Input Nilai Siswa</h3>
            <button type="button" onclick="closeModal('modal-grade')" class="text-slate-400 hover:text-slate-700 text-xl" aria-label="Tutup">&times;</button>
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

<div id="modal-nonacademic" class="{{ $modalWrap }}">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Catat Kehadiran &amp; Partisipasi</h3>
            <button type="button" onclick="closeModal('modal-nonacademic')" class="text-slate-400 hover:text-slate-700 text-xl" aria-label="Tutup">&times;</button>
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
                    <option value="Hadir">Hadir</option><option value="Izin">Izin</option><option value="Alpha">Alpha</option>
                </select>
                <input type="number" name="participation_score" required min="0" max="100" value="85" placeholder="Partisipasi (0-100)" class="rs-input num">
            </div>
            <input type="text" name="note" placeholder="Catatan observasi..." class="rs-input">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Simpan Catatan</button>
        </form>
    </div>
</div>

<div id="modal-csv" class="{{ $modalWrap }}">
    <div class="{{ $modalBox }} max-w-md">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Impor Data CSV</h3>
            <button type="button" onclick="closeModal('modal-csv')" class="text-slate-400 hover:text-slate-700 text-xl" aria-label="Tutup">&times;</button>
        </div>
        <form action="{{ route('teacher.import.csv') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <select name="import_type" class="rs-input">
                <option value="grades">Nilai Akademik</option>
                <option value="non_academic">Kehadiran &amp; Partisipasi</option>
            </select>
            <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-brand file:font-semibold">
            <a href="{{ route('teacher.import.template') }}" class="inline-block text-xs font-semibold text-brand hover:underline">Unduh Template CSV &darr;</a>
            <button type="submit" class="rs-btn rs-btn-primary w-full">Unggah &amp; Impor</button>
        </form>
    </div>
</div>

<div id="modal-report" class="{{ $modalWrap }}">
    <div class="{{ $modalBox }} max-w-lg">
        <div class="flex items-center justify-between">
            <h3 class="rs-card-title">Tulis Laporan Analisis</h3>
            <button type="button" onclick="closeModal('modal-report')" class="text-slate-400 hover:text-slate-700 text-xl" aria-label="Tutup">&times;</button>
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
                    <option value="Tinggi">Risiko Tinggi</option><option value="Sedang">Risiko Sedang</option><option value="Rendah">Risiko Rendah</option>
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
    renderBarChart('teacherOverviewChart', @json($overviewChart['labels']), @json($overviewChart['averages']), {
        label: 'Rata-rata Nilai Kelas',
        kkm: 75
    });
    @if ($selectedStudent)
        renderSmoothLineChart('drillGradeChart', @json($drillGradeChart['labels']), @json($drillGradeChart['scores']), {
            label: 'Nilai Siswa', color: '#004A99', kkm: 75
        });
        renderSmoothLineChart('drillAttChart', @json($drillAttChart['labels']), @json($drillAttChart['values']), {
            label: 'Kehadiran (%)', color: '#0EA5E9',
            fillTop: 'rgba(14, 165, 233, 0.18)', fillBottom: 'rgba(14, 165, 233, 0)'
        });
    @endif
</script>
@endpush
@endsection
