@extends('layouts.app')

@section('title', 'Portal Orang Tua — RuangSekolah SMK 1')

@section('content')
<div class="min-h-screen bg-slate-50 pb-16">
    <!-- Topbar -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-blue-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-extrabold">R</div>
                <div>
                    <div class="font-extrabold text-slate-900 text-sm leading-none">RuangSekolah</div>
                    <div class="text-[10px] text-blue-600 font-bold uppercase tracking-wider mt-0.5">Portal Orang Tua &middot; SMK 1</div>
                </div>
            </a>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-bold text-slate-900">{{ $parent['name'] }}</div>
                    <div class="text-[11px] text-slate-500">{{ $parent['email'] }}</div>
                </div>
                <form action="{{ route('auth.logout') }}" method="POST">@csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl border border-blue-200 text-xs font-bold text-blue-700 hover:bg-blue-50">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-6">
        <!-- Child Switcher + 4 Indonesian Tabs -->
        <div class="bg-white p-5 rounded-2xl border border-blue-100 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-slate-500 mr-1">Anak:</span>
                    @forelse ($children as $ch)
                        <a href="{{ route('parent.dashboard', ['tab' => $activeTab, 'child_id' => $ch['id']]) }}"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ ($activeChild && $activeChild['id'] === $ch['id']) ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                            {{ $ch['name'] }}
                        </a>
                    @empty
                        <span class="text-xs text-slate-500">Belum ada anak tertaut.</span>
                    @endforelse
                </div>

                <form action="{{ route('parent.link-child') }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    <input type="text" name="parent_code" required placeholder="Kode Anak (WALI-XXXX)" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-mono-code uppercase w-44">
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-900 text-xs font-bold">+ Tautkan Anak</button>
                </form>
            </div>

            <div class="flex flex-wrap gap-2 pt-3 border-t border-slate-100">
                @php
                    $cParam = $activeChild ? ['child_id' => $activeChild['id']] : [];
                @endphp
                <a href="{{ route('parent.dashboard', array_merge($cParam, ['tab' => 'home'])) }}" class="px-4 py-2 rounded-xl text-xs font-bold {{ $activeTab === 'home' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-blue-50' }}">Beranda</a>
                <a href="{{ route('parent.dashboard', array_merge($cParam, ['tab' => 'messages'])) }}" class="px-4 py-2 rounded-xl text-xs font-bold {{ $activeTab === 'messages' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-blue-50' }}">Pesan &amp; Laporan</a>
                <a href="{{ route('parent.dashboard', array_merge($cParam, ['tab' => 'grades'])) }}" class="px-4 py-2 rounded-xl text-xs font-bold {{ $activeTab === 'grades' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-blue-50' }}">Nilai, Tugas &amp; Ujian</a>
                <a href="{{ route('parent.dashboard', array_merge($cParam, ['tab' => 'attendance'])) }}" class="px-4 py-2 rounded-xl text-xs font-bold {{ $activeTab === 'attendance' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-blue-50' }}">Kehadiran</a>
            </div>
        </div>

        @if ($activeChild && $risk)
            @if ($activeTab === 'home')
                <!-- Priority Unread Message Banner at Top of Home -->
                @if ($unreadPriorityReport)
                    <div class="p-5 rounded-2xl bg-amber-50 border-2 border-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-2 text-xs font-extrabold text-amber-900 uppercase tracking-wide">
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                                Perhatian Khusus &middot; Belum Dibaca
                            </div>
                            <h2 class="text-base font-extrabold text-slate-900">{{ $unreadPriorityReport['title'] }}</h2>
                            <p class="text-xs text-slate-700">{{ \Illuminate\Support\Str::limit($unreadPriorityReport['message'], 135) }}</p>
                        </div>
                        <a href="{{ route('parent.dashboard', ['tab' => 'messages', 'child_id' => $activeChild['id'], 'report_id' => $unreadPriorityReport['id']]) }}"
                           class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shrink-0 text-center">
                            Lihat Pesan &rarr;
                        </a>
                    </div>
                @endif

                <!-- Simple Summary Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-blue-100">
                        <div class="text-xs font-bold text-slate-500">Rata-rata Nilai</div>
                        <div class="text-2xl font-extrabold font-mono-code {{ $risk['avg_score'] >= 75 ? 'text-blue-700' : 'text-rose-600' }} mt-1">{{ $risk['avg_score'] }}</div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-emerald-100">
                        <div class="text-xs font-bold text-slate-500">Tingkat Kehadiran</div>
                        <div class="text-2xl font-extrabold font-mono-code text-emerald-600 mt-1">{{ $risk['attendance_rate'] }}%</div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-blue-100">
                        <div class="text-xs font-bold text-slate-500">Status Belajar</div>
                        <div class="text-base font-extrabold mt-1.5 {{ $risk['risk_level'] === 'Tinggi' ? 'text-rose-600' : ($risk['risk_level'] === 'Sedang' ? 'text-amber-600' : 'text-emerald-600') }}">
                            {{ $risk['risk_level'] === 'Tinggi' ? 'Perlu Pendampingan' : ($risk['risk_level'] === 'Sedang' ? 'Perlu Dipantau' : 'Baik & Stabil') }}
                        </div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-blue-100">
                        <div class="text-xs font-bold text-slate-500">Laporan Masuk</div>
                        <div class="text-2xl font-extrabold font-mono-code text-slate-900 mt-1">{{ count($reports) }}</div>
                    </div>
                </div>

                <!-- Two Side-by-side Smooth Charts (Different Colors) -->
                <div class="grid lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-3">
                        <h2 class="text-sm font-extrabold text-blue-700">Statistik Nilai Anak (KKM 75)</h2>
                        <div class="h-56"><canvas id="parentHomeGradeChart"></canvas></div>
                        <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                            <strong>Keterangan:</strong> Garis biru menunjukkan perkembangan nilai anak, garis kuning putus-putus adalah batas KKM 75.
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-emerald-100 space-y-3">
                        <h2 class="text-sm font-extrabold text-emerald-700">Statistik Kehadiran Anak (%)</h2>
                        <div class="h-56"><canvas id="parentHomeAttChart"></canvas></div>
                        <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                            <strong>Keterangan:</strong> Garis hijau menunjukkan tren kehadiran {{ $activeChild['name'] }} di SMK 1.
                        </div>
                    </div>
                </div>

                <!-- Dynamic Parent Nudge -->
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Panduan Pendampingan di Rumah</h2>
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach ($nudges as $ndg)
                            <form action="{{ route('parent.nudges.toggle', $ndg['key']) }}" method="POST"
                                  class="p-4 rounded-xl border {{ $ndg['done'] ? 'bg-emerald-50/50 border-emerald-200' : 'bg-blue-50/40 border-blue-100' }} flex items-start justify-between gap-3">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $activeChild['id'] }}">
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700">{{ $ndg['tag'] }}</span>
                                    <div class="text-xs font-extrabold text-slate-900 mt-0.5 {{ $ndg['done'] ? 'line-through text-slate-400' : '' }}">{{ $ndg['title'] }}</div>
                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $ndg['detail'] }}</p>
                                </div>
                                <button type="submit" class="px-3 py-1 rounded-lg text-[11px] font-bold shrink-0 {{ $ndg['done'] ? 'bg-emerald-500 text-white' : 'bg-white border border-blue-200 text-blue-700' }}">
                                    {{ $ndg['done'] ? 'Selesai' : 'Tandai' }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>

            @elseif ($activeTab === 'messages')
                <div class="space-y-4">
                    @forelse ($reports as $rep)
                        <div class="bg-white p-6 rounded-2xl border {{ $highlightReportId === $rep['id'] ? 'border-blue-500 ring-2 ring-blue-100' : 'border-blue-100' }} space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-3 py-0.5 rounded-full text-xs font-bold {{ $rep['status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $rep['status_label'] }}
                                </span>
                                <span class="text-xs text-slate-400">{{ $rep['class_name'] }} &middot; {{ $rep['time_human'] }}</span>
                            </div>

                            <h2 class="text-base font-extrabold text-slate-900">{{ $rep['title'] }}</h2>

                            <div class="grid sm:grid-cols-2 gap-3 text-xs">
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <strong class="block text-slate-900 mb-1">Pesan:</strong>
                                    <p class="text-slate-700 leading-relaxed">{{ $rep['message'] }}</p>
                                </div>
                                <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-100">
                                    <strong class="block text-blue-900 mb-1">Apa yang Harus Dilakukan:</strong>
                                    <p class="text-slate-700 leading-relaxed">{{ $rep['action_steps'] }}</p>
                                </div>
                                <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-100">
                                    <strong class="block text-amber-900 mb-1">Tujuan:</strong>
                                    <p class="text-slate-700 leading-relaxed">{{ $rep['goal'] }}</p>
                                </div>
                                <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100">
                                    <strong class="block text-emerald-900 mb-1">Capaian:</strong>
                                    <p class="text-slate-700 leading-relaxed">{{ $rep['achievement'] }}</p>
                                </div>
                            </div>

                            @if (!empty($rep['teacher_note']))
                                <div class="text-xs bg-blue-50 px-4 py-2.5 rounded-xl text-blue-900">
                                    <strong>Catatan Guru:</strong> {{ $rep['teacher_note'] }}
                                </div>
                            @endif

                            @if ($rep['parent_acknowledged'])
                                <div class="text-xs bg-emerald-50 px-4 py-2.5 rounded-xl text-emerald-800">
                                    <strong>Tanggapan Anda:</strong> {{ $rep['parent_reply'] }}
                                </div>
                            @else
                                <form action="{{ route('parent.reports.acknowledge', $rep['id']) }}" method="POST" class="flex flex-col sm:flex-row gap-2 pt-2">
                                    @csrf
                                    <input type="text" name="parent_reply" placeholder="Tulis tanggapan singkat untuk guru (opsional)..." class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 text-xs">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">Konfirmasi Sudah Dibaca</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="bg-white p-8 rounded-2xl border border-dashed border-blue-200 text-center text-xs text-slate-500">
                            Belum ada pesan atau laporan yang masuk untuk {{ $activeChild['name'] }}.
                        </div>
                    @endforelse
                </div>

            @elseif ($activeTab === 'grades')
                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-3">
                    <h2 class="text-sm font-extrabold text-blue-700">Grafik Statistik Nilai (KKM 75)</h2>
                    <div class="h-60"><canvas id="parentOnlyGradeChart"></canvas></div>
                    <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                        <strong>Keterangan:</strong> Grafik menunjukkan seluruh nilai kuis, praktikum, dan ujian anak terhadap KKM 75.
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-blue-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-blue-100 font-extrabold text-sm text-slate-900">Ringkasan Nilai, Tugas, dan Ujian</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-blue-50/50 text-xs text-slate-600 uppercase">
                                <tr>
                                    <th class="px-6 py-3">Mata Pelajaran &amp; Penilaian</th>
                                    <th class="px-6 py-3">Jenis</th>
                                    <th class="px-6 py-3">Progres Tugas</th>
                                    <th class="px-6 py-3">Nilai</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($assignments as $a)
                                    <tr>
                                        <td class="px-6 py-3.5">
                                            <div class="font-bold text-slate-900">{{ $a['title'] }}</div>
                                            <div class="text-xs text-slate-400">{{ $a['subject'] }} &middot; Tenggat {{ $a['due_date'] }}</div>
                                        </td>
                                        <td class="px-6 py-3.5 text-xs font-semibold text-slate-600">{{ $a['type'] }}</td>
                                        <td class="px-6 py-3.5">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $a['progress_status'] === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $a['progress_status'] }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-3.5 font-mono-code font-extrabold {{ $a['score'] !== null ? ($a['score'] >= $a['kkm'] ? 'text-blue-700' : 'text-rose-600') : 'text-slate-400' }}">
                                            {{ $a['score'] !== null ? $a['score'] : 'Belum dinilai' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            @else
                <div class="bg-white p-6 rounded-2xl border border-emerald-100 space-y-3">
                    <h2 class="text-sm font-extrabold text-emerald-700">Grafik Statistik Kehadiran Anak (%)</h2>
                    <div class="h-60"><canvas id="parentOnlyAttChart"></canvas></div>
                    <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">
                        <strong>Keterangan:</strong> Persentase kehadiran dihitung dari seluruh catatan presensi di kelas SMK 1.
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-blue-100 space-y-3">
                    <h2 class="text-sm font-extrabold text-slate-900">Riwayat Kehadiran</h2>
                    @foreach ($attendance as $att)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-900">{{ $att['class_name'] }}</div>
                                <div class="text-slate-500 mt-0.5">{{ $att['note'] }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-2.5 py-0.5 rounded-full font-bold {{ $att['status'] === 'Hadir' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">{{ $att['status'] }}</span>
                                <div class="text-[11px] font-mono-code text-slate-400 mt-1">{{ $att['date'] }} &middot; {{ $att['time'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </main>
</div>

@if ($activeChild)
@push('scripts')
<script>
    @if ($activeTab === 'home')
        renderSmoothLineChart('parentHomeGradeChart', @json($gradeChart['labels']), @json($gradeChart['scores']), {
            label: 'Nilai Anak',
            color: '#2563eb',
            kkm: 75
        });
        renderSmoothLineChart('parentHomeAttChart', @json($attChart['labels']), @json($attChart['values']), {
            label: 'Kehadiran (%)',
            color: '#10b981',
            fillTop: 'rgba(16, 185, 129, 0.22)',
            fillBottom: 'rgba(16, 185, 129, 0.01)'
        });
    @elseif ($activeTab === 'grades')
        renderSmoothLineChart('parentOnlyGradeChart', @json($gradeChart['labels']), @json($gradeChart['scores']), {
            label: 'Nilai Anak',
            color: '#2563eb',
            kkm: 75
        });
    @elseif ($activeTab === 'attendance')
        renderSmoothLineChart('parentOnlyAttChart', @json($attChart['labels']), @json($attChart['values']), {
            label: 'Kehadiran (%)',
            color: '#10b981',
            fillTop: 'rgba(16, 185, 129, 0.22)',
            fillBottom: 'rgba(16, 185, 129, 0.01)'
        });
    @endif
</script>
@endpush
@endif
@endsection
