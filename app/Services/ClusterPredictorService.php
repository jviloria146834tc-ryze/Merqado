<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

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
        $engine = 'php_fallback';
        $pythonWarning = null;

        if ($usingPython) {
            try {
                $clusterId = $this->invokePythonSingle($normalized);
                $engine = 'python';
            } catch (Throwable $exception) {
                Log::warning('MERQADO Python inference failed; falling back to PHP heuristic.', [
                    'mode' => 'single',
                    'error' => $exception->getMessage(),
                ]);
                $pythonWarning = $exception->getMessage();
                $clusterId = $this->predictHeuristic($normalized);
            }
        } else {
            $clusterId = $this->predictHeuristic($normalized);
        }

        return $this->enrichPrediction($normalized, $clusterId, $engine, $pythonWarning);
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
        $engine = 'php_fallback';
        $pythonWarning = null;

        if ($usingPython) {
            try {
                $predictedIds = $this->invokePythonBatch($normalizedRows);
                $engine = 'python';
            } catch (Throwable $exception) {
                Log::warning('MERQADO Python inference failed; falling back to PHP heuristic.', [
                    'mode' => 'batch',
                    'error' => $exception->getMessage(),
                ]);
                $pythonWarning = $exception->getMessage();
                $predictedIds = array_map(fn (array $row): int => $this->predictHeuristic($row), $normalizedRows);
            }
        } else {
            $predictedIds = array_map(fn (array $row): int => $this->predictHeuristic($row), $normalizedRows);
        }

        $results = [];

        foreach ($normalizedRows as $index => $row) {
            $clusterId = (int) ($predictedIds[$index] ?? -1);
            $results[] = $this->enrichPrediction($row, $clusterId, $engine, $pythonWarning);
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
                'key' => 'one_time_buyer',
                'label' => 'One-Time Buyer (Seg 0)',
                'hint' => 'Expected: Segment 0 (One-Time Single-Category Buyers)',
                'customer_ref' => 'DEMO-SEG0-01',
                'total_views' => 7,
                'purchase_freq' => 1,
                'total_spend' => 330.00,
                'avg_item_price' => 330.00,
                'category_diversity' => 1,
            ],
            [
                'key' => 'repeat_loyalist',
                'label' => 'Repeat Buyer (Seg 1)',
                'hint' => 'Expected: Segment 1 (Repeat Single-Category Buyers)',
                'customer_ref' => 'DEMO-SEG1-02',
                'total_views' => 11,
                'purchase_freq' => 3,
                'total_spend' => 1135.00,
                'avg_item_price' => 410.00,
                'category_diversity' => 1,
            ],
            [
                'key' => 'multi_category',
                'label' => 'Multi-Category Explorer (Seg 2)',
                'hint' => 'Expected: Segment 2 (Multi-Category Explorers)',
                'customer_ref' => 'DEMO-SEG2-03',
                'total_views' => 14,
                'purchase_freq' => 3,
                'total_spend' => 850.00,
                'avg_item_price' => 300.00,
                'category_diversity' => 2,
            ],
            [
                'key' => 'power_buyer',
                'label' => 'Power Buyer (High Volume)',
                'hint' => 'High-frequency, multi-category shopper profile',
                'customer_ref' => 'DEMO-PWR-04',
                'total_views' => 42,
                'purchase_freq' => 9,
                'total_spend' => 3400.00,
                'avg_item_price' => 377.78,
                'category_diversity' => 4,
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
     * Build a Windows-safe subprocess environment preserving SystemRoot/WINDIR
     * even when Symfony Process strips variables absent from $_SERVER under web SAPIs.
     *
     * @return array<string, string>
     */
    private function buildProcessEnv(): array
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return [];
        }

        $systemRoot = getenv('SystemRoot') ?: getenv('WINDIR') ?: 'C:\\Windows';

        $env = [
            'SystemRoot' => $systemRoot,
            'WINDIR' => getenv('WINDIR') ?: $systemRoot,
            'SYSTEMDRIVE' => getenv('SYSTEMDRIVE') ?: substr($systemRoot, 0, 2),
            'COMSPEC' => getenv('COMSPEC') ?: $systemRoot.'\\system32\\cmd.exe',
            'TEMP' => getenv('TEMP') ?: sys_get_temp_dir(),
            'TMP' => getenv('TMP') ?: sys_get_temp_dir(),
            'PATH' => getenv('PATH') ?: null,
        ];

        return array_filter($env, static fn (?string $value): bool => $value !== null && $value !== '');
    }

    /**
     * Execute python/predict.py via Laravel Process facade.
     *
     * @param  array<string, mixed>  $row
     */
    private function invokePythonSingle(array $row): int
    {
        $scriptPath = rtrim((string) config('merqado.python_dir'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'predict.py';
        $storageDir = (string) config('merqado.storage_dir');
        $payload = json_encode($row, JSON_THROW_ON_ERROR);

        $result = Process::timeout((int) config('merqado.python_timeout', 30))
            ->env($this->buildProcessEnv())
            ->input($payload)
            ->run([
                (string) config('merqado.python_binary', 'python'),
                $scriptPath,
                '--storage-dir',
                $storageDir,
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
        $storageDir = (string) config('merqado.storage_dir');
        $payload = json_encode($rows, JSON_THROW_ON_ERROR);

        $result = Process::timeout((int) config('merqado.python_timeout', 30))
            ->env($this->buildProcessEnv())
            ->input($payload)
            ->run([
                (string) config('merqado.python_binary', 'python'),
                $scriptPath,
                '--storage-dir',
                $storageDir,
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
     * Convert raw features to the Colab-aligned log1p-transformed 5-feature vector.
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
            log1p(max(0.0, (float) $row['category_diversity'])),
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
    private function enrichPrediction(array $row, int $clusterId, string $engine, ?string $pythonWarning = null): array
    {
        $summary = $this->dataService->getClusterSummary($clusterId)
            ?? $this->dataService->getClusterSummary(-1);

        $effectiveClusterId = (int) ($summary['cluster_id'] ?? $clusterId);
        $recommendations = $this->dataService->getRecommendationsForCluster($effectiveClusterId, 5);
        $recommendationSource = $this->dataService->getRecommendationSourceForCluster($effectiveClusterId);
        $topCategories = $this->dataService->getTopCategoriesForCluster($effectiveClusterId, 5);
        $topProducts = array_map(function (array $prod): array {
            $prod['display_name'] = $this->dataService->formatProductDisplayName($prod);

            return $prod;
        }, $this->dataService->getTopProductsForCluster($effectiveClusterId, 5));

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
            'recommendation_source' => $recommendationSource,
            'top_categories' => $topCategories,
            'top_products' => $topProducts,
            'engine' => $engine,
            'python_warning' => $pythonWarning,
        ];
    }
}
