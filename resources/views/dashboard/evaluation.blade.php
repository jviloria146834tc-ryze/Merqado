@extends('layouts.app')

@section('title', 'Model Evaluation & Validation')

@section('content')
    @php
        $octSil = (float) ($octMetrics['silhouette_score'] ?? 0);
        $novSil = (float) ($novMetrics['silhouette_score'] ?? 0);
        $silDelta = round($novSil - $octSil, 3);
    @endphp

    <div class="space-y-6" x-data="{ evalTab: window.location.hash === '#eps-sensitivity' ? 'calibration' : 'validation', showStabilityTable: false }">
        {{-- Page Header --}}
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Model Evaluation &amp; Cross-Month Validation</h1>
            <p class="mt-1 text-xs font-medium text-slate-500">Oct 2019 Training &middot; Nov 2019 Validation</p>
        </div>

        {{-- 4 Evaluation Metric Cards --}}
        @php
            $dbi = (float) ($octMetrics['davies_bouldin_index'] ?? 0);
            $silStatus = $octSil >= 0.50 ? ['Strong', 'bg-emerald-50 text-emerald-700', 'border-t-emerald-500'] : ($octSil >= 0.25 ? ['Valid', 'bg-indigo-50 text-indigo-700', 'border-t-indigo-500'] : ['Weak', 'bg-amber-50 text-amber-700', 'border-t-amber-500']);
            $dbiStatus = $dbi < 1.0 ? ['Compact', 'bg-emerald-50 text-emerald-700', 'border-t-emerald-500'] : ($dbi <= 1.5 ? ['Moderate', 'bg-indigo-50 text-indigo-700', 'border-t-indigo-500'] : ['Dispersed', 'bg-amber-50 text-amber-700', 'border-t-amber-500']);
            $noiseStatus = $noisePct <= 5.0 ? ['Low Noise', 'bg-emerald-50 text-emerald-700', 'border-t-emerald-500'] : ['Controlled', 'bg-slate-100 text-slate-700', 'border-t-slate-400'];
        @endphp
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 {{ $silStatus[2] }} shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Silhouette Score</span>
                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $silStatus[1] }}">{{ $silStatus[0] }}</span>
                </div>
                <p class="mt-2.5 font-mono text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format($octSil, 3) }}</p>
                <p class="mt-1 text-xs text-slate-400">Nov: {{ number_format($novSil, 3) }} ({{ $silDelta >= 0 ? '+' : '' }}{{ number_format($silDelta, 3) }})</p>
            </div>

            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 {{ $dbiStatus[2] }} shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Davies-Bouldin Index</span>
                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $dbiStatus[1] }}">{{ $dbiStatus[0] }}</span>
                </div>
                <p class="mt-2.5 font-mono text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format($dbi, 3) }}</p>
                <p class="mt-1 text-xs text-slate-400">Lower = tighter clusters</p>
            </div>

            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 border-t-amber-500 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Calinski-Harabasz Index</span>
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">Separated</span>
                </div>
                <p class="mt-2.5 font-mono text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format((float) ($octMetrics['calinski_harabasz_index'] ?? 0), 1) }}</p>
                <p class="mt-1 text-xs text-slate-400">Higher = clearer separation</p>
            </div>

            <div class="rounded-2xl bg-white border border-[#E2E8F0] border-t-2 {{ $noiseStatus[2] }} shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Noise Ratio</span>
                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $noiseStatus[1] }}">{{ $noiseStatus[0] }}</span>
                </div>
                <p class="mt-2.5 font-mono text-3xl font-bold tracking-tight text-slate-900 font-tabular">{{ number_format($noisePct, 2) }}%</p>
                <p class="mt-1 text-xs text-slate-400">{{ number_format($coveragePct, 1) }}% non-noise coverage</p>
            </div>
        </section>

        {{-- Section Tabs --}}
        <div class="rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="border-b border-slate-200 px-5 sm:px-6 pt-3.5 flex flex-wrap items-center gap-6">
                <button
                    type="button"
                    @click="evalTab = 'validation'"
                    :class="evalTab === 'validation' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="pb-3 border-b-2 text-xs sm:text-sm font-bold transition-colors"
                >
                    Cross-Month Validation
                </button>
                @if (!empty($parameterSensitivity))
                    <button
                        type="button"
                        @click="evalTab = 'calibration'"
                        :class="evalTab === 'calibration' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800'"
                        class="pb-3 border-b-2 text-xs sm:text-sm font-bold transition-colors"
                    >
                        Parameter Calibration (eps)
                    </button>
                @endif
            </div>

            {{-- TAB 1: CROSS-MONTH VALIDATION --}}
            <div x-show="evalTab === 'validation'" class="p-5 sm:p-6 space-y-6">
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    <div class="xl:col-span-8">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-900">Oct 2019 vs. Nov 2019 Distribution</h2>
                            <span class="inline-flex items-center rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-800 shrink-0">
                                Sil: {{ number_format($octSil, 3) }} &rarr; {{ number_format($novSil, 3) }} ({{ $silDelta >= 0 ? '+' : '' }}{{ number_format($silDelta, 3) }})
                            </span>
                        </div>

                        <div class="mt-4 h-76">
                            <canvas id="crossMonthValidationChart"></canvas>
                        </div>
                    </div>

                    {{-- Dataset & Hyperparameter Metadata Card --}}
                    <div class="xl:col-span-4 rounded-xl bg-slate-50/70 border border-slate-200/80 p-5">
                        <h3 class="text-sm font-bold text-slate-900">Dataset &amp; Model Registry</h3>

                        <dl class="mt-4 divide-y divide-slate-200/70 text-xs">
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Training</dt>
                                <dd class="font-mono font-semibold text-slate-900">{{ $metadata['training_dataset'] ?? '2019-Oct.csv' }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Validation</dt>
                                <dd class="font-mono font-semibold text-slate-900">{{ $metadata['validation_dataset'] ?? '2019-Nov.csv' }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Epsilon (eps)</dt>
                                <dd class="font-mono font-semibold text-indigo-700">{{ $metadata['eps'] ?? 0.65 }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Min Samples</dt>
                                <dd class="font-mono font-semibold text-slate-900">{{ $metadata['min_samples'] ?? 15 }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Oct Buyers</dt>
                                <dd class="font-mono font-semibold text-slate-900 font-tabular">{{ number_format((int) ($metadata['total_customers_oct'] ?? 0)) }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Nov Buyers</dt>
                                <dd class="font-mono font-semibold text-slate-900 font-tabular">{{ number_format((int) ($metadata['total_customers_nov'] ?? 0)) }}</dd>
                            </div>
                            @if (!empty($preprocessing))
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Preprocessing</dt>
                                    <dd class="font-mono text-[11px] font-medium text-slate-700 text-right">{{ $preprocessing }}</dd>
                                </div>
                            @endif
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Version</dt>
                                <dd class="font-mono font-semibold text-slate-900">{{ $syncedRecord?->model_version ?? 'dbscan-eclat-v1.0' }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-2">
                                <dt class="text-slate-500">Synced</dt>
                                <dd class="font-mono text-slate-700">{{ $syncedRecord?->synced_at?->format('M d, H:i') ?? 'Pending' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Collapsible Segment Stability Breakdown --}}
                <div class="border-t border-slate-100 pt-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Segment Stability Breakdown</h3>
                        <button type="button" @click="showStabilityTable = !showStabilityTable" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <span x-text="showStabilityTable ? 'Hide Table ▴' : 'Show Full Table ▾'"></span>
                        </button>
                    </div>

                    <div x-show="showStabilityTable" x-cloak class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                            <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Segment</th>
                                    <th class="px-4 py-3 text-right">Oct Buyers</th>
                                    <th class="px-4 py-3 text-right">Oct Share</th>
                                    <th class="px-4 py-3 text-right">Nov Buyers</th>
                                    <th class="px-4 py-3 text-right">Nov Share</th>
                                    <th class="px-5 py-3 text-right">Drift</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($comparisonRows as $row)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-5 py-3">
                                            <div class="flex items-center gap-2.5">
                                                <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $row['style']['dot_class'] }}"></span>
                                                <span class="font-semibold text-slate-900">{{ $row['business_name'] }}</span>
                                                <span class="rounded-md border px-1.5 py-0.5 font-mono text-[10px] font-semibold {{ $row['style']['badge_class'] }}">{{ $row['label'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono text-slate-700 font-tabular">{{ number_format($row['oct_count']) }}</td>
                                        <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900 font-tabular">{{ number_format($row['oct_pct'], 1) }}%</td>
                                        <td class="px-4 py-3 text-right font-mono text-slate-700 font-tabular">
                                            {{ ($row['cluster_id'] < 0 && $row['nov_count'] === 0) ? '—' : number_format($row['nov_count']) }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900 font-tabular">
                                            {{ ($row['cluster_id'] < 0 && $row['nov_count'] === 0) ? '—' : number_format($row['nov_pct'], 1).'%' }}
                                        </td>
                                        <td class="px-5 py-3 text-right font-mono font-tabular">
                                            @if ($row['cluster_id'] < 0 && $row['nov_count'] === 0)
                                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">Mapped to core</span>
                                            @else
                                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold {{ abs($row['pct_shift']) <= 2.0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                    {{ $row['pct_shift'] >= 0 ? '+' : '' }}{{ number_format($row['pct_shift'], 1) }} pp
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB 2: PARAMETER CALIBRATION (EPS SENSITIVITY) --}}
            @if (!empty($parameterSensitivity))
                <div id="eps-sensitivity" x-show="evalTab === 'calibration'" x-cloak class="p-5 sm:p-6 space-y-6" x-data="epsSensitivityExplorer()">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">DBSCAN Parameter Sensitivity</h2>
                            <p class="text-xs text-slate-400 mt-0.5 font-mono">min_samples = {{ $metadata['min_samples'] ?? 15 }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($parameterSensitivity as $idx => $run)
                                <button
                                    type="button"
                                    @click="selectedIndex = {{ $idx }}"
                                    :class="selectedIndex === {{ $idx }} ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                    class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors"
                                >
                                    <span class="font-mono">eps = {{ number_format((float) $run['eps'], 2) }}</span>
                                    <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold" :class="selectedIndex === {{ $idx }} ? '{{ $run['is_selected'] ? 'bg-emerald-500/20 text-emerald-200' : 'bg-white/15 text-slate-200' }}' : '{{ $run['is_selected'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}'">
                                        {{ $run['status'] }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Active Run KPI Grid --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <span class="block text-[11px] text-slate-500">Clusters</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-slate-900 font-tabular" x-text="activeRun.num_clusters"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <span class="block text-[11px] text-slate-500">Silhouette</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-slate-900 font-tabular" x-text="Number(activeRun.silhouette_score).toFixed(3)"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <span class="block text-[11px] text-slate-500">Davies-Bouldin</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-slate-900 font-tabular" x-text="Number(activeRun.davies_bouldin_index).toFixed(3)"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <span class="block text-[11px] text-slate-500">Calinski-Harabasz</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-slate-900 font-tabular" x-text="Number(activeRun.calinski_harabasz_index).toLocaleString(undefined, { minimumFractionDigits: 1, maximumFractionDigits: 1 })"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <span class="block text-[11px] text-slate-500">Noise Ratio</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-slate-900 font-tabular" x-text="`${(Number(activeRun.noise_ratio) * 100).toFixed(1)}%`"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                            <span class="block text-[11px] text-slate-500">Coverage</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-indigo-700 font-tabular" x-text="`${((1 - Number(activeRun.noise_ratio)) * 100).toFixed(1)}%`"></span>
                            <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full rounded-full bg-indigo-600 transition-all duration-200" :style="`width: ${((1 - Number(activeRun.noise_ratio)) * 100).toFixed(1)}%`"></div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border px-4 py-3 text-xs leading-relaxed" :class="activeRun.is_selected ? 'bg-emerald-50/70 border-emerald-200 text-emerald-950' : 'bg-amber-50/60 border-amber-200 text-amber-950'">
                        <span class="font-mono font-bold mr-1.5" x-text="`eps = ${Number(activeRun.eps).toFixed(2)}:`"></span>
                        <span x-text="activeRun.summary"></span>
                    </div>

                    {{-- Side-by-Side Sensitivity Summary Table --}}
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                            <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Epsilon</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5 text-right">Clusters</th>
                                    <th class="px-4 py-2.5 text-right">Silhouette</th>
                                    <th class="px-4 py-2.5 text-right">Davies-Bouldin</th>
                                    <th class="px-4 py-2.5 text-right">Noise</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($parameterSensitivity as $idx => $run)
                                    <tr @click="selectedIndex = {{ $idx }}" class="cursor-pointer transition-colors" :class="selectedIndex === {{ $idx }} ? 'bg-indigo-50/50' : 'hover:bg-slate-50/70'">
                                        <td class="px-4 py-2.5 font-mono font-bold text-slate-900">{{ number_format((float) $run['eps'], 2) }}</td>
                                        <td class="px-4 py-2.5">
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $run['is_selected'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $run['status'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono font-semibold text-slate-900 font-tabular">{{ $run['num_clusters'] }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-semibold text-slate-900 font-tabular">{{ number_format((float) $run['silhouette_score'], 3) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-700 font-tabular">{{ number_format((float) $run['davies_bouldin_index'], 3) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-700 font-tabular">{{ number_format((float) $run['noise_ratio'] * 100, 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function epsSensitivityExplorer() {
            const runs = {{ Js::from($parameterSensitivity) }};
            const defaultIdx = Math.max(0, runs.findIndex(r => r.is_selected));

            return {
                selectedIndex: defaultIdx,
                get activeRun() {
                    return runs[this.selectedIndex] || runs[0] || {};
                },
            };
        }

        document.addEventListener('DOMContentLoaded', () => {
            const rows = {{ Js::from($comparisonRows) }};
            const ctx = document.getElementById('crossMonthValidationChart');
            if (!ctx) {
                return;
            }

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: rows.map(r => `${r.label} (${r.business_name.split(' ')[0]})`),
                    datasets: [
                        {
                            label: 'Oct 2019 (Training %)',
                            data: rows.map(r => r.oct_pct),
                            backgroundColor: '#0F172A',
                            borderRadius: 6,
                        },
                        {
                            label: 'Nov 2019 (Validation %)',
                            data: rows.map(r => r.nov_pct),
                            backgroundColor: '#4F46E5',
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { font: { family: 'Inter, sans-serif', size: 11 } },
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ` ${ctx.dataset.label}: ${ctx.parsed.y}%`,
                            },
                        },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#F1F5F9' },
                            title: { display: true, text: 'Customer Share (%)', font: { size: 11, weight: '600' } },
                        },
                    },
                },
            });
        });
    </script>
@endpush
