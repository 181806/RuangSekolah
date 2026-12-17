@extends('layouts.app')

@section('title', 'Student Hub — RuangSekolah SMK 1')

@section('content')
<div class="min-h-screen bg-slate-50 pb-16">
    <!-- Topbar -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-blue-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-extrabold">R</div>
                <div>
                    <div class="font-extrabold text-slate-900 text-sm leading-none">RuangSekolah</div>
                    <div class="text-[10px] text-emerald-600 font-bold uppercase tracking-wider mt-0.5">Student Hub &middot; SMK 1</div>
                </div>
            </a>

            <div class="flex items-center gap-3">
                @if (!empty($student['parent_link_code']))
                    <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-xs">
                        <span class="text-amber-800 font-semibold">Parent Code:</span>
                        <strong class="font-mono-code text-slate-900">{{ $student['parent_link_code'] }}</strong>
                        <button type="button" onclick="copyText('{{ $student['parent_link_code'] }}', this)" class="px-2 py-0.5 rounded bg-white border border-amber-300 text-[11px] font-bold text-amber-900">Copy</button>
                    </div>
                @endif
                <form action="{{ route('auth.logout') }}" method="POST">@csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl border border-blue-200 text-xs font-bold text-blue-700 hover:bg-blue-50">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-6">
        <!-- Greeting + Tabs -->
        <div class="bg-white p-5 rounded-2xl border border-blue-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Halo, {{ $student['name'] }}</h1>
                <div class="flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('student.dashboard', ['tab' => 'overview']) }}" class="px-4 py-1.5 rounded-xl text-xs font-bold {{ $activeTab === 'overview' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700' }}">Overview &amp; Smart Schedule</a>
                    <a href="{{ route('student.dashboard', ['tab' => 'tasks']) }}" class="px-4 py-1.5 rounded-xl text-xs font-bold {{ $activeTab === 'tasks' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700' }}">Tasks &amp; Grades</a>
                    <a href="{{ route('student.dashboard', ['tab' => 'attendance']) }}" class="px-4 py-1.5 rounded-xl text-xs font-bold {{ $activeTab === 'attendance' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700' }}">Smart Attendance &amp; Reflection</a>
                </div>
            </div>

            <form action="{{ route('student.classes.join') }}" method="POST" class="flex items-center gap-2 shrink-0">
                @csrf
                <input type="text" name="class_code" required placeholder="Join Class (RS-XXXX)" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-mono-code uppercase w-44">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Join</button>
            </form>
        </div>

        @if ($activeTab === 'overview')
            <!-- KPI Row -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-blue-100">
                    <div class="text-xs font-bold text-slate-500">Average Score</div>
                    <div class="text-2xl font-extrabold font-mono-code {{ $metrics['avg_score'] >= 75 ? 'text-blue-700' : 'text-rose-600' }} mt-1">{{ $metrics['avg_score'] }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-emerald-100">
                    <div class="text-xs font-bold text-slate-500">Attendance Rate</div>
                    <div class="text-2xl font-extrabold font-mono-code text-emerald-600 mt-1">{{ $metrics['attendance_rate'] }}%</div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-blue-100">
                    <div class="text-xs font-bold text-slate-500">Task Progress</div>
                    <div class="text-2xl font-extrabold font-mono-code text-slate-900 mt-1">{{ $metrics['completed_tasks'] }}/{{ $metrics['total_tasks'] }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/30">
                    <div class="text-xs font-bold text-amber-800">Teacher Reports</div>
                    <div class="text-2xl font-extrabold font-mono-code text-amber-700 mt-1">{{ count($reports) }}</div>
                </div>
            </div>

            <!-- Teacher-Verified Reports for Student -->
            @if (count($reports) > 0)
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Teacher-Verified Feedback &amp; Recommendations</h2>
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach ($reports as $rep)
                            <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-100 space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold {{ $rep['status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $rep['status_label'] }}</span>
                                    <span class="text-slate-400">{{ $rep['time_human'] }}</span>
                                </div>
                                <div class="text-sm font-extrabold text-slate-900">{{ $rep['title'] }}</div>
                                <div><strong>Pesan:</strong> {{ $rep['message'] }}</div>
                                <div><strong>Langkah Belajar:</strong> {{ $rep['action_steps'] }}</div>
                                <div><strong>Tujuan:</strong> {{ $rep['goal'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Smart Scheduler + Charts -->
            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Smart Scheduler (Priority &amp; Personal Activities)</h2>
                    <div class="space-y-2.5">
                        @foreach ($priorityTasks as $pt)
                            <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-100 flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-xs font-extrabold text-slate-900">{{ $pt['title'] }}</div>
                                    <div class="text-xs text-slate-600 mt-0.5">{{ $pt['reason'] }}</div>
                                    <div class="text-[11px] font-bold text-blue-700 mt-1">{{ $pt['slot'] }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $pt['priority'] === 'Tinggi' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $pt['priority'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div class="text-xs font-extrabold text-slate-700">Personal Activities &amp; Study Plan</div>
                        @foreach ($activities as $act)
                            <form action="{{ route('student.scheduler.toggle', $act['id']) }}" method="POST" class="flex items-center justify-between p-3 rounded-xl border {{ $act['completed'] ? 'bg-emerald-50/50 border-emerald-200' : 'bg-slate-50 border-slate-200/80' }}">
                                @csrf
                                <div>
                                    <div class="text-xs font-bold {{ $act['completed'] ? 'line-through text-slate-400' : 'text-slate-900' }}">{{ $act['title'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $act['time_slot'] }} &middot; {{ $act['category'] }}</div>
                                </div>
                                <button type="submit" class="px-3 py-1 rounded-lg text-[11px] font-bold {{ $act['completed'] ? 'bg-emerald-500 text-white' : 'bg-white border border-slate-300 text-slate-700' }}">
                                    {{ $act['completed'] ? 'Done' : 'Mark Done' }}
                                </button>
                            </form>
                        @endforeach

                        <form action="{{ route('student.scheduler.activity') }}" method="POST" class="grid sm:grid-cols-3 gap-2 pt-2">
                            @csrf
                            <input type="text" name="title" required placeholder="Tambah aktivitas/les..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            <input type="text" name="time_slot" required placeholder="Waktu (cth: Kamis 16:00)" class="px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            <div class="flex gap-1.5">
                                <input type="text" name="category" value="Aktivitas Pribadi" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">+</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white p-6 rounded-2xl border border-blue-100 space-y-3">
                    <h2 class="text-sm font-extrabold text-slate-900">Grade Statistics (vs KKM 75)</h2>
                    <div class="h-60"><canvas id="studentOverviewChart"></canvas></div>
                    <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                        <strong>Keterangan:</strong> Nilai di bawah garis kuning (KKM 75) otomatis dijadwalkan sebagai prioritas di Smart Scheduler.
                    </div>
                </div>
            </div>

        @elseif ($activeTab === 'tasks')
            <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                <h2 class="text-sm font-extrabold text-slate-900">Tasks, Exams &amp; 3-Stage Progress Tracker</h2>
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach ($assignments as $a)
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/40 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-bold text-blue-600">{{ $a['subject'] }} &middot; {{ $a['type'] }}</span>
                                    <h3 class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $a['title'] }}</h3>
                                    <p class="text-xs text-slate-500 mt-1">{{ $a['description'] }}</p>
                                </div>
                                <span class="text-[11px] font-mono-code px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600 shrink-0">{{ $a['due_date'] }}</span>
                            </div>

                            @if ($a['grade'])
                                <div class="p-2.5 rounded-lg text-xs font-bold flex justify-between {{ $a['grade']['score'] >= $a['kkm'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    <span>Score: {{ $a['grade']['score'] }} / KKM {{ $a['kkm'] }}</span>
                                    <span>{{ $a['grade']['score'] >= $a['kkm'] ? 'Tuntas' : 'Perlu Latihan' }}</span>
                                </div>
                            @endif

                            <form action="{{ route('student.assignments.progress', $a['id']) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <select name="status" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                                    <option value="Belum Mulai" {{ $a['progress_status'] === 'Belum Mulai' ? 'selected' : '' }}>Belum Mulai</option>
                                    <option value="Dikerjakan" {{ $a['progress_status'] === 'Dikerjakan' ? 'selected' : '' }}>Dikerjakan</option>
                                    <option value="Selesai" {{ $a['progress_status'] === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                                <input type="text" name="note" value="{{ $a['submission']['note'] ?? '' }}" placeholder="Catatan progres..." class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold">Update</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>

        @else
            <div class="grid lg:grid-cols-2 gap-6">
                <!-- Smart Attendance -->
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Smart Attendance</h2>
                    <form action="{{ route('student.attendance.checkin') }}" method="POST" class="space-y-3">
                        @csrf
                        <select name="class_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                            @foreach ($classes as $cls)
                                <option value="{{ $cls['id'] }}">{{ $cls['name'] }} {{ in_array($cls['id'], $checkedInTodayClassIds, true) ? '(Checked-in)' : '' }}</option>
                            @endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="status" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                                <option value="Hadir">Hadir</option><option value="Izin">Izin</option>
                            </select>
                            <input type="text" name="note" placeholder="Note..." class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">Check-in Attendance</button>
                    </form>

                    <div class="h-44 pt-2"><canvas id="studentAttChart"></canvas></div>
                    <div class="text-xs text-slate-600"><strong>Keterangan:</strong> Grafik hijau menunjukkan persentase kehadiran kumulatif Anda.</div>
                </div>

                <!-- Reflection Check-in -->
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Reflection Check-in</h2>
                    <form action="{{ route('student.reflection.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <select name="class_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                            @foreach ($classes as $cls)<option value="{{ $cls['id'] }}">{{ $cls['name'] }}</option>@endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="mood" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                                <option value="Semangat">Semangat</option><option value="Fokus">Fokus</option><option value="Lelah">Lelah</option><option value="Butuh Bantuan">Butuh Bantuan</option>
                            </select>
                            <select name="understanding" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                                <option value="5">Paham 5/5</option><option value="4">Paham 4/5</option><option value="3">Paham 3/5</option><option value="2">Paham 2/5</option><option value="1">Paham 1/5</option>
                            </select>
                        </div>
                        <textarea name="note" required rows="3" placeholder="Materi apa yang sudah dikuasai atau masih perlu dibantu?" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">Submit Reflection</button>
                    </form>
                </div>
            </div>
        @endif
    </main>
</div>

@push('scripts')
<script>
    @if ($activeTab === 'overview')
        renderSmoothLineChart('studentOverviewChart', @json($gradeChart['labels']), @json($gradeChart['scores']), {
            label: 'Nilai Saya',
            color: '#2563eb',
            kkm: 75
        });
    @elseif ($activeTab === 'attendance')
        renderSmoothLineChart('studentAttChart', @json($attChart['labels']), @json($attChart['values']), {
            label: 'Kehadiran (%)',
            color: '#10b981',
            fillTop: 'rgba(16, 185, 129, 0.22)',
            fillBottom: 'rgba(16, 185, 129, 0.01)'
        });
    @endif
</script>
@endpush
@endsection
