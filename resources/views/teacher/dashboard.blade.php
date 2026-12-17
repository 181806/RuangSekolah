@extends('layouts.app')

@section('title', 'Teacher Hub — RuangSekolah SMK 1')

@section('content')
<div class="min-h-screen flex bg-slate-50">
    <!-- Bright Blue & White Sidebar -->
    <aside id="teacher-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-blue-100 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="h-16 px-5 flex items-center justify-between border-b border-blue-100">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-extrabold">R</div>
                <div>
                    <div class="font-extrabold text-slate-900 text-sm leading-none">RuangSekolah</div>
                    <div class="text-[10px] text-blue-600 font-bold uppercase tracking-wider mt-0.5">Teacher Hub &middot; SMK 1</div>
                </div>
            </a>
            <button onclick="document.getElementById('teacher-sidebar').classList.add('-translate-x-full')" class="lg:hidden text-slate-400">&times;</button>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 text-sm">
            @php
                $navs = [
                    ['id' => 'overview', 'label' => 'Overview', 'badge' => null],
                    ['id' => 'classes', 'label' => 'My Classes', 'badge' => $metrics['total_classes']],
                    ['id' => 'verification', 'label' => 'Analytics & Verification', 'badge' => $metrics['pending_reports'] ?: null],
                    ['id' => 'grades', 'label' => 'Tasks & Grades', 'badge' => null],
                    ['id' => 'monitoring', 'label' => 'Attendance & Reflection', 'badge' => null],
                ];
            @endphp
            @foreach ($navs as $n)
                <a href="{{ route('teacher.dashboard', ['tab' => $n['id']]) }}"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition {{ $activeTab === $n['id'] ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-blue-50 hover:text-blue-700' }}">
                    <span>{{ $n['label'] }}</span>
                    @if ($n['badge'])
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono-code font-bold {{ $n['id'] === 'verification' ? 'bg-amber-400 text-slate-900' : ($activeTab === $n['id'] ? 'bg-white/25 text-white' : 'bg-blue-100 text-blue-700') }}">
                            {{ $n['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="p-4 border-t border-blue-100 space-y-3 bg-blue-50/40">
            <div class="px-1">
                <div class="text-sm font-bold text-slate-900 truncate">{{ $teacher['name'] }}</div>
                <div class="text-xs text-slate-500 truncate">{{ $teacher['email'] }}</div>
            </div>
            <form action="{{ route('auth.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2 rounded-xl border border-blue-200 bg-white hover:bg-blue-50 text-xs font-bold text-blue-700 transition">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-blue-100 px-4 sm:px-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button onclick="document.getElementById('teacher-sidebar').classList.toggle('-translate-x-full')" class="lg:hidden p-2 rounded-lg border border-blue-200 text-blue-700">&#9776;</button>
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">
                    @if ($activeTab === 'overview') Overview
                    @elseif ($activeTab === 'classes') My Classes
                    @elseif ($activeTab === 'verification') Analytics &amp; Verification
                    @elseif ($activeTab === 'grades') Tasks &amp; Grades
                    @else Attendance, Participation &amp; Reflection
                    @endif
                </h1>
            </div>

            <div class="flex items-center gap-2">
                @if ($activeTab === 'classes')
                    <button onclick="openModal('modal-class')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">+ New Class</button>
                @elseif ($activeTab === 'grades')
                    <button onclick="openModal('modal-csv')" class="px-3.5 py-2 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-sm font-bold transition">Import CSV</button>
                    <button onclick="openModal('modal-assignment')" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold transition">+ New Task</button>
                    <button onclick="openModal('modal-grade')" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">+ Input Grade</button>
                @elseif ($activeTab === 'monitoring')
                    <button onclick="openModal('modal-nonacademic')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">+ Input Attendance &amp; Participation</button>
                @elseif ($activeTab === 'verification')
                    <form action="{{ route('teacher.reports.check-escalation') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-900 text-sm font-bold transition">Cek Eskalasi &gt;48 Jam</button>
                    </form>
                    <button onclick="openModal('modal-report')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">+ Write Report</button>
                @endif
            </div>
        </header>

        <main class="p-4 sm:p-8 max-w-7xl w-full mx-auto space-y-6">
            @if ($activeTab === 'overview')
                <!-- KPI Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-blue-100">
                        <div class="text-xs font-bold text-slate-500">Active Classes</div>
                        <div class="text-2xl font-extrabold font-mono-code text-blue-700 mt-1">{{ $metrics['total_classes'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-blue-100">
                        <div class="text-xs font-bold text-slate-500">Average Score</div>
                        <div class="text-2xl font-extrabold font-mono-code {{ $metrics['overall_avg'] >= 75 ? 'text-emerald-600' : 'text-rose-600' }} mt-1">{{ $metrics['overall_avg'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/30">
                        <div class="text-xs font-bold text-amber-800">Pending Verification</div>
                        <div class="flex items-baseline justify-between mt-1">
                            <span class="text-2xl font-extrabold font-mono-code text-amber-700">{{ $metrics['pending_reports'] }}</span>
                            <a href="{{ route('teacher.dashboard', ['tab' => 'verification']) }}" class="text-xs font-bold text-blue-600 hover:underline">Review &rarr;</a>
                        </div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-rose-200 bg-rose-50/30">
                        <div class="text-xs font-bold text-rose-700">High Risk Students</div>
                        <div class="text-2xl font-extrabold font-mono-code text-rose-600 mt-1">{{ $metrics['high_risk_count'] }}</div>
                    </div>
                </div>

                <!-- Smooth Overview Chart + Student Progress -->
                <div class="grid lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-blue-100 space-y-3">
                        <h2 class="text-sm font-extrabold text-slate-900">Class Performance Statistics — {{ $teacher['subject'] ?? 'Dasar Desain Grafis' }} (vs KKM 75)</h2>
                        <div class="h-64"><canvas id="teacherOverviewChart"></canvas></div>
                        <div class="pt-3 border-t border-slate-100 text-sm text-slate-600">
                            <strong>Keterangan:</strong> Kurva <strong>biru (X MM 1)</strong> dan <strong>hijau (X MM 2)</strong> menunjukkan rata-rata nilai per semester dibandingkan batas ketuntasan (KKM 75).
                        </div>
                    </div>

                    <div class="lg:col-span-5 bg-white p-6 rounded-2xl border border-blue-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-extrabold text-slate-900">Student Progress Updates</h2>
                            <a href="{{ route('teacher.dashboard', ['tab' => 'monitoring']) }}" class="text-xs font-bold text-blue-600">All &rarr;</a>
                        </div>
                        <div class="space-y-2.5">
                            @foreach (array_slice($submissions, 0, 4) as $sub)
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-slate-900 truncate">{{ $sub['student_name'] }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $sub['assignment_title'] }}</div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $sub['status'] === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $sub['status'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Tiap Kelas Ampuan -->
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Ringkasan Kelas Ampuan — {{ $teacher['subject'] ?? 'Dasar Desain Grafis' }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Jumlah siswa, jadwal, dan rata-rata nilai pada masing-masing kelas.</p>
                        </div>
                        <a href="{{ route('teacher.dashboard', ['tab' => 'classes']) }}" class="text-xs font-bold text-blue-600 hover:underline">Kelola Semua Kelas &rarr;</a>
                    </div>

                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($classSummaries as $cs)
                            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white hover:border-blue-300 hover:shadow-sm transition space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-bold text-blue-600">{{ $cs['subject'] }}</span>
                                        <h3 class="text-base font-extrabold text-slate-900 mt-0.5">{{ $cs['name'] }}</h3>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-mono-code text-xs font-bold">{{ $cs['code'] }}</span>
                                </div>

                                <div class="text-xs text-slate-500">
                                    {{ $cs['schedule'] }} &middot; {{ $cs['room'] }}
                                </div>

                                <div class="grid grid-cols-3 gap-2 pt-3 border-t border-slate-200/80 text-xs">
                                    <div>
                                        <span class="block text-slate-400">Siswa</span>
                                        <strong class="font-mono-code text-slate-900 text-sm">{{ $cs['student_count'] }}</strong>
                                    </div>
                                    <div>
                                        <span class="block text-slate-400">Rata-rata</span>
                                        <strong class="font-mono-code text-sm {{ $cs['avg_score'] >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $cs['avg_score'] }}</strong>
                                    </div>
                                    <div>
                                        <span class="block text-slate-400">Risiko Tinggi</span>
                                        <strong class="font-mono-code text-sm {{ $cs['high_risk_count'] > 0 ? 'text-rose-600' : 'text-slate-700' }}">{{ $cs['high_risk_count'] }}</strong>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <a href="{{ route('teacher.dashboard', ['tab' => 'verification', 'class_id' => $cs['id']]) }}"
                                       class="inline-block text-xs font-bold text-blue-600 hover:underline">
                                        Lihat Analitik Kelas &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

            @elseif ($activeTab === 'classes')
                <div class="grid md:grid-cols-2 gap-5">
                    @foreach ($classes as $cls)
                        <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="text-xs font-bold text-blue-600">{{ $cls['subject'] }} &middot; {{ $cls['grade_level'] }}</span>
                                    <h3 class="text-base font-extrabold text-slate-900 mt-0.5">{{ $cls['name'] }}</h3>
                                    <div class="text-xs text-slate-500 mt-1">{{ $cls['schedule'] }} &middot; {{ $cls['room'] }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $cls['is_locked'] ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $cls['is_locked'] ? 'Locked' : 'Open' }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-100 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-blue-700">Class Code</div>
                                    <div class="text-lg font-extrabold font-mono-code text-slate-900">{{ $cls['code'] }}</div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="copyText('{{ $cls['code'] }}', this)" class="px-3 py-1.5 rounded-lg bg-white border border-blue-200 text-xs font-bold text-blue-700">Copy</button>
                                    <form action="{{ route('teacher.classes.toggle-lock', $cls['id']) }}" method="POST">@csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700">{{ $cls['is_locked'] ? 'Unlock' : 'Lock' }}</button>
                                    </form>
                                    <form action="{{ route('teacher.classes.reset-code', $cls['id']) }}" method="POST">@csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-bold">Reset</button>
                                    </form>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="text-xs font-bold text-slate-700">Enrolled Students ({{ count($cls['student_ids']) }})</div>
                                @forelse ($cls['student_ids'] as $sid)
                                    @php $st = $usersById[$sid] ?? null; @endphp
                                    @if ($st)
                                        <div class="flex items-center justify-between text-sm px-3.5 py-2 rounded-lg bg-slate-50">
                                            <span class="font-semibold text-slate-800">{{ $st['name'] }}</span>
                                            <a href="{{ route('teacher.dashboard', ['tab' => 'verification', 'class_id' => $cls['id'], 'student_id' => $st['id']]) }}" class="text-blue-600 text-xs font-bold hover:underline">View Analytics &rarr;</a>
                                        </div>
                                    @endif
                                @empty
                                    <div class="text-xs text-slate-400">Belum ada siswa terdaftar.</div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>

            @elseif ($activeTab === 'verification')
                <!-- Bar 1: Pilih Kelas & Pilih Siswa (Full-Width) -->
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-sm font-extrabold text-slate-800 mr-1">1. Pilih Kelas:</span>
                        @foreach ($classes as $cls)
                            <a href="{{ route('teacher.dashboard', ['tab' => 'verification', 'class_id' => $cls['id']]) }}"
                               class="px-4 py-2 rounded-xl text-sm font-bold transition {{ ($selectedClass && $selectedClass['id'] === $cls['id']) ? 'bg-blue-600 text-white shadow-sm' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                                {{ $cls['name'] }}
                            </a>
                        @endforeach
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <div class="text-sm font-extrabold text-slate-800">2. Pilih Siswa:</div>
                        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                            @foreach ($classStudents as $cs)
                                @php
                                    $rBadge = match($cs['risk']['risk_level']) {
                                        'Tinggi' => 'bg-rose-100 text-rose-700',
                                        'Sedang' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-emerald-100 text-emerald-700',
                                    };
                                @endphp
                                <a href="{{ route('teacher.dashboard', ['tab' => 'verification', 'class_id' => $selectedClass['id'], 'student_id' => $cs['id']]) }}"
                                   class="block p-4 rounded-xl border transition {{ ($selectedStudent && $selectedStudent['id'] === $cs['id']) ? 'border-blue-500 bg-blue-50/70 ring-2 ring-blue-100' : 'border-slate-200 hover:bg-slate-50' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-base font-extrabold text-slate-900">{{ $cs['name'] }}</span>
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $rBadge }}">Risiko {{ $cs['risk']['risk_level'] }}</span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2 mt-3 pt-2.5 border-t border-slate-200/70 text-xs text-slate-600">
                                        <div>Nilai: <strong class="font-mono-code text-slate-900">{{ $cs['risk']['avg_score'] }}</strong></div>
                                        <div>Hadir: <strong class="font-mono-code text-slate-900">{{ $cs['risk']['attendance_rate'] }}%</strong></div>
                                        <div>Aktif: <strong class="font-mono-code text-slate-900">{{ $cs['risk']['participation_score'] }}</strong></div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($selectedStudent && $selectedStudentRisk)
                    <!-- Bar 2: Profil Risiko & 2 Grafik Statistik Lebar Penuh -->
                   <!-- Rincian Indikator & Nilai Per Siswa -->
                    @php
                        $selectedStudentGrades = collect($grades)->where('student_id', $selectedStudent['id'])->values();
                    @endphp
                    <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-5">
                        <h3 class="text-base font-extrabold text-slate-900">Rincian Evaluasi — {{ $selectedStudent['name'] }}</h3>

                        <!-- 4 Kategori Indikator -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
                            <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-100">
                                <div class="text-xs font-bold text-blue-700">Rata-rata Nilai (50%)</div>
                                <div class="text-xl font-extrabold font-mono-code text-slate-900 mt-1">{{ $selectedStudentRisk['avg_score'] }}</div>
                            </div>
                            <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100">
                                <div class="text-xs font-bold text-emerald-700">Kehadiran (25%)</div>
                                <div class="text-xl font-extrabold font-mono-code text-slate-900 mt-1">{{ $selectedStudentRisk['attendance_rate'] }}%</div>
                            </div>
                            <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-100">
                                <div class="text-xs font-bold text-amber-800">Partisipasi (25%)</div>
                                <div class="text-xl font-extrabold font-mono-code text-slate-900 mt-1">{{ $selectedStudentRisk['participation_score'] }}</div>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-xs font-bold text-slate-600">Composite Index</div>
                                <div class="text-xl font-extrabold font-mono-code text-slate-900 mt-1">{{ $selectedStudentRisk['composite_index'] }}/100</div>
                            </div>
                        </div>

                        <!-- Rincian Nilai Per Tugas -->
                        <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200/80">
                                    <tr>
                                        <th class="px-4 py-2.5">Penilaian</th>
                                        <th class="px-4 py-2.5">Kelas</th>
                                        <th class="px-4 py-2.5">Nilai</th>
                                        <th class="px-4 py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($selectedStudentGrades as $sg)
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $sg['assignment_title'] }}</td>
                                            <td class="px-4 py-3 text-xs text-slate-500">{{ $sg['class_name'] }}</td>
                                            <td class="px-4 py-3 font-mono-code font-extrabold">{{ $sg['score'] }}</td>
                                            <td class="px-4 py-3">
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold whitespace-nowrap {{ $sg['score'] >= $sg['kkm'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                                    {{ $sg['score'] >= $sg['kkm'] ? 'Tuntas' : 'Di Bawah KKM' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-4 text-center text-slate-400">Belum ada catatan nilai.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Bar 3: Daftar Laporan & Verifikasi Guru -->
                    <div class="space-y-5">
                        @forelse ($studentReports as $rep)
                            @php
                                $sClass = match($rep['status']) {
                                    'pending' => 'bg-amber-100 text-amber-900',
                                    'approved' => 'bg-emerald-100 text-emerald-800',
                                    'escalated' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-slate-200 text-slate-700',
                                };
                            @endphp
                            <div class="bg-white p-6 sm:p-7 rounded-2xl border border-blue-100 space-y-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $sClass }}">{{ $rep['status_label'] }}</span>
                                        @if ($rep['status'] === 'pending')
                                            <span class="text-sm font-mono-code font-bold text-amber-700">Sisa waktu tinjauan: {{ (int) floor($rep['hours_remaining']) }} jam</span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-slate-400">{{ $rep['created_human'] }}</span>
                                </div>

                                <h3 class="text-lg font-extrabold text-slate-900">{{ $rep['title'] }}</h3>

                                <div class="grid md:grid-cols-2 gap-4 text-sm">
                                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                                        <strong class="block text-slate-900">Pesan / Analisis:</strong>
                                        <p class="text-slate-700 leading-relaxed">{{ $rep['message'] }}</p>
                                    </div>
                                    <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-100 space-y-1">
                                        <strong class="block text-blue-900">Apa yang Harus Dilakukan:</strong>
                                        <p class="text-slate-700 leading-relaxed">{{ $rep['action_steps'] }}</p>
                                    </div>
                                    <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-100 space-y-1">
                                        <strong class="block text-amber-900">Tujuan:</strong>
                                        <p class="text-slate-700 leading-relaxed">{{ $rep['goal'] }}</p>
                                    </div>
                                    <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100 space-y-1">
                                        <strong class="block text-emerald-900">Capaian:</strong>
                                        <p class="text-slate-700 leading-relaxed">{{ $rep['achievement'] }}</p>
                                    </div>
                                </div>

                                @if (!empty($rep['teacher_note']))
                                    <div class="text-sm bg-blue-50 px-4 py-3 rounded-xl text-blue-900">
                                        <strong>Catatan Guru:</strong> {{ $rep['teacher_note'] }}
                                    </div>
                                @endif

                                @if (!empty($rep['parent_reply']))
                                    <div class="text-sm bg-emerald-50 px-4 py-3 rounded-xl text-emerald-900">
                                        <strong>Tanggapan Orang Tua:</strong> {{ $rep['parent_reply'] }}
                                    </div>
                                @endif

                                @if ($rep['status'] === 'pending')
                                    <div class="pt-4 border-t border-slate-100 flex flex-wrap gap-3">
                                        <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold transition">Approve &amp; Send</button>
                                        </form>
                                        <button type="button" onclick="document.getElementById('adj-{{ $rep['id'] }}').classList.toggle('hidden')"
                                                class="px-5 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-sm font-bold transition">Adjust &amp; Send</button>
                                        <form action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-sm font-bold transition">Cancel &amp; Re-analyze</button>
                                        </form>
                                    </div>

                                    <form id="adj-{{ $rep['id'] }}" action="{{ route('teacher.reports.action', $rep['id']) }}" method="POST" class="hidden mt-3 p-5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                                        @csrf
                                        <input type="hidden" name="action" value="adjust">
                                        <div>
                                            <label class="block text-sm font-bold text-slate-700 mb-1">Sesuaikan Langkah Tindak Lanjut</label>
                                            <textarea name="action_steps" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">{{ $rep['action_steps'] }}</textarea>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-bold text-slate-700 mb-1">Catatan Guru</label>
                                            <input type="text" name="teacher_note" placeholder="Tambahkan catatan penyesuaian..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                                        </div>
                                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Simpan &amp; Teruskan (Terverifikasi Guru)</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="bg-white p-8 rounded-2xl border border-dashed border-blue-200 text-center text-sm text-slate-500">
                                Belum ada laporan analisis untuk siswa ini.
                            </div>
                        @endforelse
                    </div>
                @endif

            @elseif ($activeTab === 'grades')
                @php
                    $classesMap = collect($classes)->keyBy('id');
                    $gradesByAsg = collect($grades)->groupBy('assignment_id');
                @endphp

                <div class="space-y-5">
                    @foreach ($assignments as $asg)
                        @php
                            $clsInfo = $classesMap[$asg['class_id']] ?? null;
                            $asgGrades = $gradesByAsg[$asg['id']] ?? collect();
                        @endphp
                        <div class="bg-white rounded-2xl border border-blue-100 overflow-hidden">
                            <!-- Header Tugas -->
                            <div class="px-6 py-4 bg-blue-50/40 border-b border-blue-100 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-md bg-blue-600 text-white text-xs font-bold">{{ $asg['type'] }}</span>
                                        <span class="text-xs font-bold text-blue-700">{{ $clsInfo['name'] ?? '-' }}</span>
                                        <span class="text-xs text-slate-400">&middot; Tenggat {{ $asg['due_date'] }}</span>
                                    </div>
                                    <h2 class="text-base font-extrabold text-slate-900 mt-1">{{ $asg['title'] }}</h2>
                                </div>
                                <div class="flex items-center gap-3 text-xs">
                                    <span class="px-3 py-1 rounded-lg bg-white border border-slate-200 font-mono-code font-bold text-slate-700">KKM {{ $asg['kkm'] }}</span>
                                    <span class="text-slate-500 font-semibold">{{ $asgGrades->count() }} dinilai</span>
                                </div>
                            </div>

                            <!-- Tabel Nilai Siswa untuk Tugas Ini -->
                            @if ($asgGrades->count() > 0)
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-sm">
                                        <thead class="bg-slate-50/70 text-xs text-slate-500 uppercase border-b border-slate-100">
                                            <tr>
                                                <th class="px-6 py-3 w-48">Siswa</th>
                                                <th class="px-6 py-3 w-24">Nilai</th>
                                                <th class="px-6 py-3 w-36">Status KKM</th>
                                                <th class="px-6 py-3">Catatan Guru</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($asgGrades as $g)
                                                <tr>
                                                    <td class="px-6 py-3.5 font-bold text-slate-900">{{ $g['student_name'] }}</td>
                                                    <td class="px-6 py-3.5 font-mono-code font-extrabold text-base {{ $g['score'] >= $asg['kkm'] ? 'text-slate-900' : 'text-rose-600' }}">{{ $g['score'] }}</td>
                                                    <td class="px-6 py-3.5">
                                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold whitespace-nowrap {{ $g['score'] >= $asg['kkm'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                                            {{ $g['score'] >= $asg['kkm'] ? 'Tuntas' : 'Di Bawah KKM' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-3.5 text-sm text-slate-600">{{ $g['feedback'] ?: '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="px-6 py-5 text-sm text-slate-400">
                                    Belum ada nilai yang diinput untuk tugas ini.
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="grid lg:grid-cols-3 gap-5">
                    <div class="bg-white p-5 rounded-2xl border border-blue-100 space-y-3">
                        <h2 class="text-sm font-extrabold text-slate-900">Smart Attendance Log</h2>
                        @foreach (array_slice($attendance, 0, 6) as $att)
                            <div class="p-3.5 rounded-xl bg-slate-50 text-sm flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $att['student_name'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $att['date'] }} &middot; {{ $att['time'] }}</div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $att['status'] === 'Hadir' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">{{ $att['status'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-blue-100 space-y-3">
                        <h2 class="text-sm font-extrabold text-slate-900">Participation Scores</h2>
                        @foreach (array_slice($participation, 0, 6) as $p)
                            <div class="p-3.5 rounded-xl bg-slate-50 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ $p['student_name'] }}</span>
                                    <span class="font-mono-code font-bold text-blue-700">{{ $p['score'] }}/100</span>
                                </div>
                                <div class="text-xs text-slate-500 mt-1">{{ $p['note'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-blue-100 space-y-3">
                        <h2 class="text-sm font-extrabold text-slate-900">Reflection Check-in</h2>
                        @foreach (array_slice($reflections, 0, 6) as $ref)
                            <div class="p-3.5 rounded-xl bg-slate-50 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ $ref['student_name'] }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $ref['mood'] === 'Butuh Bantuan' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700' }}">{{ $ref['mood'] }}</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">{{ $ref['note'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </main>
    </div>
</div>

<!-- Modals -->
<div id="modal-class" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900">Create New Class</h3>
            <button onclick="closeModal('modal-class')" class="text-slate-400 text-xl">&times;</button>
        </div>
        <form action="{{ route('teacher.classes.create') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="name" required placeholder="Class Name (e.g., X MM 3)" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="text" name="subject" required value="Dasar Desain Grafis" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="text" name="grade_level" required value="Kelas X" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="text" name="schedule" required placeholder="Schedule (e.g., Jumat, 08:00 - 10:00)" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="text" name="room" placeholder="Room (e.g., Lab Multimedia 1)" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold">Save Class</button>
        </form>
    </div>
</div>

<div id="modal-assignment" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900">Create Task / Exam</h3>
            <button onclick="closeModal('modal-assignment')" class="text-slate-400 text-xl">&times;</button>
        </div>
        <form action="{{ route('teacher.assignments.create') }}" method="POST" class="space-y-3">
            @csrf
            <select name="class_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Task / Exam Title" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <div class="grid grid-cols-3 gap-2">
                <select name="type" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="Tugas">Tugas</option><option value="Kuis">Kuis</option><option value="Praktikum">Praktikum</option><option value="Ujian">Ujian</option>
                </select>
                <input type="date" name="due_date" required value="{{ now()->addDays(4)->format('Y-m-d') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
                <input type="number" name="kkm" value="75" required class="px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono-code">
            </div>
            <input type="text" name="description" placeholder="Short instructions..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 text-white text-sm font-bold">Publish Task</button>
        </form>
    </div>
</div>

<div id="modal-grade" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900">Input Student Grade</h3>
            <button onclick="closeModal('modal-grade')" class="text-slate-400 text-xl">&times;</button>
        </div>
        <form action="{{ route('teacher.grades.save') }}" method="POST" class="space-y-3">
            @csrf
            <select name="assignment_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                @foreach ($assignments as $a)<option value="{{ $a['id'] }}">{{ $a['title'] }} (KKM {{ $a['kkm'] }})</option>@endforeach
            </select>
            <select name="student_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                @foreach ($students as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach
            </select>
            <input type="number" name="score" required min="0" max="100" placeholder="Score (0-100)" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono-code">
            <input type="text" name="feedback" placeholder="Feedback note..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold">Save Grade</button>
        </form>
    </div>
</div>

<div id="modal-nonacademic" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900">Input Attendance &amp; Participation</h3>
            <button onclick="closeModal('modal-nonacademic')" class="text-slate-400 text-xl">&times;</button>
        </div>
        <form action="{{ route('teacher.non-academic.save') }}" method="POST" class="space-y-3">
            @csrf
            <select name="student_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                @foreach ($students as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach
            </select>
            <select name="class_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <select name="attendance_status" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="Hadir">Hadir</option><option value="Izin">Izin</option><option value="Alpha">Alpha</option>
                </select>
                <input type="number" name="participation_score" required min="0" max="100" value="85" placeholder="Participation (0-100)" class="px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono-code">
            </div>
            <input type="text" name="note" placeholder="Observation note..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold">Save Record</button>
        </form>
    </div>
</div>

<div id="modal-csv" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900">Import Data CSV</h3>
            <button onclick="closeModal('modal-csv')" class="text-slate-400 text-xl">&times;</button>
        </div>
        <form action="{{ route('teacher.import.csv') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <select name="import_type" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option value="grades">Nilai Akademik (Grades)</option>
                <option value="non_academic">Kehadiran &amp; Partisipasi</option>
            </select>
            <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs text-slate-600">
            <a href="{{ route('teacher.import.template') }}" class="inline-block text-xs font-bold text-blue-600 hover:underline">Unduh Template CSV &darr;</a>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold">Upload &amp; Import</button>
        </form>
    </div>
</div>

<div id="modal-report" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900">Write Analysis Report</h3>
            <button onclick="closeModal('modal-report')" class="text-slate-400 text-xl">&times;</button>
        </div>
        <form action="{{ route('teacher.reports.create') }}" method="POST" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <select name="student_id" required class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    @foreach ($students as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach
                </select>
                <select name="class_id" required class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="title" required placeholder="Judul Laporan" class="col-span-2 px-3 py-2 rounded-xl border border-slate-300 text-sm">
                <select name="risk_level" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="Tinggi">Risiko Tinggi</option><option value="Sedang">Risiko Sedang</option><option value="Rendah">Risiko Rendah</option>
                </select>
            </div>
            <textarea name="message" required rows="2" placeholder="Pesan / Analisis..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
            <textarea name="action_steps" required rows="2" placeholder="Apa yang harus dilakukan..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
            <input type="text" name="goal" required placeholder="Tujuan..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="text" name="achievement" required placeholder="Capaian positif saat ini..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold">Add to Review Queue</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    @if ($activeTab === 'overview')
        (function () {
            const ctx = document.getElementById('teacherOverviewChart');
            if (!ctx) return;
            const summaries = @json($classSummaries);
            const avg1 = summaries[0] ? summaries[0].avg_score : 80;
            const avg2 = summaries[1] ? summaries[1].avg_score : 87;
            const name1 = summaries[0] ? summaries[0].name : 'X MM 1';
            const name2 = summaries[1] ? summaries[1].name : 'X MM 2';

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Semester 1 (Ganjil)', 'Semester 2 (Genap)'],
                    datasets: [
                        {
                            label: name1,
                            data: [Math.max(60, Math.round((avg1 - 4) * 10) / 10), avg1],
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.12)',
                            borderWidth: 2.5,
                            tension: 0.35,
                            fill: true,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#2563eb',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        },
                        {
                            label: name2,
                            data: [Math.max(60, Math.round((avg2 - 3) * 10) / 10), avg2],
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            borderWidth: 2.5,
                            tension: 0.35,
                            fill: true,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#10b981',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        },
                        {
                            label: 'Batas KKM (75)',
                            data: [75, 75],
                            borderColor: '#f59e0b',
                            borderDash: [6, 5],
                            borderWidth: 2,
                            pointRadius: 0,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16 }
                        }
                    }
                }
            });
        })();
    @elseif ($activeTab === 'verification' && $selectedStudent)
        document.addEventListener('DOMContentLoaded', function () {
            const gradeLabels = @json($drillGradeChart['labels']);
            const gradeScores = @json($drillGradeChart['scores']);
            const attLabels = @json($drillAttChart['labels']);
            const attValues = @json($drillAttChart['values']);

            const ctxGrade = document.getElementById('drillGradeChart');
            if (ctxGrade && window.Chart) {
                new Chart(ctxGrade, {
                    type: 'line',
                    data: {
                        labels: gradeLabels.length ? gradeLabels : ['Belum ada nilai'],
                        datasets: [
                            {
                                label: 'Nilai Siswa',
                                data: gradeScores.length ? gradeScores : [0],
                                borderColor: '#2563eb',
                                backgroundColor: 'rgba(37, 99, 235, 0.14)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: '#2563eb',
                                pointBorderWidth: 2,
                                pointRadius: 4
                            },
                            {
                                label: 'Batas KKM (75)',
                                data: (gradeLabels.length ? gradeLabels : ['']).map(() => 75),
                                borderColor: '#f59e0b',
                                borderDash: [6, 5],
                                borderWidth: 2,
                                pointRadius: 0,
                                fill: false
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                            x: { grid: { display: false } }
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 14 } }
                        }
                    }
                });
            }

            const ctxAtt = document.getElementById('drillAttChart');
            if (ctxAtt && window.Chart) {
                new Chart(ctxAtt, {
                    type: 'line',
                    data: {
                        labels: attLabels.length ? attLabels : ['Belum ada data'],
                        datasets: [
                            {
                                label: 'Kehadiran (%)',
                                data: attValues.length ? attValues : [0],
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.14)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: '#10b981',
                                pointBorderWidth: 2,
                                pointRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                            x: { grid: { display: false } }
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 14 } }
                        }
                    }
                });
            }
        });
    @endif
</script>
@endpush
@endsection