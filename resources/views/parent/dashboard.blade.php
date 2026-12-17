@extends('layouts.app')

@section('title', 'Parent Hub — RuangSekolah')
@section('meta_description', 'Parent Hub RuangSekolah: pantau nilai, kehadiran, tugas, dan laporan analisis anak.')

@php
    $featured = $unreadPriorityReport ?? ($reports[0] ?? null);
    $pendingCount = collect($assignments)->filter(fn ($a) => ($a['progress_status'] ?? '') !== 'Selesai')->count();
    $riskLevel = $risk['risk_level'] ?? null;
    $riskBadge = $riskLevel === 'Tinggi' ? 'rs-badge-danger' : ($riskLevel === 'Sedang' ? 'rs-badge-warning' : 'rs-badge-success');
    $riskText = $riskLevel === 'Tinggi' ? 'Risiko Tinggi' : ($riskLevel === 'Sedang' ? 'Perlu Dipantau' : 'Stabil');
    $attBadge = fn ($s) => $s === 'Hadir' ? 'rs-badge-success' : ($s === 'Alpha' ? 'rs-badge-danger' : 'rs-badge-warning');
    $repBadge = fn ($r) => ($r['status'] ?? '') === 'approved' ? ['rs-badge-success', 'Terverifikasi Guru'] : ['rs-badge-danger', 'Belum Diverifikasi Guru'];
    $nudgeDone = collect($nudges)->where('done', true)->count();
@endphp

@section('content')
<div class="min-h-screen pb-20">
    {{-- Header --}}
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200/80">
        <div class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo-ruangsekolah.png') }}" alt="RuangSekolah" class="h-9 sm:h-10 w-auto object-contain">
                <span class="border-l border-slate-200 pl-3 text-xs font-medium text-slate-500">Parent Hub</span>
            </a>
            <div class="flex items-center gap-3">
                <button type="button" onclick="openModal('linkChildModal')" class="rs-btn rs-btn-outline rs-btn-sm">+ Tautkan Anak</button>
                <div class="text-right hidden md:block">
                    <div class="text-sm font-semibold text-slate-900 leading-tight">{{ $parent['name'] }}</div>
                    <div class="text-xs text-slate-500">{{ $parent['email'] ?? '' }}</div>
                </div>
                <form action="{{ route('auth.logout') }}" method="POST">@csrf
                    <button type="submit" class="rs-btn rs-btn-ghost rs-btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="w-full max-w-[1440px] mx-auto px-5 sm:px-8 pt-8 space-y-6">
        @if (!$activeChild)
            <section class="rs-card rs-fade-up p-10 text-center max-w-xl mx-auto space-y-4">
                <h1 class="rs-page-title">Belum ada anak tertaut</h1>
                <p class="rs-card-desc">Masukkan Kode Tautan Anak dari Student Hub.</p>
                <button type="button" onclick="openModal('linkChildModal')" class="rs-btn rs-btn-primary">+ Tautkan Anak</button>
            </section>
        @else
            {{-- (1) Status Ringkas Anak --}}
            <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-brand-50 text-brand font-display font-extrabold text-lg flex items-center justify-center">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($activeChild['name'], 0, 1)) }}
                        </div>
                        <div>
                            <div class="rs-label">Status Ringkas Anak</div>
                            <h1 class="rs-page-title">{{ $activeChild['name'] }}</h1>
                        </div>
                        @if ($risk)
                            <span class="rs-badge {{ $riskBadge }}">{{ $riskText }}</span>
                        @endif
                    </div>
                    @if (count($children) > 1)
                        <div class="flex flex-wrap gap-2" role="tablist">
                            @foreach ($children as $ch)
                                <a href="{{ route('parent.dashboard', ['child_id' => $ch['id']]) }}"
                                   class="rs-tab" aria-selected="{{ $activeChild['id'] === $ch['id'] ? 'true' : 'false' }}">{{ $ch['name'] }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <div class="rs-label">Rata-rata Nilai</div>
                        <div class="rs-stat-value num mt-1 {{ ($risk['avg_score'] ?? 0) >= 75 ? 'text-brand' : 'text-rose-600' }}">{{ $risk['avg_score'] ?? 0 }}</div>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <div class="rs-label">Kehadiran</div>
                        <div class="rs-stat-value num mt-1 text-sky-600">{{ $risk['attendance_rate'] ?? 0 }}%</div>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <div class="rs-label">Tugas Belum Selesai</div>
                        <div class="rs-stat-value num mt-1 {{ $pendingCount > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $pendingCount }}</div>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <div class="rs-label">Laporan Masuk</div>
                        <div class="rs-stat-value num mt-1 text-slate-900">{{ count($reports) }}</div>
                    </div>
                </div>
            </section>

            <div class="grid lg:grid-cols-5 gap-6">
                {{-- (2) Laporan Analisis Terbaru --}}
                <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-5 lg:col-span-3 {{ $featured && $highlightReportId === $featured['id'] ? 'ring-2 ring-brand/30' : '' }}">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="rs-card-title">Laporan Analisis Terbaru</h2>
                        @if ($featured)
                            @php [$fCls, $fTxt] = $repBadge($featured); @endphp
                            <span class="rs-badge {{ $fCls }}">{{ $fTxt }}</span>
                        @endif
                    </div>

                    @if ($featured)
                        <div class="space-y-2">
                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <span>{{ $featured['class_name'] }}</span><span>&middot;</span><span class="num">{{ $featured['time_human'] }}</span>
                                @if (!$featured['parent_acknowledged'])
                                    <span class="rs-badge rs-badge-warning">Menunggu Tanggapan</span>
                                @endif
                            </div>
                            <h3 class="font-display text-lg font-bold text-slate-900">{{ $featured['title'] }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed line-clamp-3">{{ $featured['message'] }}</p>
                        </div>

                        @if (!empty($featured['action_steps']))
                            <div class="rounded-2xl bg-brand-50 p-5">
                                <div class="rs-label text-brand mb-1">Langkah di Rumah</div>
                                <p class="text-sm text-slate-700 leading-relaxed">{{ $featured['action_steps'] }}</p>
                            </div>
                        @endif

                        @if ($featured['parent_acknowledged'])
                            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                <strong>Tanggapan Anda:</strong> {{ $featured['parent_reply'] }}
                            </div>
                        @else
                            <form action="{{ route('parent.reports.acknowledge', $featured['id']) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                <input type="text" name="parent_reply" placeholder="Tanggapan singkat untuk guru (opsional)" class="rs-input flex-1">
                                <button type="submit" class="rs-btn rs-btn-primary">Konfirmasi Sudah Dibaca</button>
                            </form>
                        @endif
                    @else
                        <p class="rs-card-desc">Belum ada laporan untuk {{ $activeChild['name'] }}.</p>
                    @endif
                </section>

                {{-- (3) AI Parent Nudge --}}
                <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-4 lg:col-span-2">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="rs-card-title">AI Parent Nudge</h2>
                        <span class="rs-badge rs-badge-info"><span class="num">{{ $nudgeDone }}/{{ count($nudges) }}</span>&nbsp;selesai</span>
                    </div>
                    <div class="space-y-3">
                        @forelse ($nudges as $ndg)
                            <form action="{{ route('parent.nudges.toggle', $ndg['key']) }}" method="POST">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $activeChild['id'] }}">
                                <button type="submit" class="w-full text-left flex items-start gap-3 p-4 rounded-2xl border transition hover:border-brand/40 {{ $ndg['done'] ? 'bg-emerald-50/60 border-emerald-200' : 'bg-white border-slate-200' }}">
                                    <span class="mt-0.5 w-5 h-5 rounded-md border-2 flex items-center justify-center shrink-0 text-[11px] font-bold {{ $ndg['done'] ? 'bg-emerald-500 border-emerald-500 text-white' : 'border-slate-300 text-transparent' }}">&#10003;</span>
                                    <span class="min-w-0">
                                        <span class="rs-label">{{ $ndg['tag'] }}</span>
                                        <span class="block text-sm font-semibold mt-0.5 {{ $ndg['done'] ? 'line-through text-slate-400' : 'text-slate-900' }}">{{ $ndg['title'] }}</span>
                                        <span class="block text-xs text-slate-500 mt-0.5 line-clamp-1">{{ $ndg['detail'] }}</span>
                                    </span>
                                </button>
                            </form>
                        @empty
                            <p class="rs-card-desc">Belum ada panduan.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- Nilai + Kehadiran --}}
            <div class="grid lg:grid-cols-2 gap-6">
                <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="rs-card-title">Nilai</h2>
                            <div class="flex items-center gap-3 mt-2">
                                <span class="rs-stat-value num text-brand">{{ $risk['avg_score'] ?? 0 }}</span>
                                @if (($risk['avg_score'] ?? 0) >= 75)
                                    <span class="rs-badge rs-badge-success">Tuntas KKM</span>
                                @else
                                    <span class="rs-badge rs-badge-danger">Di bawah KKM</span>
                                @endif
                            </div>
                        </div>
                        <span class="rs-badge rs-badge-neutral">KKM <span class="num">&nbsp;75</span></span>
                    </div>
                    <div class="h-56"><canvas id="parentGradeChart"></canvas></div>
                    <ul class="divide-y divide-slate-100">
                        @forelse (array_slice($grades, 0, 5) as $g)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="truncate text-slate-700">{{ $g['assignment_title'] ?? '-' }}</span>
                                <span class="num font-semibold {{ ($g['score'] ?? 0) >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $g['score'] }}</span>
                            </li>
                        @empty
                            <li class="py-2.5 text-sm text-slate-500">Belum ada nilai.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-5">
                    <div>
                        <h2 class="rs-card-title">Kehadiran</h2>
                        <div class="flex items-center gap-3 mt-2">
                            <span class="rs-stat-value num text-sky-600">{{ $risk['attendance_rate'] ?? 0 }}%</span>
                            <span class="rs-badge rs-badge-neutral"><span class="num">{{ count($attendance) }}</span>&nbsp;catatan</span>
                        </div>
                    </div>
                    <div class="h-56"><canvas id="parentAttChart"></canvas></div>
                    <ul class="divide-y divide-slate-100 max-h-60 overflow-y-auto pr-1">
                        @forelse ($attendance as $att)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <div class="truncate text-slate-700">{{ $att['class_name'] }}</div>
                                    <div class="num text-xs text-slate-400">{{ $att['date'] }} &middot; {{ $att['time'] ?? '' }}</div>
                                </div>
                                <span class="rs-badge {{ $attBadge($att['status']) }}">{{ $att['status'] }}</span>
                            </li>
                        @empty
                            <li class="py-2.5 text-sm text-slate-500">Belum ada catatan kehadiran.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            {{-- Tugas --}}
            <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="rs-card-title">Tugas &amp; Ujian</h2>
                    <span class="rs-badge rs-badge-warning"><span class="num">{{ $pendingCount }}</span>&nbsp;belum selesai</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="rs-table w-full">
                        <thead>
                            <tr><th>Tugas</th><th>Jenis</th><th>Tenggat</th><th>Status</th><th>Nilai</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($assignments as $a)
                                <tr>
                                    <td>
                                        <div class="font-semibold text-slate-900">{{ $a['title'] }}</div>
                                        <div class="text-xs text-slate-500">{{ $a['subject'] }}</div>
                                    </td>
                                    <td class="text-slate-600">{{ $a['type'] ?? '-' }}</td>
                                    <td class="num text-slate-600">{{ $a['due_date'] }}</td>
                                    <td>
                                        <span class="rs-badge {{ $a['progress_status'] === 'Selesai' ? 'rs-badge-success' : 'rs-badge-warning' }}">{{ $a['progress_status'] }}</span>
                                    </td>
                                    <td class="num font-semibold {{ $a['score'] !== null ? ($a['score'] >= ($a['kkm'] ?? 75) ? 'text-emerald-600' : 'text-rose-600') : 'text-slate-400' }}">
                                        {{ $a['score'] !== null ? $a['score'] : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-slate-500">Belum ada tugas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Riwayat Laporan --}}
            <section class="rs-card rs-fade-up p-6 sm:p-7 space-y-4" id="riwayat-laporan">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="rs-card-title">Riwayat Laporan</h2>
                    <span class="rs-badge rs-badge-neutral"><span class="num">{{ count($reports) }}</span>&nbsp;laporan</span>
                </div>
                <div class="space-y-4">
                    @forelse ($reports as $rep)
                        @php [$rCls, $rTxt] = $repBadge($rep); @endphp
                        <details id="report-{{ $rep['id'] }}" class="group rounded-2xl border p-5 {{ $highlightReportId === $rep['id'] ? 'border-brand ring-2 ring-brand/20' : 'border-slate-200' }}" {{ $highlightReportId === $rep['id'] ? 'open' : '' }}>
                            <summary class="flex flex-wrap items-center justify-between gap-3 cursor-pointer list-none">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900">{{ $rep['title'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $rep['class_name'] }} &middot; <span class="num">{{ $rep['time_human'] }}</span></div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($rep['parent_acknowledged'])
                                        <span class="rs-badge rs-badge-success">Sudah Dibaca</span>
                                    @else
                                        <span class="rs-badge rs-badge-warning">Menunggu</span>
                                    @endif
                                    <span class="rs-badge {{ $rCls }}">{{ $rTxt }}</span>
                                </div>
                            </summary>
                            <div class="mt-4 space-y-4">
                                <div class="grid sm:grid-cols-2 gap-3 text-sm">
                                    <div class="rounded-xl bg-slate-50 p-4"><div class="rs-label mb-1">Pesan</div><p class="text-slate-700 leading-relaxed">{{ $rep['message'] }}</p></div>
                                    <div class="rounded-xl bg-brand-50 p-4"><div class="rs-label mb-1">Langkah di Rumah</div><p class="text-slate-700 leading-relaxed">{{ $rep['action_steps'] ?? '-' }}</p></div>
                                    <div class="rounded-xl bg-amber-50/70 p-4"><div class="rs-label mb-1">Tujuan</div><p class="text-slate-700 leading-relaxed">{{ $rep['goal'] ?? '-' }}</p></div>
                                    <div class="rounded-xl bg-emerald-50/70 p-4"><div class="rs-label mb-1">Capaian</div><p class="text-slate-700 leading-relaxed">{{ $rep['achievement'] ?? '-' }}</p></div>
                                </div>
                                @if (!empty($rep['teacher_note']))
                                    <div class="rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900"><strong>Catatan Guru:</strong> {{ $rep['teacher_note'] }}</div>
                                @endif
                                @if ($rep['parent_acknowledged'])
                                    <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><strong>Tanggapan Anda:</strong> {{ $rep['parent_reply'] }}</div>
                                @else
                                    <form action="{{ route('parent.reports.acknowledge', $rep['id']) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                        @csrf
                                        <input type="text" name="parent_reply" placeholder="Tanggapan singkat untuk guru (opsional)" class="rs-input flex-1">
                                        <button type="submit" class="rs-btn rs-btn-primary">Konfirmasi Sudah Dibaca</button>
                                    </form>
                                @endif
                            </div>
                        </details>
                    @empty
                        <p class="rs-card-desc">Belum ada laporan untuk {{ $activeChild['name'] }}.</p>
                    @endforelse
                </div>
            </section>
        @endif
    </main>
</div>

{{-- Modal Tautkan Anak --}}
<div id="linkChildModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-5 bg-slate-900/40 backdrop-blur-sm" onclick="if (event.target === this) closeModal('linkChildModal')">
    <div class="rs-card rs-fade-up w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="rs-card-title">Tautkan Anak</h2>
            <button type="button" onclick="closeModal('linkChildModal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <p class="rs-card-desc">Kode tersedia di Student Hub anak.</p>
        <form action="{{ route('parent.link-child') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="parent_code" required maxlength="20" placeholder="WALI-XXXX" class="rs-input w-full num uppercase">
            <button type="submit" class="rs-btn rs-btn-primary w-full">Tautkan</button>
        </form>
    </div>
</div>

@if ($activeChild)
@push('scripts')
<script>
    renderSmoothLineChart('parentGradeChart', @json($gradeChart['labels']), @json($gradeChart['scores']), {
        label: 'Nilai', color: '#004A99', kkm: 75, max: 100
    });
    renderSmoothLineChart('parentAttChart', @json($attChart['labels']), @json($attChart['values']), {
        label: 'Kehadiran (%)', color: '#0EA5E9', max: 100,
        fillTop: 'rgba(14, 165, 233, 0.18)', fillBottom: 'rgba(14, 165, 233, 0)'
    });
    @if ($highlightReportId)
        document.getElementById('report-{{ $highlightReportId }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    @endif
</script>
@endpush
@endif
@endsection
