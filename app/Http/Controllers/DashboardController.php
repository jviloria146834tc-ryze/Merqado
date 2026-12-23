<?php

namespace App\Http\Controllers;

use App\Models\AnalysisMetadata;
use App\Services\MerqadoDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly MerqadoDataService $dataService) {}

    /**
     * Render the Overview & Data-Driven Insights page.
     */
    public function overview(): View
    {
        $kpis = $this->dataService->getOverviewKpis();
        $metadata = $this->dataService->getMetadata();
        $summaries = $this->dataService->getClusterSummaries();
        $insights = $this->dataService->getTopInsights();

        $topCategories = array_map(function (array $item): array {
            $item['label'] = $this->dataService->formatCategoryName((string) $item['category']);

            return $item;
        }, $insights['global_top_categories'] ?? []);

        $topProducts = array_map(function (array $item): array {
            $item['category_label'] = $this->dataService->formatCategoryName((string) $item['category']);
            $item['display_name'] = $this->dataService->formatProductDisplayName($item);
            $item['brand_label'] = ucwords((string) ($item['brand'] ?? ''));

            return $item;
        }, $insights['global_top_products'] ?? []);

        return view('dashboard.overview', [
            'kpis' => $kpis,
            'metadata' => $metadata,
            'summaries' => $summaries,
            'topCategories' => $topCategories,
            'topProducts' => $topProducts,
        ]);
    }

    /**
     * Render the DBSCAN Customer Segmentation page.
     */
    public function segmentation(): View
    {
        $dbscan = $this->dataService->getDbscanResults();
        $metadata = $this->dataService->getMetadata();
        $summaries = $this->dataService->getClusterSummaries();

        $clusterDetails = [];
        foreach ($summaries as $summary) {
            $cid = (int) $summary['cluster_id'];
            $summary['top_categories'] = array_map(function (array $cat): array {
                $cat['label'] = $this->dataService->formatCategoryName((string) $cat['category']);

                return $cat;
            }, $this->dataService->getTopCategoriesForCluster($cid, 5));
            $summary['top_products'] = array_map(function (array $prod): array {
                $prod['display_name'] = $this->dataService->formatProductDisplayName($prod);

                return $prod;
            }, $this->dataService->getTopProductsForCluster($cid, 5));
            $clusterDetails[] = $summary;
        }

        return view('dashboard.segmentation', [
            'metadata' => $metadata,
            'coveragePct' => $this->dataService->getSidebarEvaluationMetrics()['coverage_pct'],
            'clusterDetails' => $clusterDetails,
            'pcaScatter' => $dbscan['pca_scatter'] ?? [],
            'kDistanceCurve' => $dbscan['k_distance_curve'] ?? ['x' => [], 'y' => []],
            'palette' => $this->dataService->getClusterPalette(),
            'hasParameterSensitivity' => $this->dataService->getParameterSensitivity() !== [],
        ]);
    }

    /**
     * Render the ECLAT Market Basket & Product Recommendations page.
     */
    public function marketBasket(Request $request): View
    {
        $scopes = $this->dataService->getMarketBasketScopes();
        $scopeKeys = array_column($scopes, 'scope');

        $requestedSegment = (string) $request->query('segment', 'global');
        $initialScope = in_array($requestedSegment, $scopeKeys, true) ? $requestedSegment : 'global';

        $rulesByScope = [];
        foreach ($scopeKeys as $scopeKey) {
            $rulesByScope[$scopeKey] = $this->dataService->getRulesForScope($scopeKey);
        }

        return view('dashboard.market-basket', [
            'initialScope' => $initialScope,
            'scopes' => $scopes,
            'rulesByScope' => $rulesByScope,
            'palette' => $this->dataService->getClusterPalette(),
        ]);
    }

    /**
     * Render the Model Evaluation & Cross-Month Validation page.
     */
    public function evaluation(): View
    {
        $metadata = $this->dataService->getMetadata();
        $metrics = $this->dataService->getMetrics();
        $summaries = $this->dataService->getClusterSummaries();

        $oct = $metrics['october_training'] ?? [];
        $nov = $metrics['november_validation'] ?? [];
        $novDist = $nov['cluster_distribution'] ?? [];

        $comparisonRows = [];
        $totalOct = max(1, (int) ($metadata['total_customers_oct'] ?? 1));
        $totalNov = max(1, (int) ($metadata['total_customers_nov'] ?? 1));

        foreach ($summaries as $summary) {
            $cid = (string) $summary['cluster_id'];
            $octCount = (int) ($summary['customer_count'] ?? 0);
            $novCount = (int) ($novDist[$cid] ?? 0);
            $octPct = round(($octCount / $totalOct) * 100, 1);
            $novPct = round(($novCount / $totalNov) * 100, 1);

            $comparisonRows[] = [
                'cluster_id' => (int) $summary['cluster_id'],
                'label' => $summary['label'],
                'business_name' => $summary['business_name'],
                'style' => $summary['style'],
                'oct_count' => $octCount,
                'oct_pct' => $octPct,
                'nov_count' => $novCount,
                'nov_pct' => $novPct,
                'pct_shift' => round($novPct - $octPct, 1),
            ];
        }

        $syncedRecord = AnalysisMetadata::query()->latest('synced_at')->first();
        $noisePct = $this->dataService->normalizePercentage((float) ($oct['noise_ratio'] ?? 0.0));
        $coveragePct = round(max(0.0, 100.0 - $noisePct), 1);

        return view('dashboard.evaluation', [
            'metadata' => $metadata,
            'octMetrics' => $oct,
            'novMetrics' => $nov,
            'noisePct' => $noisePct,
            'coveragePct' => $coveragePct,
            'preprocessing' => $metadata['preprocessing'] ?? null,
            'comparisonRows' => $comparisonRows,
            'parameterSensitivity' => $this->dataService->getParameterSensitivity(),
            'syncedRecord' => $syncedRecord,
        ]);
    }
}
