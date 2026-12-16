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
            $summary['top_products'] = $this->dataService->getTopProductsForCluster($cid, 5);
            $clusterDetails[] = $summary;
        }

        return view('dashboard.segmentation', [
            'metadata' => $metadata,
            'clusterDetails' => $clusterDetails,
            'pcaScatter' => $dbscan['pca_scatter'] ?? [],
            'kDistanceCurve' => $dbscan['k_distance_curve'] ?? ['x' => [], 'y' => []],
            'palette' => $this->dataService->getClusterPalette(),
        ]);
    }

    /**
     * Render the ECLAT Market Basket & Product Recommendations page.
     */
    public function marketBasket(Request $request): View
    {
        $requestedSegment = (string) $request->query('segment', 'global');
        $validScopes = ['global', '0', '1', '2', '3'];
        $initialScope = in_array($requestedSegment, $validScopes, true) ? $requestedSegment : 'global';

        $summaries = array_values(array_filter(
            $this->dataService->getClusterSummaries(),
            static fn (array $summary): bool => (int) $summary['cluster_id'] >= 0
        ));

        $rulesByScope = [
            'global' => $this->dataService->getRulesForScope('global'),
            '0' => $this->dataService->getRulesForScope('0'),
            '1' => $this->dataService->getRulesForScope('1'),
            '2' => $this->dataService->getRulesForScope('2'),
            '3' => $this->dataService->getRulesForScope('3'),
        ];

        return view('dashboard.market-basket', [
            'initialScope' => $initialScope,
            'summaries' => $summaries,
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

        return view('dashboard.evaluation', [
            'metadata' => $metadata,
            'octMetrics' => $oct,
            'novMetrics' => $nov,
            'comparisonRows' => $comparisonRows,
            'parameterSensitivity' => $this->dataService->getParameterSensitivity(),
            'syncedRecord' => $syncedRecord,
        ]);
    }
}
