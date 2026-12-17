<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RuangSekolah — SMK 1')</title>
    <meta name="description" content="@yield('meta_description', 'RuangSekolah: Teacher Hub, Student Hub, dan Parent Hub dalam satu platform pemantauan belajar.')">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ruangsekolah.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-ruangsekolah.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                        display: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: { DEFAULT: '#1769AA', light: '#EAF4FF', 600: '#1B7BC9', 700: '#1769AA', 800: '#12558C', 900: '#0D3F69' },
                        mint: { DEFAULT: '#8DD6B0', dark: '#047857' },
                        sun: { DEFAULT: '#F7C95C', bg: '#FFFBEB', dark: '#92400E' },
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-[#F7FAFC] text-slate-700 antialiased selection:bg-[#EAF4FF] selection:text-[#1769AA]">
    @if (session('success'))
        <div id="flash-toast" class="fixed top-4 right-4 z-50 max-w-md bg-white text-slate-800 border border-[#8DD6B0] border-l-4 border-l-[#047857] px-4 py-3 rounded-xl shadow-lg flex items-start gap-3 transition-opacity">
            <span class="w-5 h-5 rounded-full bg-emerald-50 text-[#047857] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">&#10003;</span>
            <div class="text-sm leading-relaxed">{{ session('success') }}</div>
            <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-700 ml-2">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div id="flash-toast-err" class="fixed top-4 right-4 z-50 max-w-md bg-white text-slate-800 border border-[#FDA4AF] border-l-4 border-l-[#E11D48] px-4 py-3 rounded-xl shadow-lg flex items-start gap-3 transition-opacity">
            <span class="w-5 h-5 rounded-full bg-rose-50 text-[#E11D48] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">!</span>
            <div class="text-sm leading-relaxed">{{ session('error') }}</div>
            <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-700 ml-2">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="fixed top-4 right-4 z-50 max-w-md bg-white text-slate-800 border border-[#FDA4AF] border-l-4 border-l-[#E11D48] px-4 py-3 rounded-xl shadow-lg text-sm">
            <div class="font-bold text-[#E11D48] mb-1">Periksa kembali input Anda:</div>
            <ul class="list-disc list-inside space-y-0.5 text-slate-600">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')

    <script>
        function copyText(text, btn) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = 'Tersalin';
                setTimeout(() => { btn.innerHTML = orig; }, 1400);
            }
        }

        function openModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }
        function closeModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }

        function rsToggleSidebar(forceClose) {
            const sb = document.getElementById('rs-sidebar');
            const bd = document.getElementById('rs-backdrop');
            if (!sb || !bd) return;
            const open = forceClose ? false : !sb.classList.contains('is-open');
            sb.classList.toggle('is-open', open);
            bd.classList.toggle('hidden', !open);
        }

        function rsSwitchTab(group, tab, e) {
            if (e) e.preventDefault();
            document.querySelectorAll('[data-tab-panel="' + group + '"]').forEach(p => {
                p.classList.toggle('hidden', p.dataset.tab !== tab);
            });
            document.querySelectorAll('[data-tab-btn="' + group + '"]').forEach(b => {
                const active = b.dataset.tab === tab;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
                if (active) {
                    const t = document.getElementById('rs-topbar-title');
                    const d = document.getElementById('rs-topbar-desc');
                    if (t && b.dataset.tabTitle) t.textContent = b.dataset.tabTitle;
                    if (d && b.dataset.tabDesc) d.textContent = b.dataset.tabDesc;
                }
            });
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            history.replaceState(null, '', url);
            rsToggleSidebar(true);
            window.dispatchEvent(new Event('resize'));
        }

        const RS_COLORS = { primary: '#1769AA', sky: '#0EA5E9', mint: '#8DD6B0', yellow: '#F7C95C', rose: '#E11D48' };
        const RS_GRID = 'rgba(148,163,184,0.18)';

        function rsChartDefaults() {
            if (!window.Chart) return;
            Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
            Chart.defaults.font.size = 12;
            Chart.defaults.color = '#64748B';
        }

        function rsScales(max) {
            return {
                y: { beginAtZero: true, max: max ?? 100, border: { display: false }, grid: { color: RS_GRID, drawTicks: false }, ticks: { padding: 8, stepSize: 25 } },
                x: { border: { display: false }, grid: { display: false }, ticks: { padding: 6, maxRotation: 0, autoSkip: true } }
            };
        }

        const rsPointValuePlugin = {
            id: 'rsPointValuePlugin',
            afterDatasetsDraw(chart) {
                const { ctx } = chart;
                const ds = chart.data.datasets[0];
                if (!ds || ds._hideLabels) return;
                const meta = chart.getDatasetMeta(0);
                ctx.save();
                ctx.font = '600 11px Inter, system-ui, sans-serif';
                ctx.fillStyle = '#0F172A';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';
                meta.data.forEach((pt, idx) => {
                    const val = ds.data[idx];
                    if (val === null || val === undefined) return;
                    ctx.fillText(String(val), pt.x, pt.y - 7);
                });
                ctx.restore();
            }
        };

        function renderSmoothLineChart(canvasId, labels, values, options = {}) {
            rsChartDefaults();
            const ctx = document.getElementById(canvasId);
            if (!ctx || !window.Chart) return;
            const c2d = ctx.getContext('2d');
            const color = options.color || RS_COLORS.primary;
            const gradient = c2d.createLinearGradient(0, 0, 0, 220);
            gradient.addColorStop(0, options.fillTop || 'rgba(23, 105, 170, 0.14)');
            gradient.addColorStop(1, options.fillBottom || 'rgba(23, 105, 170, 0)');

            const safeLabels = labels.length ? labels : ['Belum ada data'];
            const safeValues = values.length ? values : [0];

            const datasets = [{
                label: options.label || 'Nilai',
                data: safeValues,
                borderColor: color,
                backgroundColor: gradient,
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#FFFFFF',
                pointBorderColor: color,
                pointBorderWidth: 2.25,
                pointRadius: 4,
                pointHoverRadius: 6,
                _hideLabels: !options.showPointLabels || !values.length
            }];

            if (options.kkm) {
                datasets.push({
                    label: 'KKM ' + options.kkm,
                    data: safeLabels.map(() => options.kkm),
                    borderColor: RS_COLORS.yellow,
                    borderDash: [6, 5],
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0,
                    fill: false
                });
            }

            new Chart(ctx, {
                type: 'line',
                data: { labels: safeLabels, datasets },
                plugins: options.showPointLabels ? [rsPointValuePlugin] : [],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: options.showPointLabels ? 18 : 6 } },
                    interaction: { mode: 'index', intersect: false },
                    scales: rsScales(options.max ?? 100),
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                        tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8 }
                    }
                }
            });
        }

        function renderSemesterChart(canvasId, labels, ganjil, genap, kkm) {
            rsChartDefaults();
            const ctx = document.getElementById(canvasId);
            if (!ctx || !window.Chart) return;
            const c2d = ctx.getContext('2d');
            const grad = c2d.createLinearGradient(0, 0, 0, 230);
            grad.addColorStop(0, 'rgba(23, 105, 170, 0.14)');
            grad.addColorStop(1, 'rgba(23, 105, 170, 0)');

            const safeLabels = labels.length ? labels : ['Belum ada data'];
            const datasets = [
                {
                    label: 'Semester 1 (Ganjil)',
                    data: ganjil.length ? ganjil : [0],
                    borderColor: RS_COLORS.primary,
                    backgroundColor: grad,
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                    spanGaps: true,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: RS_COLORS.primary,
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'Semester 2 (Genap)',
                    data: genap.length ? genap : [],
                    borderColor: RS_COLORS.sky,
                    backgroundColor: 'transparent',
                    borderWidth: 2.25,
                    tension: 0.35,
                    fill: false,
                    spanGaps: true,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: RS_COLORS.sky,
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'KKM ' + (kkm || 75),
                    data: safeLabels.map(() => kkm || 75),
                    borderColor: RS_COLORS.yellow,
                    borderDash: [6, 5],
                    borderWidth: 2,
                    pointRadius: 0,
                    fill: false
                }
            ];

            new Chart(ctx, {
                type: 'line',
                data: { labels: safeLabels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: rsScales(100),
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                        tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8 }
                    }
                }
            });
        }

        setTimeout(() => {
            ['flash-toast', 'flash-toast-err'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 300);
                }
            });
        }, 5500);
    </script>
    @stack('scripts')
</body>
</html>
