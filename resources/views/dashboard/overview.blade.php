@extends('layouts.app')

@section('title', 'Overview & Insights')

@section('content')
    <div class="space-y-6" x-data="{ showFlow: false, showAllProducts: false }">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">MERQADO Business Intelligence</h1>
                <p class="mt-1 text-xs font-medium text-slate-500">DBSCAN Segmentation &middot; ECLAT Market Basket</p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="showFlow = !showFlow"
                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors"
                >
                    <span x-text="showFlow ? 'Hide Pipeline ▴' : 'DBSCAN → ECLAT ▾'"></span>
                </button>
                <a href="{{ route('predictor.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 transition-colors">
                    <span>Predict Customer</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        </div>

        {{-- Optional 3-Step Pipeline Strip --}}
        <section x-cloak x-show="showFlow" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="rounded-xl bg-white border border-[#E2E8F0] border-l-4 border-l-indigo-600 px-4 py-3">
                <span class="text-xs font-bold text-slate-900">1. Group Buyers (DBSCAN)</span>
                <p class="mt-0.5 text-[11px] text-slate-500">Clusters 5 behavioral metrics and isolates outliers.</p>
            </div>
            <div class="rounded-xl bg-white border border-[#E2E8F0] border-l-4 border-l-emerald-500 px-4 py-3">
                <span class="text-xs font-bold text-slate-900">2. Mine Pairings (ECLAT)</span>
                <p class="mt-0.5 text-[11px] text-slate-500">Finds top co-purchased categories per segment.</p>
            </div>
            <div class="rounded-xl bg-white border border-[#E2E8F0] border-l-4 border-l-slate-900 px-4 py-3">
                <span class="text-xs font-bold text-slate-900">3. Personalize (Predict)</span>
                <p class="mt-0.5 text-[11px] text-slate-500">Matches unseen buyers to tailored bundles.</p>
            </div>
        </section>

        {{-- Top 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 border-t-slate-900 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Analyzed Buyers</span>
                    <span class="font-mono text-[11px] text-slate-400">{{ \Illuminate\Support\Str::before((string) ($metadata['training_dataset'] ?? '2019-Oct.csv'), ' ') }}</span>
                </div>
                <p class="mt-2.5 font-mono text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format($kpis['total_buyers_oct']) }}</p>
                <p class="mt-1 text-xs text-slate-400 font-tabular">+{{ number_format($kpis['total_buyers_nov']) }} Nov</p>
            </div>

            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 border-t-indigo-600 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Customer Segments</span>
                    <span class="font-mono text-[11px] text-indigo-600 font-semibold">DBSCAN</span>
                </div>
                <p class="mt-2.5 font-mono text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ $kpis['active_segments'] }}</p>
                <p class="mt-1 text-xs text-slate-400">Core + Noise (-1)</p>
            </div>

            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 border-t-emerald-500 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Non-Noise Coverage</span>
                    <span class="font-mono text-[11px] text-emerald-600 font-semibold">Core</span>
                </div>
                <p class="mt-2.5 font-mono text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format($kpis['non_noise_coverage_pct'], 1) }}%</p>
                <p class="mt-1 text-xs text-slate-400 font-tabular">{{ number_format($kpis['noise_ratio_pct'], 1) }}% noise</p>
            </div>

            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 border-t-amber-500 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Strongest Lift</span>
                    <span class="font-mono text-[11px] text-amber-600 font-semibold">ECLAT</span>
                </div>
                <p class="mt-2.5 font-mono text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format($kpis['strongest_lift'], 2) }}&times;</p>
                <p class="mt-1 text-xs text-slate-400 truncate" title="{{ $kpis['strongest_rule_label'] }}">{{ $kpis['strongest_rule_label'] }}</p>
            </div>
        </section>

        {{-- Customer Segment Share Doughnut + Segment Summary --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6 flex flex-col">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Segment Share</h2>
                    <a href="{{ route('dashboard.segmentation') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Inspect &rarr;</a>
                </div>
                <div class="mt-4 relative h-60 flex items-center justify-center">
                    <canvas id="overviewSegmentShareChart"></canvas>
                </div>
            </div>

            <div class="lg:col-span-7 rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">Behavioral Segment Summary</h2>
                    <a href="{{ route('dashboard.segmentation') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Full DNA &rarr;</a>
                </div>
                <div class="mt-2 divide-y divide-slate-100">
                    @foreach ($summaries as $summary)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $summary['style']['dot_class'] }}"></span>
                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                    <span class="text-xs font-bold text-slate-900">{{ $summary['business_name'] }}</span>
                                    <span class="inline-flex items-center rounded-md border px-1.5 py-0.5 font-mono text-[10px] font-semibold {{ $summary['style']['badge_class'] }}">
                                        {{ $summary['label'] }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-5 shrink-0 pl-5 sm:pl-0 font-mono text-xs font-tabular">
                                <div class="text-right">
                                    <span class="block text-[10px] text-slate-400 font-sans">Buyers</span>
                                    <span class="font-semibold text-slate-900">{{ number_format($summary['customer_count']) }} ({{ $summary['percentage'] }}%)</span>
                                </div>
                                <div class="text-right">
                                    <span class="block text-[10px] text-slate-400 font-sans">Avg Spend</span>
                                    <span class="font-semibold text-slate-900">${{ number_format($summary['avg_total_spend'], 0) }}</span>
                                </div>
                                <div class="text-right hidden sm:block">
                                    <span class="block text-[10px] text-slate-400 font-sans">Orders</span>
                                    <span class="font-semibold text-slate-700">{{ number_format($summary['avg_purchase_freq'], 1) }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Data-Driven Insights: Top Categories & Top Products --}}
        <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Data-Driven Insights: Top Categories &amp; Top Products</h2>
                <a href="{{ route('dashboard.market-basket') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Explore pairings &rarr;</a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-slate-900">Top Categories</h3>
                    <div class="mt-4 h-76">
                        <canvas id="overviewTopCategoriesChart"></canvas>
                    </div>
                </div>

                <div class="lg:col-span-7 rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                    <div class="p-5 sm:p-6 pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                        <h3 class="text-sm font-bold text-slate-900">Top Products</h3>
                        <button
                            type="button"
                            @click="showAllProducts = !showAllProducts"
                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50"
                        >
                            <span x-text="showAllProducts ? 'Show Top 5 ▴' : 'Show All {{ count($topProducts) }} ▾'"></span>
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                            <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">#</th>
                                    <th class="px-4 py-3">Product</th>
                                    <th class="px-4 py-3">Category</th>
                                    <th class="px-4 py-3 text-right">Purchases</th>
                                    <th class="px-5 py-3 text-right">Price</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($topProducts as $idx => $product)
                                    <tr x-show="showAllProducts || {{ $idx }} < 5" class="hover:bg-slate-50/70 transition-colors">
                                        <td class="px-5 py-3 font-mono text-slate-400 font-tabular">{{ $idx + 1 }}</td>
                                        <td class="px-4 py-3">
                                            <span class="font-semibold text-slate-900">{{ $product['display_name'] ?? $product['product_name'] }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ $product['brand_label'] ?? $product['brand'] }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $product['category_label'] }}</td>
                                        <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900 font-tabular">{{ number_format($product['purchases']) }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-slate-700 font-tabular">${{ number_format($product['avg_price'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const summaries = {{ Js::from($summaries) }};
            const topCategories = {{ Js::from($topCategories) }};

            const shareCtx = document.getElementById('overviewSegmentShareChart');
            if (shareCtx) {
                new Chart(shareCtx, {
                    type: 'doughnut',
                    data: {
                        labels: summaries.map(s => `${s.label}: ${s.business_name}`),
                        datasets: [{
                            data: summaries.map(s => s.customer_count),
                            backgroundColor: summaries.map(s => s.style.hex),
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 10,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    font: { family: 'Inter, sans-serif', size: 11 },
                                },
                            },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => {
                                        const item = summaries[ctx.dataIndex];
                                        return ` ${item.customer_count.toLocaleString()} buyers (${item.percentage}%)`;
                                    },
                                },
                            },
                        },
                    },
                });
            }

            const catCtx = document.getElementById('overviewTopCategoriesChart');
            if (catCtx) {
                new Chart(catCtx, {
                    type: 'bar',
                    data: {
                        labels: topCategories.map(c => c.label),
                        datasets: [{
                            label: 'Purchases',
                            data: topCategories.map(c => c.purchases),
                            backgroundColor: '#4F46E5',
                            borderRadius: 6,
                            barThickness: 18,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => {
                                        const c = topCategories[ctx.dataIndex];
                                        return ` ${c.purchases.toLocaleString()} purchases (${c.share_pct}% share)`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { color: '#F1F5F9' },
                                ticks: { font: { family: 'JetBrains Mono, monospace', size: 10 } },
                            },
                            y: {
                                grid: { display: false },
                                ticks: { font: { family: 'Inter, sans-serif', size: 11 } },
                            },
                        },
                    },
                });
            }
        });
    </script>
@endpush
