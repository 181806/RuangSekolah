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
    <script src="https://cdn.tailwindcss.com?plugins=line-clamp"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                        display: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: { DEFAULT: '#004A99', 50: '#EEF5FF', 100: '#D9E8FB', 600: '#0A5CB8', 700: '#004A99', 800: '#003D7F', 900: '#002E61' },
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-slate-50/80 text-slate-700 antialiased selection:bg-sky-100 selection:text-brand">
    @if (session('success'))
        <div id="flash-toast" class="fixed top-4 right-4 z-50 max-w-md bg-white text-slate-800 border-l-4 border-emerald-500 px-4 py-3 rounded-xl shadow-lg flex items-start gap-3 transition-all">
            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">&#10003;</span>
            <div class="text-sm leading-relaxed">{{ session('success') }}</div>
            <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-700 ml-2">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div id="flash-toast-err" class="fixed top-4 right-4 z-50 max-w-md bg-white text-slate-800 border-l-4 border-rose-500 px-4 py-3 rounded-xl shadow-lg flex items-start gap-3 transition-all">
            <span class="w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">!</span>
            <div class="text-sm leading-relaxed">{{ session('error') }}</div>
            <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-700 ml-2">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="fixed top-4 right-4 z-50 max-w-md bg-white text-slate-800 border-l-4 border-rose-500 px-4 py-3 rounded-xl shadow-lg text-sm">
            <div class="font-bold text-rose-700 mb-1">Periksa kembali input Anda:</div>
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
                btn.classList.add('bg-emerald-500', 'text-white', 'border-emerald-500');
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.classList.remove('bg-emerald-500', 'text-white', 'border-emerald-500');
                }, 1500);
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

        const RS_COLORS = { primary: '#004A99', sky: '#0EA5E9', amber: '#F59E0B' };
        const RS_GRID = 'rgba(148,163,184,0.18)';

        function rsChartDefaults() {
            if (!window.Chart) return;
            Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
            Chart.defaults.font.size = 12;
            Chart.defaults.color = '#64748b';
        }

        function rsScales(max) {
            return {
                y: { beginAtZero: true, max: max, border: { display: false }, grid: { color: RS_GRID, drawTicks: false }, ticks: { padding: 8 } },
                x: { border: { display: false }, grid: { display: false }, ticks: { padding: 6, maxRotation: 0, autoSkip: true } }
            };
        }

        function renderSmoothLineChart(canvasId, labels, values, options = {}) {
            rsChartDefaults();
            const ctx = document.getElementById(canvasId);
            if (!ctx || !window.Chart) return;
            const c2d = ctx.getContext('2d');
            const color = options.color || RS_COLORS.primary;
            const gradient = c2d.createLinearGradient(0, 0, 0, 240);
            gradient.addColorStop(0, options.fillTop || 'rgba(0, 74, 153, 0.16)');
            gradient.addColorStop(1, options.fillBottom || 'rgba(0, 74, 153, 0)');

            const datasets = [{
                label: options.label || 'Statistik',
                data: values.length ? values : [0],
                borderColor: color,
                backgroundColor: gradient,
                borderWidth: 2.25,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: color,
                pointBorderWidth: 2,
                pointRadius: 3.5,
                pointHoverRadius: 5.5
            }];

            if (options.kkm) {
                datasets.push({
                    label: 'KKM ' + options.kkm,
                    data: (labels.length ? labels : ['']).map(() => options.kkm),
                    borderColor: RS_COLORS.amber,
                    borderDash: [6, 5],
                    borderWidth: 1.75,
                    pointRadius: 0,
                    tension: 0,
                    fill: false
                });
            }

            new Chart(ctx, {
                type: options.type || 'line',
                data: { labels: labels.length ? labels : ['Belum ada data'], datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: rsScales(options.max ?? 100),
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } },
                        tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 8, titleFont: { weight: '600' } }
                    }
                }
            });
        }

        function renderBarChart(canvasId, labels, values, options = {}) {
            rsChartDefaults();
            const ctx = document.getElementById(canvasId);
            if (!ctx || !window.Chart) return;
            const datasets = [{
                label: options.label || 'Rata-rata',
                data: values.length ? values : [0],
                backgroundColor: values.map(v => options.kkm && v < options.kkm ? 'rgba(244,63,94,0.75)' : RS_COLORS.primary),
                borderRadius: 8,
                maxBarThickness: 44
            }];
            if (options.kkm) {
                datasets.push({ type: 'line', label: 'KKM ' + options.kkm, data: labels.map(() => options.kkm), borderColor: RS_COLORS.amber, borderDash: [6, 5], borderWidth: 1.75, pointRadius: 0, tension: 0.35 });
            }
            new Chart(ctx, {
                type: 'bar',
                data: { labels: labels.length ? labels : ['Belum ada data'], datasets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: rsScales(100),
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } } }
                }
            });
        }

        // Client-side tab switching (no reload) while keeping ?tab= deep links working
        function rsSwitchTab(group, tab) {
            document.querySelectorAll('[data-tab-panel="' + group + '"]').forEach(p => p.classList.toggle('hidden', p.dataset.tab !== tab));
            document.querySelectorAll('[data-tab-btn="' + group + '"]').forEach(b => b.setAttribute('aria-selected', b.dataset.tab === tab ? 'true' : 'false'));
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            history.replaceState(null, '', url);
            window.dispatchEvent(new Event('resize'));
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
