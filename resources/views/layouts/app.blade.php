<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MERQADO') — Business Intelligence Dashboard</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <style type="text/tailwindcss">
            @theme {
                --font-sans: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, sans-serif;
                --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
            }
            [x-cloak] { display: none !important; }
            .font-tabular { font-variant-numeric: tabular-nums; }
        </style>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-[#F8FAFC] bg-[radial-gradient(ellipse_at_top,_rgba(79,70,229,0.05),_transparent_55%)] text-slate-900 font-sans antialiased selection:bg-indigo-100 selection:text-indigo-900" x-data="{ mobileNavOpen: false }" @keydown.escape.window="mobileNavOpen = false">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile top bar --}}
        <header class="lg:hidden sticky top-0 z-30 bg-white/95 backdrop-blur-xs border-b border-[#E2E8F0] px-4 py-3 flex items-center justify-between">
            <a href="{{ route('dashboard.overview') }}" class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 shadow-xs">
                    <svg class="w-5 h-5" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M5 20V10.5L10.5 16L14 11.5L17.5 16L23 10.5V20" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M4 9.5L8 6.5H20L24 9.5" stroke="#818CF8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="23" cy="10.5" r="2" fill="#10B981"/>
                    </svg>
                </span>
                <div>
                    <span class="block text-sm font-extrabold tracking-tight text-slate-900 leading-none">MERQADO</span>
                    <span class="block text-[10px] font-medium text-slate-500 mt-0.5">Market BI</span>
                </div>
            </a>
            <button type="button" @click="mobileNavOpen = !mobileNavOpen" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                <span>Menu</span>
            </button>
        </header>

        {{-- Mobile backdrop --}}
        <div x-cloak x-show="mobileNavOpen" @click="mobileNavOpen = false" class="fixed inset-0 z-30 bg-slate-900/30 backdrop-blur-xs lg:hidden"></div>

        {{-- Fixed Left Sidebar --}}
        <aside :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 shrink-0 bg-white border-r border-[#E2E8F0] flex flex-col justify-between transition-transform duration-200 ease-out overflow-y-auto">
            <div class="p-5">
                {{-- Brand Logo --}}
                <a href="{{ route('dashboard.overview') }}" class="flex items-center gap-3 pb-4 border-b border-slate-100 group">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 shadow-sm ring-1 ring-slate-900/10 group-hover:scale-[1.03] transition-transform">
                        <svg class="w-5 h-5" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M5 20V10.5L10.5 16L14 11.5L17.5 16L23 10.5V20" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M4 9.5L8 6.5H20L24 9.5" stroke="#818CF8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="23" cy="10.5" r="2" fill="#10B981"/>
                        </svg>
                    </span>
                    <div>
                        <span class="block text-base font-extrabold tracking-tight text-slate-900 leading-none">MERQADO</span>
                        <span class="block text-[11px] font-medium text-slate-400 mt-1">Market BI</span>
                    </div>
                </a>

                {{-- Clean Icon Navigation --}}
                @php
                    $navItems = [
                        [
                            'route' => 'dashboard.overview',
                            'label' => 'Overview',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/>',
                        ],
                        [
                            'route' => 'dashboard.segmentation',
                            'label' => 'Segmentation',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/>',
                        ],
                        [
                            'route' => 'dashboard.market-basket',
                            'label' => 'Market Basket',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>',
                        ],
                        [
                            'route' => 'dashboard.evaluation',
                            'label' => 'Evaluation',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
                        ],
                        [
                            'route' => 'predictor.index',
                            'label' => 'Recommendations',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z"/>',
                        ],
                    ];
                @endphp

                <nav class="mt-5 space-y-1" aria-label="Primary Navigation">
                    @foreach ($navItems as $item)
                        @php $isActive = request()->routeIs($item['route']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="group flex items-center gap-3 rounded-xl px-3 py-2.5 transition-all {{ $isActive ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-indigo-300' : 'text-slate-400 group-hover:text-slate-700' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                {!! $item['icon'] !!}
                            </svg>
                            <span class="text-xs font-semibold leading-tight truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Persistent Side Model Evaluation Metrics Widget --}}
            @if (isset($sidebarMetrics))
                <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Model Reliability</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Validated
                            </span>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="text-slate-600 font-medium">Cluster Coverage</span>
                                <span class="font-mono font-semibold text-slate-900 font-tabular">{{ number_format($sidebarMetrics['coverage_pct'], 1) }}%</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-indigo-600 to-emerald-500" style="width: {{ min(100, max(0, $sidebarMetrics['coverage_pct'])) }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                            <div class="rounded-lg bg-slate-50 p-2">
                                <span class="block text-[10px] text-slate-400">Oct Sil.</span>
                                <span class="block mt-0.5 font-mono text-sm font-semibold text-slate-900 font-tabular">{{ number_format($sidebarMetrics['oct_silhouette'], 3) }}</span>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-2">
                                <span class="block text-[10px] text-slate-400">Nov Val.</span>
                                <span class="block mt-0.5 font-mono text-sm font-semibold text-slate-900 font-tabular">{{ number_format($sidebarMetrics['nov_silhouette'], 3) }}</span>
                            </div>
                        </div>

                        <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                            <span class="font-mono text-slate-500">Oct / Nov 2019</span>
                            @if ($sidebarMetrics['use_python'] && $sidebarMetrics['python_ready'])
                                <span class="font-mono font-semibold text-indigo-700">Python</span>
                            @else
                                <span class="font-mono text-slate-500">PHP Fallback</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </aside>

        {{-- Main Content Area --}}
        <main class="flex-1 min-w-0">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
