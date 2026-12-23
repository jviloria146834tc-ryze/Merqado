@extends('layouts.app')

@section('title', 'Personalized Recommendation Engine')

@section('content')
    <div class="space-y-6" x-data="predictorWorkspace()">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Personalized Recommendation Engine</h1>
                <p class="mt-1 text-xs font-medium text-slate-500">Unseen Customer Scoring &amp; ECLAT Bundles</p>
            </div>
            <div class="shrink-0">
                @if ($usePython && $pythonArtifactsReady)
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-50 border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                        <span class="h-2 w-2 rounded-full bg-indigo-600"></span>
                        Python Joblib
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        PHP Fallback
                    </span>
                @endif
            </div>
        </div>

        {{-- Status Banners --}}
        @if (session('pythonWarning'))
            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-900">
                <span class="font-bold">Fallback Notice:</span> {{ session('pythonWarning') }}
            </div>
        @endif

        @if (session('logsCleared'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800">
                {{ session('logsCleared') }}
            </div>
        @endif

        {{-- Mode Tabs --}}
        <div class="rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="border-b border-slate-200 px-5 sm:px-6 pt-4 flex items-center gap-6">
                <button
                    type="button"
                    @click="tab = 'single'"
                    :class="tab === 'single' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="pb-3.5 border-b-2 text-xs sm:text-sm font-bold transition-colors"
                >
                    Single Customer Input
                </button>
                <button
                    type="button"
                    @click="tab = 'batch'"
                    :class="tab === 'batch' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="pb-3.5 border-b-2 text-xs sm:text-sm font-bold transition-colors"
                >
                    Batch CSV Import (Unseen Data)
                </button>
            </div>

            {{-- TAB 1: SINGLE CUSTOMER INPUT --}}
            <div x-show="tab === 'single'" class="p-5 sm:p-6 space-y-6">
                {{-- Quick-Fill Demo Presets --}}
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Samples:</span>
                    @foreach ($presets as $preset)
                        <button
                            type="button"
                            @click="applyPreset('{{ $preset['key'] }}')"
                            title="{{ $preset['hint'] }}"
                            class="rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition-colors"
                        >
                            {{ $preset['label'] }}
                        </button>
                    @endforeach
                </div>

                @if ($errors->hasAny(['customer_ref', 'total_views', 'purchase_freq', 'total_spend', 'avg_item_price', 'category_diversity']))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->only(['customer_ref', 'total_views', 'purchase_freq', 'total_spend', 'avg_item_price', 'category_diversity']) as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('predictor.single') }}" method="POST" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label for="customer_ref" class="block text-xs font-semibold text-slate-700 mb-1.5">Customer Ref (Optional)</label>
                            <input id="customer_ref" name="customer_ref" type="text" x-model="form.customer_ref" placeholder="CUST-4092" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="total_views" class="block text-xs font-semibold text-slate-700 mb-1.5">Total Views</label>
                            <input id="total_views" name="total_views" type="number" min="0" required x-model="form.total_views" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="purchase_freq" class="block text-xs font-semibold text-slate-700 mb-1.5">Purchase Frequency</label>
                            <input id="purchase_freq" name="purchase_freq" type="number" min="0" required x-model="form.purchase_freq" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="total_spend" class="block text-xs font-semibold text-slate-700 mb-1.5">Total Spend ($)</label>
                            <input id="total_spend" name="total_spend" type="number" step="0.01" min="0" required x-model="form.total_spend" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="avg_item_price" class="block text-xs font-semibold text-slate-700 mb-1.5">Avg Item Price ($)</label>
                            <input id="avg_item_price" name="avg_item_price" type="number" step="0.01" min="0" required x-model="form.avg_item_price" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="category_diversity" class="block text-xs font-semibold text-slate-700 mb-1.5">Category Diversity</label>
                            <input id="category_diversity" name="category_diversity" type="number" min="1" required x-model="form.category_diversity" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 transition-colors">
                            <span>Predict &amp; Recommend</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </button>
                    </div>
                </form>

                {{-- Personalized Single Result Card --}}
                @if (is_array($singlePrediction))
                    @php
                        $leadRule = $singlePrediction['recommendations'][0] ?? null;
                        $leadProduct = $singlePrediction['top_products'][0] ?? null;
                    @endphp
                    <div class="rounded-2xl border border-[#E2E8F0] border-t-4 {{ $singlePrediction['style']['border_class'] }} bg-slate-50/50 p-5 sm:p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 font-mono text-xs font-bold {{ $singlePrediction['style']['badge_class'] }}">
                                    <span class="h-2 w-2 rounded-full {{ $singlePrediction['style']['dot_class'] }}"></span>
                                    {{ $singlePrediction['cluster_label'] }}
                                </span>
                                <h3 class="text-lg font-bold text-slate-900">{{ $singlePrediction['business_name'] }}</h3>
                            </div>
                            @if (!empty($singlePrediction['input']['customer_ref']))
                                <span class="font-mono text-xs text-slate-500">{{ $singlePrediction['input']['customer_ref'] }}</span>
                            @endif
                        </div>

                        @if ($leadRule !== null)
                            <div class="rounded-xl bg-white border border-indigo-200/80 px-4 py-2.5 text-xs text-slate-700">
                                <span class="font-bold text-indigo-700">Action:</span>
                                Recommend <span class="font-semibold text-slate-900">{{ $leadRule['consequent_label'] }}</span> with <span class="font-semibold text-slate-900">{{ $leadRule['antecedent_label'] }}</span> (<span class="font-mono font-semibold text-emerald-700">{{ number_format($leadRule['lift'], 2) }}&times;</span>)@if ($leadProduct) &mdash; e.g. <span class="font-semibold text-slate-900">{{ $leadProduct['display_name'] ?? ($leadProduct['brand'].' '.$leadProduct['product_name']) }}</span>@endif.
                            </div>
                        @endif

                        {{-- Behavioral Comparison vs. Segment Average --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                            @foreach ($singlePrediction['behavioral_comparison'] as $metric)
                                <div class="rounded-xl bg-white border border-slate-200 p-3">
                                    <span class="block text-[11px] text-slate-500">{{ $metric['label'] }}</span>
                                    <span class="mt-1 block font-mono text-base font-bold text-slate-900 font-tabular">
                                        @if ($metric['format'] === 'currency')
                                            ${{ number_format($metric['customer'], 2) }}
                                        @elseif ($metric['format'] === 'number')
                                            {{ number_format($metric['customer'], 0) }}
                                        @else
                                            {{ number_format($metric['customer'], 1) }}
                                        @endif
                                    </span>
                                    <div class="mt-1 flex items-center justify-between text-[11px] font-mono font-tabular">
                                        <span class="text-slate-400">
                                            Avg
                                            @if ($metric['format'] === 'currency')
                                                ${{ number_format($metric['segment_avg'], 0) }}
                                            @else
                                                {{ number_format($metric['segment_avg'], 1) }}
                                            @endif
                                        </span>
                                        <span class="font-semibold {{ $metric['delta_pct'] >= 0 ? 'text-emerald-700' : 'text-amber-700' }}">
                                            {{ $metric['delta_pct'] >= 0 ? '+' : '' }}{{ number_format($metric['delta_pct'], 1) }}%
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Personalized ECLAT Recommendations & Top Products --}}
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div class="lg:col-span-7 rounded-xl bg-white border border-slate-200 p-4">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        Personalized ECLAT Category Recommendations
                                    </h4>
                                    @if (($singlePrediction['recommendation_source'] ?? 'segment') === 'global_fallback')
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Global Fallback</span>
                                    @else
                                        <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Segment Rules</span>
                                    @endif
                                </div>
                                <div class="space-y-2">
                                    @foreach ($singlePrediction['recommendations'] as $rec)
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2.5">
                                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                <span class="font-medium text-slate-700">{{ $rec['antecedent_label'] }}</span>
                                                <span class="text-slate-400">&rarr;</span>
                                                <span class="font-bold text-indigo-700">{{ $rec['consequent_label'] }}</span>
                                            </div>
                                            <div class="flex items-center gap-2.5 shrink-0 font-mono text-[11px] font-tabular">
                                                <span class="text-slate-500">{{ number_format($rec['confidence'] * 100, 1) }}%</span>
                                                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 font-bold text-emerald-700">{{ number_format($rec['lift'], 2) }}&times;</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="lg:col-span-5 rounded-xl bg-white border border-slate-200 p-4">
                                <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3">
                                    Top Segment Products
                                </h4>
                                <ul class="divide-y divide-slate-100">
                                    @foreach ($singlePrediction['top_products'] as $prod)
                                        <li class="py-2 flex items-center justify-between gap-3 text-xs">
                                            <span class="font-semibold text-slate-900 truncate">{{ $prod['display_name'] ?? ($prod['brand'].' '.$prod['product_name']) }}</span>
                                            <span class="font-mono font-semibold text-slate-700 font-tabular shrink-0">${{ number_format($prod['avg_price'], 2) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- TAB 2: BATCH CSV IMPORT --}}
            <div x-show="tab === 'batch'" x-cloak class="p-5 sm:p-6 space-y-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 rounded-xl bg-slate-50 border border-slate-200/80 p-4">
                    <div class="text-xs text-slate-600">
                        <span class="font-bold text-slate-800 mr-1.5">CSV Columns:</span>
                        <code class="font-mono text-[11px] bg-white border border-slate-200 px-1.5 py-0.5 rounded">customer_id,total_views,purchase_freq,total_spend,avg_item_price,category_diversity</code>
                    </div>
                    <a href="{{ route('predictor.sample-csv') }}" class="shrink-0 inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                        <span>Download Sample CSV</span>
                    </a>
                </div>

                @if ($errors->has('csv_file'))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                        {{ $errors->first('csv_file') }}
                    </div>
                @endif

                @if (session('batchSuccess'))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs font-medium text-emerald-800">
                        {{ session('batchSuccess') }}
                    </div>
                @endif

                <form action="{{ route('predictor.batch') }}" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-4">
                    @csrf
                    <div class="flex-1">
                        <label for="csv_file" class="block text-xs font-semibold text-slate-700 mb-1.5">Upload CSV (.csv)</label>
                        <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 transition-colors shrink-0">
                        <span>Process &amp; Score CSV</span>
                    </button>
                </form>

                {{-- Batch Results Table --}}
                @if (is_array($batchResults) && !empty($batchResults['rows']))
                    @php
                        $batchSegments = [];
                        foreach ($batchResults['rows'] as $bRow) {
                            $cid = (int) $bRow['predicted_cluster'];
                            if (! array_key_exists($cid, $batchSegments)) {
                                $batchSegments[$cid] = [
                                    'cluster_id' => $cid,
                                    'label' => $bRow['business_name'],
                                    'count' => 0,
                                    'style' => $bRow['style'],
                                ];
                            }
                            $batchSegments[$cid]['count']++;
                        }
                        ksort($batchSegments);
                    @endphp
                    <div class="rounded-2xl border border-[#E2E8F0] overflow-hidden">
                        <div class="bg-slate-50/80 px-5 py-4 border-b border-slate-200 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $batchResults['filename'] }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5 font-tabular">{{ $batchResults['total_rows'] }} customers scored</p>
                                </div>
                                <a href="{{ route('predictor.export-batch') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition-colors shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    <span>Export Results CSV</span>
                                </a>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="batchSegmentFilter = 'all'"
                                    :class="batchSegmentFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                    class="rounded-full border px-3 py-1 text-[11px] font-semibold transition-colors"
                                >
                                    All ({{ $batchResults['total_rows'] }})
                                </button>
                                @foreach ($batchSegments as $seg)
                                    <button
                                        type="button"
                                        @click="batchSegmentFilter = {{ $seg['cluster_id'] }}"
                                        :class="batchSegmentFilter === {{ $seg['cluster_id'] }} ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold transition-colors"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full {{ $seg['style']['dot_class'] }}"></span>
                                        <span>{{ $seg['label'] }} ({{ $seg['count'] }})</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3">Customer ID</th>
                                        <th class="px-4 py-3 text-right">Views / Freq</th>
                                        <th class="px-4 py-3 text-right">Spend</th>
                                        <th class="px-4 py-3">Segment</th>
                                        <th class="px-4 py-3">Recommendations</th>
                                        <th class="px-5 py-3">Top Product</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($batchResults['rows'] as $row)
                                        <tr x-show="batchSegmentFilter === 'all' || batchSegmentFilter === {{ (int) $row['predicted_cluster'] }}" class="hover:bg-slate-50/70">
                                            <td class="px-5 py-3 font-mono font-semibold text-slate-900">{{ $row['customer_ref'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-slate-700 font-tabular">{{ $row['total_views'] }} / {{ $row['purchase_freq'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900 font-tabular">${{ number_format($row['total_spend'], 2) }}</td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $row['style']['badge_class'] }}">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $row['style']['dot_class'] }}"></span>
                                                    {{ $row['business_name'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="space-y-1">
                                                    @foreach ($row['recommendations'] as $rec)
                                                        <div class="text-[11px] text-slate-700">
                                                            <span class="font-medium">{{ $rec['antecedent_label'] }}</span>
                                                            <span class="text-slate-400">&rarr;</span>
                                                            <span class="font-semibold text-indigo-700">{{ $rec['consequent_label'] }}</span>
                                                            <span class="font-mono text-[10px] text-slate-400">({{ number_format($rec['lift'], 2) }}x)</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="px-5 py-3 text-xs text-slate-700">
                                                @if (!empty($row['top_product']))
                                                    <span class="font-semibold text-slate-900">{{ $row['top_product']['display_name'] ?? ($row['top_product']['brand'].' '.$row['top_product']['product_name']) }}</span>
                                                @else
                                                    <span class="text-slate-400">&mdash;</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Recent Prediction Logs from SQLite --}}
        <section class="rounded-2xl bg-white border border-[#E2E8F0] shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Recent Prediction Logs</h2>
                <div class="flex items-center gap-2">
                    @if ($recentLogs->count() > 5)
                        <button
                            type="button"
                            @click="showAllLogs = !showAllLogs"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            <span x-text="showAllLogs ? 'Show Latest 5 ▴' : 'Show All {{ $recentLogs->count() }} ▾'"></span>
                        </button>
                    @else
                        <span class="font-mono text-xs text-slate-400">{{ $recentLogs->count() }}</span>
                    @endif
                    @if ($recentLogs->isNotEmpty())
                        <form action="{{ route('predictor.clear-logs') }}" method="POST" onsubmit="return confirm('Clear all prediction logs?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors">
                                Clear Logs
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mode</th>
                            <th class="px-4 py-3">Ref</th>
                            <th class="px-4 py-3 text-right">Views</th>
                            <th class="px-4 py-3 text-right">Freq</th>
                            <th class="px-4 py-3 text-right">Spend</th>
                            <th class="px-4 py-3">Segment</th>
                            <th class="px-4 py-3">Top Recommendation</th>
                            <th class="px-5 py-3 text-right">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($recentLogs as $idx => $log)
                            <tr x-show="showAllLogs || {{ $idx }} < 5" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 font-mono text-[10px] font-semibold uppercase {{ $log['input_mode'] === 'batch' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $log['input_mode'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $log['customer_ref'] }}</td>
                                <td class="px-4 py-3 text-right font-mono text-slate-700 font-tabular">{{ number_format($log['total_views']) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-slate-700 font-tabular">{{ number_format($log['purchase_freq']) }}</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900 font-tabular">${{ number_format($log['total_spend'], 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $log['style']['badge_class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $log['style']['dot_class'] }}"></span>
                                        {{ $log['cluster_label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    @if (!empty($log['recommended_items'][0]))
                                        @php $firstRec = $log['recommended_items'][0]; @endphp
                                        <span class="font-mono text-[11px]">{{ $firstRec['antecedent'] }} &rarr; {{ $firstRec['consequent'] }}</span>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right font-mono text-slate-400">{{ $log['created_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-8 text-center text-xs text-slate-500">No prediction logs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        function predictorWorkspace() {
            const presets = {{ Js::from($presets) }};
            const initialTab = {{ Js::from($activeTab) }};

            return {
                tab: initialTab,
                showAllLogs: false,
                batchSegmentFilter: 'all',
                form: {
                    customer_ref: {{ Js::from(old('customer_ref', 'CUST-1099')) }},
                    total_views: {{ Js::from(old('total_views', 14)) }},
                    purchase_freq: {{ Js::from(old('purchase_freq', 3)) }},
                    total_spend: {{ Js::from(old('total_spend', 850)) }},
                    avg_item_price: {{ Js::from(old('avg_item_price', 300)) }},
                    category_diversity: {{ Js::from(old('category_diversity', 2)) }},
                },

                applyPreset(key) {
                    const preset = presets.find(p => p.key === key);
                    if (!preset) {
                        return;
                    }
                    this.form.customer_ref = preset.customer_ref;
                    this.form.total_views = preset.total_views;
                    this.form.purchase_freq = preset.purchase_freq;
                    this.form.total_spend = preset.total_spend;
                    this.form.avg_item_price = preset.avg_item_price;
                    this.form.category_diversity = preset.category_diversity;
                },
            };
        }
    </script>
@endpush
