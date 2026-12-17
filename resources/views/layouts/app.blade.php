<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RuangSekolah — SMK 1')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif !important;
            font-size: 15px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .font-mono-code { font-family: 'JetBrains Mono', ui-monospace, monospace !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-blue-100 selection:text-blue-900">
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

        function renderSmoothLineChart(canvasId, labels, values, options = {}) {
            const ctx = document.getElementById(canvasId);
            if (!ctx) return;
            const c2d = ctx.getContext('2d');
            const color = options.color || '#2563eb';
            const fillTop = options.fillTop || 'rgba(37, 99, 235, 0.22)';
            const fillBottom = options.fillBottom || 'rgba(37, 99, 235, 0.01)';
            const gradient = c2d.createLinearGradient(0, 0, 0, 240);
            gradient.addColorStop(0, fillTop);
            gradient.addColorStop(1, fillBottom);

            const datasets = [
                {
                    label: options.label || 'Statistik',
                    data: values.length ? values : [0],
                    borderColor: color,
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    tension: 0.38,
                    fill: true,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: color,
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ];

            if (options.kkm) {
                datasets.push({
                    label: 'Batas KKM (' + options.kkm + ')',
                    data: (labels.length ? labels : ['']).map(() => options.kkm),
                    borderColor: '#f59e0b',
                    borderDash: [6, 5],
                    borderWidth: 2,
                    pointRadius: 0,
                    fill: false
                });
            }

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels.length ? labels : ['Belum ada data'],
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }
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
