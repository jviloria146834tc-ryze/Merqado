<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class ClusterPredictorService
{
    public function __construct(private readonly MerqadoDataService $dataService) {}

    /**
     * Predict the DBSCAN segment and personalized ECLAT recommendations for one unseen customer.
     *
     * @param array{
     *     customer_ref?: string|null,
     *     total_views: int|float,
     *     purchase_freq: int|float,
     *     total_spend: int|float,
     *     avg_item_price: int|float,
     *     category_diversity: int|float
     * } $features
     * @return array<string, mixed>
     */
    public function predictSingle(array $features): array
    {
        $normalized = $this->normalizeRow($features);
        $usingPython = $this->shouldUsePythonBridge();

        $clusterId = $usingPython
            ? $this->invokePythonSingle($normalized)
            : $this->predictHeuristic($normalized);

        return $this->enrichPrediction($normalized, $clusterId, $usingPython ? 'python' : 'php_fallback');
    }

    /**
     * Predict DBSCAN segments and personalized recommendations for a batch of unseen customers.
     *
     * @param array<int, array{
     *     customer_ref?: string|null,
     *     total_views: int|float,
     *     purchase_freq: int|float,
     *     total_spend: int|float,
     *     avg_item_price: int|float,
     *     category_diversity: int|float
     * }> $rows
     * @return array<int, array<string, mixed>>
     */
    public function predictBatch(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $normalizedRows = array_map(fn (array $row): array => $this->normalizeRow($row), $rows);
        $usingPython = $this->shouldUsePythonBridge();

        $predictedIds = $usingPython
            ? $this->invokePythonBatch($normalizedRows)
            : array_map(fn (array $row): int => $this->predictHeuristic($row), $normalizedRows);

        $engine = $usingPython ? 'python' : 'php_fallback';
        $results = [];

        foreach ($normalizedRows as $index => $row) {
            $clusterId = (int) ($predictedIds[$index] ?? -1);
            $results[] = $this->enrichPrediction($row, $clusterId, $engine);
        }

        return $results;
    }

    /**
     * Provide curated demo presets for quick live demonstration on the Predictor page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDemoPresets(): array
    {
        return [
            [
                'key' => 'tech_loyalist',
                'label' => 'Load Sample Big Spender',
                'hint' => 'Expected: Segment 0 (High-Value Tech Loyalists)',
                'customer_ref' => 'DEMO-TECH-01',
                'total_views' => 48,
                'purchase_freq' => 6,
                'total_spend' => 2640.00,
                'avg_item_price' => 440.00,
                'category_diversity' => 2,
            ],
            [
                'key' => 'multi_category',
                'label' => 'Load Multi-Category Regular',
                'hint' => 'Expected: Segment 1 (Frequent Multi-Category Shoppers)',
                'customer_ref' => 'DEMO-MULTI-02',
                'total_views' => 65,
                'purchase_freq' => 8,
                'total_spend' => 1440.00,
                'avg_item_price' => 180.00,
                'category_diversity' => 5,
            ],
            [
                'key' => 'budget_buyer',
                'label' => 'Load Budget Buyer',
                'hint' => 'Expected: Segment 2 (Budget Single-Item Buyers)',
                'customer_ref' => 'DEMO-BUDGET-03',
                'total_views' => 14,
                'purchase_freq' => 1,
                'total_spend' => 89.00,
                'avg_item_price' => 89.00,
                'category_diversity' => 1,
            ],
            [
                'key' => 'window_shopper',
                'label' => 'Load Sample Window Shopper',
                'hint' => 'Expected: Segment 3 (High-Browse Window Shoppers)',
                'customer_ref' => 'DEMO-BROWSE-04',
                'total_views' => 128,
                'purchase_freq' => 2,
                'total_spend' => 380.00,
                'avg_item_price' => 190.00,
                'category_diversity' => 4,
            ],
            [
                'key' => 'bulk_outlier',
                'label' => 'Load Extreme Outlier',
                'hint' => 'Expected: Noise (-1) Irregular / Bulk Buyer',
                'customer_ref' => 'DEMO-OUTLIER-05',
                'total_views' => 420,
                'purchase_freq' => 28,
                'total_spend' => 18500.00,
                'avg_item_price' => 660.71,
                'category_diversity' => 9,
            ],
        ];
    }

    /**
     * Determine whether the Python inference bridge should be executed.
     */
    private function shouldUsePythonBridge(): bool
    {
        return (bool) config('merqado.use_python', false)
            && $this->dataService->hasPythonArtifacts();
    }

    /**
     * Execute python/predict.py via Laravel Process facade.
     *
     * @param  array<string, mixed>  $row
     */
    private function invokePythonSingle(array $row): int
    {
        $scriptPath = rtrim((string) config('merqado.python_dir'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'predict.py';
        $payload = json_encode($row, JSON_THROW_ON_ERROR);

        $result = Process::timeout((int) config('merqado.python_timeout', 30))
            ->env(['MERQADO_STORAGE_DIR' => (string) config('merqado.storage_dir')])
            ->run([
                (string) config('merqado.python_binary', 'python'),
                $scriptPath,
                $payload,
            ]);

        if (! $result->successful()) {
            throw new RuntimeException('Python single prediction failed: '.trim($result->errorOutput() ?: $result->output()));
        }

        $decoded = json_decode($result->output(), true);
        if (! is_array($decoded) || ! array_key_exists('predicted_cluster', $decoded)) {
            throw new RuntimeException('Invalid JSON output from python/predict.py.');
        }

        return (int) $decoded['predicted_cluster'];
    }

    /**
     * Execute python/predict_batch.py via Laravel Process facade using stdin.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, int>
     */
    private function invokePythonBatch(array $rows): array
    {
        $scriptPath = rtrim((string) config('merqado.python_dir'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'predict_batch.py';
        $payload = json_encode($rows, JSON_THROW_ON_ERROR);

        $result = Process::timeout((int) config('merqado.python_timeout', 30))
            ->env(['MERQADO_STORAGE_DIR' => (string) config('merqado.storage_dir')])
            ->input($payload)
            ->run([
                (string) config('merqado.python_binary', 'python'),
                $scriptPath,
            ]);

        if (! $result->successful()) {
            throw new RuntimeException('Python batch prediction failed: '.trim($result->errorOutput() ?: $result->output()));
        }

        $decoded = json_decode($result->output(), true);
        if (! is_array($decoded) || ! isset($decoded['predictions']) || ! is_array($decoded['predictions'])) {
            throw new RuntimeException('Invalid JSON output from python/predict_batch.py.');
        }

        return array_map(
            static fn (array $item): int => (int) ($item['predicted_cluster'] ?? -1),
            $decoded['predictions']
        );
    }

    /**
     * Deterministic PHP fallback predictor calibrated to dbscan_results.json cluster centroids
     * in log1p-transformed feature space, with outlier detection for Noise (-1).
     *
     * @param array{
     *     customer_ref: string|null,
     *     total_views: int,
     *     purchase_freq: int,
     *     total_spend: float,
     *     avg_item_price: float,
     *     category_diversity: int
     * } $row
     */
    private function predictHeuristic(array $row): int
    {
        if (
            $row['total_spend'] >= 7500.0
            || $row['purchase_freq'] >= 18
            || $row['total_views'] >= 280
            || $row['avg_item_price'] >= 1500.0
            || $row['category_diversity'] >= 8
        ) {
            return -1;
        }

        $summaries = $this->dataService->getClusterSummaries();
        $inputVector = $this->toFeatureVector($row);

        // Approximate standard deviations across the log1p + diversity feature space.
        $scales = [0.75, 0.58, 1.15, 0.65, 1.65];

        $bestCluster = 0;
        $bestDistance = INF;

        foreach ($summaries as $summary) {
            $clusterId = (int) $summary['cluster_id'];
            if ($clusterId < 0) {
                continue;
            }

            $centroidVector = $this->toFeatureVector([
                'total_views' => (float) $summary['avg_views'],
                'purchase_freq' => (float) $summary['avg_purchase_freq'],
                'total_spend' => (float) $summary['avg_total_spend'],
                'avg_item_price' => (float) $summary['avg_item_price'],
                'category_diversity' => (float) $summary['avg_category_diversity'],
            ]);

            $squaredDistance = 0.0;
            foreach ($inputVector as $idx => $value) {
                $diff = ($value - $centroidVector[$idx]) / $scales[$idx];
                $squaredDistance += $diff * $diff;
            }

            $distance = sqrt($squaredDistance);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestCluster = $clusterId;
            }
        }

        if ($bestDistance > 2.65) {
            return -1;
        }

        return $bestCluster;
    }

    /**
     * Convert raw features to the Colab-aligned log1p + untransformed diversity vector.
     *
     * @param  array<string, int|float|string|null>  $row
     * @return array<int, float>
     */
    private function toFeatureVector(array $row): array
    {
        return [
            log1p(max(0.0, (float) $row['total_views'])),
            log1p(max(0.0, (float) $row['purchase_freq'])),
            log1p(max(0.0, (float) $row['total_spend'])),
            log1p(max(0.0, (float) $row['avg_item_price'])),
            (float) $row['category_diversity'],
        ];
    }

    /**
     * Normalize incoming customer feature inputs.
     *
     * @param  array<string, mixed>  $row
     * @return array{
     *     customer_ref: string|null,
     *     total_views: int,
     *     purchase_freq: int,
     *     total_spend: float,
     *     avg_item_price: float,
     *     category_diversity: int
     * }
     */
    private function normalizeRow(array $row): array
    {
        $ref = isset($row['customer_ref']) ? trim((string) $row['customer_ref']) : null;

        return [
            'customer_ref' => $ref !== '' ? $ref : null,
            'total_views' => max(0, (int) round((float) $row['total_views'])),
            'purchase_freq' => max(0, (int) round((float) $row['purchase_freq'])),
            'total_spend' => round(max(0.0, (float) $row['total_spend']), 2),
            'avg_item_price' => round(max(0.0, (float) $row['avg_item_price']), 2),
            'category_diversity' => max(1, (int) round((float) $row['category_diversity'])),
        ];
    }

    /**
     * Enrich a predicted cluster ID with segment metadata, comparison metrics, and ECLAT recommendations.
     *
     * @param array{
     *     customer_ref: string|null,
     *     total_views: int,
     *     purchase_freq: int,
     *     total_spend: float,
     *     avg_item_price: float,
     *     category_diversity: int
     * } $row
     * @return array<string, mixed>
     */
    private function enrichPrediction(array $row, int $clusterId, string $engine): array
    {
        $summary = $this->dataService->getClusterSummary($clusterId)
            ?? $this->dataService->getClusterSummary(-1);

        $effectiveClusterId = (int) ($summary['cluster_id'] ?? $clusterId);
        $recommendations = $this->dataService->getRecommendationsForCluster($effectiveClusterId, 5);
        $topCategories = $this->dataService->getTopCategoriesForCluster($effectiveClusterId, 5);
        $topProducts = $this->dataService->getTopProductsForCluster($effectiveClusterId, 5);

        $comparisons = [
            [
                'key' => 'total_views',
                'label' => 'Total Views',
                'customer' => (float) $row['total_views'],
                'segment_avg' => (float) ($summary['avg_views'] ?? 0),
                'format' => 'number',
            ],
            [
                'key' => 'purchase_freq',
                'label' => 'Purchase Frequency',
                'customer' => (float) $row['purchase_freq'],
                'segment_avg' => (float) ($summary['avg_purchase_freq'] ?? 0),
                'format' => 'decimal',
            ],
            [
                'key' => 'total_spend',
                'label' => 'Total Spend',
                'customer' => (float) $row['total_spend'],
                'segment_avg' => (float) ($summary['avg_total_spend'] ?? 0),
                'format' => 'currency',
            ],
            [
                'key' => 'avg_item_price',
                'label' => 'Avg Item Price',
                'customer' => (float) $row['avg_item_price'],
                'segment_avg' => (float) ($summary['avg_item_price'] ?? 0),
                'format' => 'currency',
            ],
            [
                'key' => 'category_diversity',
                'label' => 'Category Diversity',
                'customer' => (float) $row['category_diversity'],
                'segment_avg' => (float) ($summary['avg_category_diversity'] ?? 0),
                'format' => 'decimal',
            ],
        ];

        $comparisons = array_map(static function (array $metric): array {
            $avg = $metric['segment_avg'];
            $deltaPct = $avg > 0 ? round((($metric['customer'] - $avg) / $avg) * 100, 1) : 0.0;
            $metric['delta_pct'] = $deltaPct;

            return $metric;
        }, $comparisons);

        return [
            'input' => $row,
            'predicted_cluster' => $effectiveClusterId,
            'cluster_label' => (string) ($summary['label'] ?? "Segment {$effectiveClusterId}"),
            'business_name' => (string) ($summary['business_name'] ?? 'Unassigned'),
            'description' => (string) ($summary['description'] ?? ''),
            'style' => $this->dataService->getClusterStyle($effectiveClusterId),
            'cluster_averages' => [
                'avg_views' => (float) ($summary['avg_views'] ?? 0),
                'avg_purchase_freq' => (float) ($summary['avg_purchase_freq'] ?? 0),
                'avg_total_spend' => (float) ($summary['avg_total_spend'] ?? 0),
                'avg_item_price' => (float) ($summary['avg_item_price'] ?? 0),
                'avg_category_diversity' => (float) ($summary['avg_category_diversity'] ?? 0),
            ],
            'behavioral_comparison' => $comparisons,
            'recommendations' => $recommendations,
            'top_categories' => $topCategories,
            'top_products' => $topProducts,
            'engine' => $engine,
        ];
    }
}
