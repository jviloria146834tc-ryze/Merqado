@extends('layouts.app')

@section('title', 'DBSCAN Customer Segmentation')

@section('content')
    <div class="space-y-6" x-data="segmentationExplorer()">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">DBSCAN Customer Segmentation</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-lg bg-white border border-slate-200 px-2.5 py-1 font-mono text-[11px] font-semibold text-slate-700">eps {{ $metadata['eps'] }}</span>
                    <span class="inline-flex items-center rounded-lg bg-white border border-slate-200 px-2.5 py-1 font-mono text-[11px] font-semibold text-slate-700">min_samples {{ $metadata['min_samples'] }}</span>
                    <span class="inline-flex items-center rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 font-mono text-[11px] font-semibold text-emerald-700">{{ $metadata['num_clusters'] }} segments &middot; {{ number_format($coveragePct, 1) }}% coverage</span>
                </div>
            </div>
            <a href="{{ route('predictor.index') }}" class="shrink-0 inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 transition-colors">
                <span>Predict Customer</span>
                <span>&rarr;</span>
            </a>
        </div>

        {{-- Interactive 2D PCA Cluster Scatter + k-Distance Elbow Graph --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            {{-- PCA Scatter Plot --}}
            <div class="xl:col-span-7 rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">2D PCA Cluster Projection</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">5D behavioral clusters in 2D space</p>
                    </div>
                    <span class="font-mono text-xs text-slate-500 font-tabular shrink-0" x-text="`${visiblePointCount} pts`"></span>
                </div>

                {{-- Filter Pills --}}
                <div class="mt-3.5 flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="setFilter('all')"
                        :class="selectedCluster === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                        class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors"
                    >
                        All
                    </button>
                    @foreach ($clusterDetails as $cluster)
                        <button
                            type="button"
                            @click="setFilter({{ (int) $cluster['cluster_id'] }})"
                            :class="selectedCluster === {{ (int) $cluster['cluster_id'] }} ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition-colors"
                        >
                            <span class="h-2 w-2 rounded-full {{ $cluster['style']['dot_class'] }}"></span>
                            <span>{{ $cluster['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-4 h-76">
                    <canvas id="pcaScatterChart"></canvas>
                </div>
            </div>

            {{-- k-Distance Elbow Graph --}}
            <div class="xl:col-span-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">k-Distance Elbow Graph</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">15-NN distance elbow</p>
                        </div>
                        <span class="inline-flex items-center rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 font-mono text-xs font-semibold text-rose-700 shrink-0">
                            eps = {{ $metadata['eps'] }}
                        </span>
                    </div>
                    <div class="mt-4 h-72">
                        <canvas id="kDistanceChart"></canvas>
                    </div>
                </div>
                @if ($hasParameterSensitivity)
                    <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-end">
                        <a href="{{ route('dashboard.evaluation') }}#eps-sensitivity" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            Compare eps runs (0.50 / 0.65 / 0.80) &rarr;
                        </a>
                    </div>
                @endif
            </div>
        </section>

        {{-- Segment Profile Explorer (Focus View default vs Compare All) --}}
        <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Segment Profiles</h2>

                <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 self-start sm:self-auto">
                    <button
                        type="button"
                        @click="profileMode = 'focus'"
                        :class="profileMode === 'focus' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                    >
                        Focus View
                    </button>
                    <button
                        type="button"
                        @click="profileMode = 'all'"
                        :class="profileMode === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                    >
                        Compare All ({{ count($clusterDetails) }})
                    </button>
                </div>
            </div>

            {{-- Focus View Selector Strip --}}
            <div x-show="profileMode === 'focus'" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach ($clusterDetails as $cluster)
                    <button
                        type="button"
                        @click="focusedCluster = {{ (int) $cluster['cluster_id'] }}"
                        :class="focusedCluster === {{ (int) $cluster['cluster_id'] }} ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-[#E2E8F0] hover:bg-slate-50'"
                        class="rounded-xl border p-3 text-left transition-colors"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 font-mono text-[11px] font-semibold">
                                <span class="h-2 w-2 rounded-full {{ $cluster['style']['dot_class'] }}"></span>
                                {{ $cluster['label'] }}
                            </span>
                            <span class="font-mono text-[11px] opacity-75 font-tabular">{{ $cluster['percentage'] }}%</span>
                        </div>
                        <span class="mt-1 block text-xs font-bold truncate">{{ $cluster['business_name'] }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Cards Container --}}
            <div :class="profileMode === 'all' ? 'grid grid-cols-1 lg:grid-cols-2 gap-6' : 'block'">
                @foreach ($clusterDetails as $cluster)
                    <article
                        x-show="profileMode === 'all' || focusedCluster === {{ (int) $cluster['cluster_id'] }}"
                        class="rounded-2xl bg-white border border-[#E2E8F0] border-t-4 {{ $cluster['style']['border_class'] }} shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6 flex flex-col justify-between gap-5"
                    >
                        <div>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-[11px] font-semibold {{ $cluster['style']['badge_class'] }}">
                                            {{ $cluster['label'] }}
                                        </span>
                                        <span class="font-mono text-xs text-slate-500 font-tabular">{{ number_format($cluster['customer_count']) }} buyers ({{ $cluster['percentage'] }}%)</span>
                                    </div>
                                    <h3 class="mt-2 text-lg font-bold text-slate-900">{{ $cluster['business_name'] }}</h3>
                                </div>
                                @if ((int) $cluster['cluster_id'] >= 0)
                                    <a href="{{ route('dashboard.market-basket', ['segment' => $cluster['cluster_id']]) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        <span>ECLAT Rules</span>
                                        <span>&rarr;</span>
                                    </a>
                                @endif
                            </div>

                            <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">{{ $cluster['description'] }}</p>

                            {{-- 5 Behavioral Averages --}}
                            <div class="mt-4 grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <span class="block text-[10px] text-slate-400">Avg Views</span>
                                    <span class="mt-0.5 block font-mono text-sm font-bold text-slate-900 font-tabular">{{ number_format($cluster['avg_views'], 1) }}</span>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <span class="block text-[10px] text-slate-400">Avg Orders</span>
                                    <span class="mt-0.5 block font-mono text-sm font-bold text-slate-900 font-tabular">{{ number_format($cluster['avg_purchase_freq'], 1) }}</span>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <span class="block text-[10px] text-slate-400">Avg Spend</span>
                                    <span class="mt-0.5 block font-mono text-sm font-bold text-slate-900 font-tabular">${{ number_format($cluster['avg_total_spend'], 0) }}</span>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <span class="block text-[10px] text-slate-400">Item Price</span>
                                    <span class="mt-0.5 block font-mono text-sm font-bold text-slate-900 font-tabular">${{ number_format($cluster['avg_item_price'], 0) }}</span>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3 col-span-2 sm:col-span-1">
                                    <span class="block text-[10px] text-slate-400">Diversity</span>
                                    <span class="mt-0.5 block font-mono text-sm font-bold text-slate-900 font-tabular">{{ number_format($cluster['avg_category_diversity'], 1) }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Top Categories & Top Products --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                            <div>
                                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Top Categories</h4>
                                <ul class="space-y-1.5">
                                    @foreach ($cluster['top_categories'] as $cat)
                                        <li class="flex items-center justify-between text-xs gap-2">
                                            <span class="text-slate-700 truncate">{{ $cat['label'] }}</span>
                                            <span class="font-mono text-[11px] font-semibold text-slate-900 font-tabular shrink-0">{{ $cat['share_pct'] }}%</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div>
                                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Top Products</h4>
                                <ul class="space-y-1.5">
                                    @foreach ($cluster['top_products'] as $prod)
                                        <li class="flex items-center justify-between text-xs gap-2">
                                            <span class="text-slate-700 truncate">{{ $prod['display_name'] ?? ($prod['brand'].' '.$prod['product_name']) }}</span>
                                            <span class="font-mono text-[11px] text-slate-500 font-tabular shrink-0">${{ number_format($prod['avg_price'], 0) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        window._merqadoSegCharts = window._merqadoSegCharts || {};

        function segmentationExplorer() {
            const rawPoints = {{ Js::from($pcaScatter) }};
            const clusterMeta = {{ Js::from($clusterDetails) }};
            const kDistance = {{ Js::from($kDistanceCurve) }};
            const epsValue = {{ Js::from((float) $metadata['eps']) }};

            const buildDatasets = (filter) => {
                const groups = clusterMeta.filter(c => filter === 'all' || c.cluster_id === filter);
                return groups.map(group => {
                    const pts = rawPoints
                        .filter(p => p.cluster === group.cluster_id)
                        .map(p => ({ x: p.x, y: p.y, spend: p.spend, freq: p.freq, label: group.business_name }));

                    return {
                        label: `${group.label} (${group.business_name})`,
                        data: pts,
                        backgroundColor: group.style.hex,
                        borderColor: '#FFFFFF',
                        borderWidth: 1,
                        pointRadius: group.cluster_id === -1 ? 3 : 2.2,
                        pointHoverRadius: 5,
                    };
                });
            };

            return {
                selectedCluster: 'all',
                profileMode: 'focus',
                focusedCluster: 0,
                visiblePointCount: rawPoints.length,

                init() {
                    this.$nextTick(() => {
                        this.renderScatter();
                        this.renderKDistance();
                    });
                },

                setFilter(clusterId) {
                    this.selectedCluster = clusterId;
                    this.visiblePointCount = clusterId === 'all'
                        ? rawPoints.length
                        : rawPoints.filter(p => p.cluster === clusterId).length;

                    if (clusterId !== 'all') {
                        this.focusedCluster = clusterId;
                    }

                    const chart = window._merqadoSegCharts.scatter;
                    if (chart) {
                        chart.data.datasets = buildDatasets(clusterId);
                        chart.update();
                    }
                },

                renderScatter() {
                    const canvas = document.getElementById('pcaScatterChart');
                    if (!canvas) {
                        return;
                    }
                    if (window._merqadoSegCharts.scatter) {
                        window._merqadoSegCharts.scatter.destroy();
                    }

                    window._merqadoSegCharts.scatter = new Chart(canvas, {
                        type: 'scatter',
                        data: { datasets: buildDatasets('all') },
                        options: {
                            animation: false,
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        boxWidth: 9,
                                        usePointStyle: true,
                                        pointStyle: 'circle',
                                        font: { family: 'Inter, sans-serif', size: 11 },
                                    },
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => {
                                            const pt = ctx.raw;
                                            return [
                                                ` ${pt.label}`,
                                                ` PCA: (${pt.x}, ${pt.y})`,
                                                ` Spend: $${Number(pt.spend).toLocaleString()} · Freq: ${pt.freq} orders`,
                                            ];
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    title: { display: true, text: 'PCA Component 1', font: { size: 11, weight: '600' } },
                                    grid: { color: '#F1F5F9' },
                                },
                                y: {
                                    title: { display: true, text: 'PCA Component 2', font: { size: 11, weight: '600' } },
                                    grid: { color: '#F1F5F9' },
                                },
                            },
                        },
                    });
                },

                renderKDistance() {
                    const canvas = document.getElementById('kDistanceChart');
                    if (!canvas) {
                        return;
                    }
                    if (window._merqadoSegCharts.kdist) {
                        window._merqadoSegCharts.kdist.destroy();
                    }

                    const epsThresholdPlugin = {
                        id: 'epsThresholdLine',
                        afterDatasetsDraw(chart) {
                            const { ctx, chartArea, scales } = chart;
                            if (!scales.y) {
                                return;
                            }
                            const yPos = scales.y.getPixelForValue(epsValue);
                            ctx.save();
                            ctx.beginPath();
                            ctx.setLineDash([6, 4]);
                            ctx.lineWidth = 1.5;
                            ctx.strokeStyle = '#E11D48';
                            ctx.moveTo(chartArea.left, yPos);
                            ctx.lineTo(chartArea.right, yPos);
                            ctx.stroke();

                            ctx.fillStyle = '#E11D48';
                            ctx.font = '600 11px JetBrains Mono, monospace';
                            ctx.fillText(`eps = ${epsValue}`, chartArea.left + 8, yPos - 6);
                            ctx.restore();
                        },
                    };

                    window._merqadoSegCharts.kdist = new Chart(canvas, {
                        type: 'line',
                        data: {
                            labels: kDistance.x,
                            datasets: [{
                                label: 'k-NN Distance',
                                data: kDistance.y,
                                borderColor: '#4F46E5',
                                backgroundColor: 'rgba(79, 70, 229, 0.08)',
                                fill: true,
                                tension: 0.3,
                                pointRadius: 0,
                                borderWidth: 2.2,
                            }],
                        },
                        plugins: [epsThresholdPlugin],
                        options: {
                            animation: false,
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        title: (items) => `Sorted Sample Bin #${items[0].label}`,
                                        label: (ctx) => ` Distance: ${Number(ctx.parsed.y).toFixed(3)}`,
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    title: { display: true, text: 'Sorted Customer Points (Percentile Bins)', font: { size: 11, weight: '600' } },
                                    grid: { display: false },
                                    ticks: { maxTicksLimit: 8 },
                                },
                                y: {
                                    title: { display: true, text: '15-NN Euclidean Distance', font: { size: 11, weight: '600' } },
                                    grid: { color: '#F1F5F9' },
                                },
                            },
                        },
                    });
                },
            };
        }
    </script>
@endpush
