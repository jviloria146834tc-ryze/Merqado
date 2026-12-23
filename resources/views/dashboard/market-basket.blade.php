@extends('layouts.app')

@section('title', 'ECLAT Market Basket Analysis')

@section('content')
    <div class="space-y-6" x-data="marketBasketExplorer()">
        {{-- Page Header --}}
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">ECLAT Market Basket</h1>
            <p class="mt-1 text-xs font-medium text-slate-500">Global &amp; Segment-Scoped Product Pairings</p>
        </div>

        {{-- Segment Switcher + Dynamic Threshold Bar --}}
        <section class="rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap gap-2">
                    @foreach ($scopes as $scopeItem)
                        <button
                            type="button"
                            @click="selectScope('{{ $scopeItem['scope'] }}')"
                            :class="activeScope === '{{ $scopeItem['scope'] }}' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors"
                        >
                            @if ($scopeItem['style'] !== null)
                                <span class="h-2 w-2 rounded-full {{ $scopeItem['style']['dot_class'] }}"></span>
                            @endif
                            <span>{{ $scopeItem['label'] }}</span>
                            <span
                                class="rounded-md px-1.5 py-0.5 font-mono text-[10px] font-tabular"
                                :class="activeScope === '{{ $scopeItem['scope'] }}' ? 'bg-white/15 text-slate-200' : 'bg-slate-100 text-slate-500'"
                            >
                                {{ $scopeItem['rule_count'] }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-4 font-mono text-xs font-semibold text-slate-700 font-tabular shrink-0">
                    <span x-text="`${filteredRules.length} / ${totalScopeRulesCount} rules`"></span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-900" x-text="`Top ${topLift.toFixed(2)}x`"></span>
                </div>
            </div>

            {{-- Dynamic ECLAT Rule Threshold Controls --}}
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">ECLAT Rule Threshold Controls</span>
                    <button type="button" @click="resetThresholds()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700">
                        Reset Thresholds
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="rounded-xl bg-slate-50/70 border border-slate-200/60 px-3.5 py-2.5">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <label for="minSupportSlider" class="font-semibold text-slate-700">Min Support</label>
                            <span class="font-mono font-bold text-indigo-700 font-tabular" x-text="`${Number(minSupportPct).toFixed(2)}%`"></span>
                        </div>
                        <input id="minSupportSlider" type="range" min="0" :max="supportSliderMax" step="0.05" x-model.number="minSupportPct" @input="updateChart()" class="w-full accent-indigo-600 cursor-pointer">
                    </div>

                    <div class="rounded-xl bg-slate-50/70 border border-slate-200/60 px-3.5 py-2.5">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <label for="minConfidenceSlider" class="font-semibold text-slate-700">Min Confidence</label>
                            <span class="font-mono font-bold text-indigo-700 font-tabular" x-text="`${Number(minConfidencePct).toFixed(0)}%`"></span>
                        </div>
                        <input id="minConfidenceSlider" type="range" min="0" max="100" step="5" x-model.number="minConfidencePct" @input="updateChart()" class="w-full accent-indigo-600 cursor-pointer">
                    </div>

                    <div class="rounded-xl bg-slate-50/70 border border-slate-200/60 px-3.5 py-2.5">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <label for="minLiftSlider" class="font-semibold text-slate-700">Min Lift</label>
                            <span class="font-mono font-bold text-indigo-700 font-tabular" x-text="`${Number(minLift).toFixed(1)}x`"></span>
                        </div>
                        <input id="minLiftSlider" type="range" min="1" :max="liftSliderMax" step="0.5" x-model.number="minLift" @input="updateChart()" class="w-full accent-indigo-600 cursor-pointer">
                    </div>
                </div>
            </div>
        </section>

        {{-- Single-Category Segment Notice --}}
        <div x-cloak x-show="totalScopeRulesCount === 0" class="rounded-2xl bg-amber-50/80 border border-amber-200 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-amber-950">
                <span class="font-bold" x-text="`${activeScopeTitle}:`"></span>
                Single-category segment — buyers purchased within one category, so no cross-category ECLAT pairings exist.
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="selectScope('global')" class="rounded-lg bg-white border border-amber-300 px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100/60">
                    View Global Rules
                </button>
                <button type="button" x-show="hasScope('2')" @click="selectScope('2')" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                    View Segment 2
                </button>
            </div>
        </div>

        {{-- Dynamic Top Rules by Lift Bar Chart --}}
        <section x-show="totalScopeRulesCount > 0" class="rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 sm:p-6">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">Top Rules by Lift</h2>
                <span class="text-xs font-medium text-slate-500" x-text="activeScopeTitle"></span>
            </div>
            <div class="mt-4 h-68">
                <canvas id="eclatLiftChart"></canvas>
            </div>
        </section>

        {{-- Search, Sort & Association Rules Table --}}
        <section class="rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <h2 class="text-base font-bold text-slate-900">Association Rules Explorer</h2>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-500 cursor-pointer select-none">
                        <input type="checkbox" x-model="showRawSlugs" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Raw IDs</span>
                    </label>
                    <input
                        type="search"
                        x-model="searchQuery"
                        placeholder="Search category..."
                        class="w-full sm:w-52 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none"
                    >
                    <select
                        x-model="sortBy"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-indigo-500 focus:outline-none"
                    >
                        <option value="lift">Sort: Lift</option>
                        <option value="confidence">Sort: Confidence</option>
                        <option value="support">Sort: Support</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Buyer Chooses &rarr; Also Buys</th>
                            <th class="px-4 py-3 text-right">Support</th>
                            <th class="px-4 py-3 text-right">Confidence</th>
                            <th class="px-4 py-3 text-right">Lift</th>
                            <th class="px-5 py-3 text-right">Orders</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="rule in filteredRules" :key="`${activeScope}-${rule.antecedent}-${rule.consequent}`">
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-800" x-text="rule.antecedent_label"></span>
                                        <span class="text-slate-400 font-bold">&rarr;</span>
                                        <span class="rounded-lg bg-indigo-50 border border-indigo-100 px-2.5 py-1 font-semibold text-indigo-800" x-text="rule.consequent_label"></span>
                                    </div>
                                    <p x-show="showRawSlugs" x-cloak class="mt-1 font-mono text-[10px] text-slate-400" x-text="`${rule.antecedent} -> ${rule.consequent}`"></p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-700 font-tabular" x-text="`${(rule.support * 100).toFixed(2)}%`"></td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-col items-end gap-1">
                                        <span class="font-mono font-semibold text-slate-800 font-tabular" x-text="`${(rule.confidence * 100).toFixed(1)}%`"></span>
                                        <div class="w-16 h-1 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-indigo-500" :style="`width: ${Math.min(100, rule.confidence * 100)}%`"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold font-tabular"
                                        :class="rule.lift >= 10 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200'"
                                        x-text="`${Number(rule.lift).toFixed(2)}x`"
                                    ></span>
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-semibold text-slate-900 font-tabular" x-text="Number(rule.pair_count).toLocaleString()"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredRules.length === 0">
                            <td colspan="5" class="px-5 py-8 text-center text-xs text-slate-500">
                                <span x-show="totalScopeRulesCount === 0">No cross-category rules mined for this single-category segment.</span>
                                <span x-show="totalScopeRulesCount > 0">No matching rules. <button type="button" @click="resetThresholds(); searchQuery = ''" class="font-semibold text-indigo-600 hover:underline">Reset Thresholds</button></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        window._merqadoEclatChart = null;

        function marketBasketExplorer() {
            const rulesByScope = {{ Js::from($rulesByScope) }};
            const scopes = {{ Js::from($scopes) }};
            const palette = {{ Js::from($palette) }};
            const initialScope = {{ Js::from($initialScope) }};

            const scopeNames = {};
            scopes.forEach(s => {
                scopeNames[String(s.scope)] = s.scope === 'global'
                    ? s.business_name
                    : `${s.label}: ${s.business_name}`;
            });

            return {
                activeScope: initialScope,
                searchQuery: '',
                sortBy: 'lift',
                showRawSlugs: false,
                minSupportPct: 0,
                minConfidencePct: 0,
                minLift: 1.0,

                init() {
                    this.$nextTick(() => this.updateChart());
                },

                hasScope(scope) {
                    return Object.prototype.hasOwnProperty.call(rulesByScope, scope);
                },

                get activeScopeTitle() {
                    return scopeNames[this.activeScope] || 'Global (All Buyers)';
                },

                get totalScopeRulesCount() {
                    return (rulesByScope[this.activeScope] || []).length;
                },

                get supportSliderMax() {
                    const rules = rulesByScope[this.activeScope] || [];
                    if (rules.length === 0) {
                        return 2;
                    }
                    const maxPct = Math.max(...rules.map(r => Number(r.support) * 100));
                    return Math.max(1, Math.ceil(maxPct * 10) / 10);
                },

                get liftSliderMax() {
                    const rules = rulesByScope[this.activeScope] || [];
                    if (rules.length === 0) {
                        return 5;
                    }
                    const maxLift = Math.max(...rules.map(r => Number(r.lift)));
                    return Math.max(5, Math.ceil(maxLift));
                },

                get filteredRules() {
                    const base = [...(rulesByScope[this.activeScope] || [])];
                    const query = this.searchQuery.trim().toLowerCase();

                    const matched = base.filter(r => {
                        const meetsSupport = (Number(r.support) * 100) >= Number(this.minSupportPct);
                        const meetsConfidence = (Number(r.confidence) * 100) >= Number(this.minConfidencePct);
                        const meetsLift = Number(r.lift) >= Number(this.minLift);

                        if (!meetsSupport || !meetsConfidence || !meetsLift) {
                            return false;
                        }

                        if (!query) {
                            return true;
                        }

                        return r.antecedent.toLowerCase().includes(query)
                            || r.consequent.toLowerCase().includes(query)
                            || r.antecedent_label.toLowerCase().includes(query)
                            || r.consequent_label.toLowerCase().includes(query);
                    });

                    matched.sort((a, b) => Number(b[this.sortBy]) - Number(a[this.sortBy]));
                    return matched;
                },

                get topLift() {
                    const rules = this.filteredRules;
                    if (rules.length === 0) {
                        return 0;
                    }
                    return Math.max(...rules.map(r => Number(r.lift)));
                },

                selectScope(scope) {
                    this.activeScope = scope;
                    this.resetThresholds();
                },

                resetThresholds() {
                    this.minSupportPct = 0;
                    this.minConfidencePct = 0;
                    this.minLift = 1.0;
                    this.$nextTick(() => this.updateChart());
                },

                updateChart() {
                    const canvas = document.getElementById('eclatLiftChart');
                    if (!canvas) {
                        return;
                    }

                    const topRules = [...this.filteredRules]
                        .sort((a, b) => Number(b.lift) - Number(a.lift))
                        .slice(0, 8);

                    const barColor = this.activeScope === 'global'
                        ? '#0F172A'
                        : (palette[Number(this.activeScope)]?.hex || '#4F46E5');

                    const labels = topRules.map(r => `${r.antecedent_label} -> ${r.consequent_label}`);
                    const values = topRules.map(r => Number(r.lift));

                    if (window._merqadoEclatChart) {
                        window._merqadoEclatChart.data.labels = labels;
                        window._merqadoEclatChart.data.datasets[0].data = values;
                        window._merqadoEclatChart.data.datasets[0].backgroundColor = barColor;
                        window._merqadoEclatChart.update();
                        return;
                    }

                    window._merqadoEclatChart = new Chart(canvas, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Association Lift',
                                data: values,
                                backgroundColor: barColor,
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
                                            const rule = topRules[ctx.dataIndex];
                                            return ` Lift: ${Number(rule.lift).toFixed(2)}x · Confidence: ${(rule.confidence * 100).toFixed(1)}%`;
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    grid: { color: '#F1F5F9' },
                                    title: { display: true, text: 'Lift Ratio', font: { size: 11, weight: '600' } },
                                },
                                y: {
                                    grid: { display: false },
                                    ticks: { font: { family: 'Inter, sans-serif', size: 11 } },
                                },
                            },
                        },
                    });
                },
            };
        }
    </script>
@endpush
