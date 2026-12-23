<?php

namespace App\Services;

use RuntimeException;

class MerqadoDataService
{
    /** @var array<string, mixed>|null */
    private ?array $dbscanCache = null;

    /** @var array<string, mixed>|null */
    private ?array $eclatCache = null;

    /**
     * Consistent color palette and Tailwind utility tokens per DBSCAN cluster.
     *
     * @var array<int, array{
     *     hex: string,
     *     soft_bg: string,
     *     badge_class: string,
     *     dot_class: string,
     *     border_class: string,
     *     text_class: string,
     *     bar_class: string
     * }>
     */
    private const CLUSTER_PALETTE = [
        0 => [
            'hex' => '#4F46E5',
            'soft_bg' => 'rgba(79, 70, 229, 0.12)',
            'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'dot_class' => 'bg-indigo-600',
            'border_class' => 'border-t-indigo-600',
            'text_class' => 'text-indigo-700',
            'bar_class' => 'bg-indigo-600',
        ],
        1 => [
            'hex' => '#10B981',
            'soft_bg' => 'rgba(16, 185, 129, 0.12)',
            'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'dot_class' => 'bg-emerald-500',
            'border_class' => 'border-t-emerald-500',
            'text_class' => 'text-emerald-700',
            'bar_class' => 'bg-emerald-500',
        ],
        2 => [
            'hex' => '#F59E0B',
            'soft_bg' => 'rgba(245, 158, 11, 0.14)',
            'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
            'dot_class' => 'bg-amber-500',
            'border_class' => 'border-t-amber-500',
            'text_class' => 'text-amber-700',
            'bar_class' => 'bg-amber-500',
        ],
        3 => [
            'hex' => '#F43F5E',
            'soft_bg' => 'rgba(244, 63, 94, 0.12)',
            'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
            'dot_class' => 'bg-rose-500',
            'border_class' => 'border-t-rose-500',
            'text_class' => 'text-rose-700',
            'bar_class' => 'bg-rose-500',
        ],
        4 => [
            'hex' => '#06B6D4',
            'soft_bg' => 'rgba(6, 182, 212, 0.12)',
            'badge_class' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            'dot_class' => 'bg-cyan-500',
            'border_class' => 'border-t-cyan-500',
            'text_class' => 'text-cyan-700',
            'bar_class' => 'bg-cyan-500',
        ],
        5 => [
            'hex' => '#8B5CF6',
            'soft_bg' => 'rgba(139, 92, 246, 0.12)',
            'badge_class' => 'bg-violet-50 text-violet-700 border-violet-200',
            'dot_class' => 'bg-violet-500',
            'border_class' => 'border-t-violet-500',
            'text_class' => 'text-violet-700',
            'bar_class' => 'bg-violet-500',
        ],
        6 => [
            'hex' => '#F97316',
            'soft_bg' => 'rgba(249, 115, 22, 0.12)',
            'badge_class' => 'bg-orange-50 text-orange-700 border-orange-200',
            'dot_class' => 'bg-orange-500',
            'border_class' => 'border-t-orange-500',
            'text_class' => 'text-orange-700',
            'bar_class' => 'bg-orange-500',
        ],
        7 => [
            'hex' => '#14B8A6',
            'soft_bg' => 'rgba(20, 184, 166, 0.12)',
            'badge_class' => 'bg-teal-50 text-teal-700 border-teal-200',
            'dot_class' => 'bg-teal-500',
            'border_class' => 'border-t-teal-500',
            'text_class' => 'text-teal-700',
            'bar_class' => 'bg-teal-500',
        ],
        -1 => [
            'hex' => '#94A3B8',
            'soft_bg' => 'rgba(148, 163, 184, 0.16)',
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
            'dot_class' => 'bg-slate-400',
            'border_class' => 'border-t-slate-400',
            'text_class' => 'text-slate-600',
            'bar_class' => 'bg-slate-400',
        ],
    ];

    /**
     * Load and memoize dbscan_results.json.
     *
     * @return array<string, mixed>
     */
    public function getDbscanResults(): array
    {
        if ($this->dbscanCache === null) {
            $this->dbscanCache = $this->readJsonFile('dbscan_results.json');
        }

        return $this->dbscanCache;
    }

    /**
     * Load and memoize eclat_results.json.
     *
     * @return array<string, mixed>
     */
    public function getEclatResults(): array
    {
        if ($this->eclatCache === null) {
            $this->eclatCache = $this->readJsonFile('eclat_results.json');
        }

        return $this->eclatCache;
    }

    /**
     * Return DBSCAN metadata block.
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->getDbscanResults()['metadata'] ?? [];
    }

    /**
     * Return October training and November validation metrics.
     *
     * @return array<string, mixed>
     */
    public function getMetrics(): array
    {
        return $this->getDbscanResults()['metrics'] ?? [];
    }

    /**
     * Return pre-computed DBSCAN parameter sensitivity runs if exported.
     *
     * @return array<int, array{
     *     eps: float,
     *     min_samples: int,
     *     status: string,
     *     num_clusters: int,
     *     silhouette_score: float,
     *     davies_bouldin_index: float,
     *     calinski_harabasz_index: float,
     *     noise_ratio: float,
     *     is_selected: bool,
     *     summary: string
     * }>
     */
    public function getParameterSensitivity(): array
    {
        return $this->getDbscanResults()['parameter_sensitivity'] ?? [];
    }

    /**
     * Return all cluster summaries enriched with consistent style metadata.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getClusterSummaries(): array
    {
        $summaries = $this->getDbscanResults()['cluster_summaries'] ?? [];

        $enriched = array_map(function (array $summary): array {
            $clusterId = (int) ($summary['cluster_id'] ?? -1);
            $summary['style'] = $this->getClusterStyle($clusterId);

            return $summary;
        }, $summaries);

        // Ensure core clusters (0, 1, 2, ...) appear in order before Noise (-1).
        usort($enriched, static function (array $a, array $b): int {
            $aId = (int) ($a['cluster_id'] ?? -1);
            $bId = (int) ($b['cluster_id'] ?? -1);
            $aIsNoise = $aId < 0 ? 1 : 0;
            $bIsNoise = $bId < 0 ? 1 : 0;

            if ($aIsNoise !== $bIsNoise) {
                return $aIsNoise <=> $bIsNoise;
            }

            return $aId <=> $bId;
        });

        return $enriched;
    }

    /**
     * Return a single cluster summary enriched with style metadata.
     *
     * @return array<string, mixed>|null
     */
    public function getClusterSummary(int $clusterId): ?array
    {
        foreach ($this->getClusterSummaries() as $summary) {
            if ((int) ($summary['cluster_id'] ?? -99) === $clusterId) {
                return $summary;
            }
        }

        return null;
    }

    /**
     * Return consistent visual tokens for a cluster ID.
     *
     * @return array{
     *     hex: string,
     *     soft_bg: string,
     *     badge_class: string,
     *     dot_class: string,
     *     border_class: string,
     *     text_class: string,
     *     bar_class: string
     * }
     */
    public function getClusterStyle(int $clusterId): array
    {
        if ($clusterId < 0) {
            return self::CLUSTER_PALETTE[-1];
        }

        return self::CLUSTER_PALETTE[$clusterId] ?? self::CLUSTER_PALETTE[$clusterId % 8];
    }

    /**
     * Return sorted non-noise core cluster IDs derived from cluster_summaries or eclat cluster_rules.
     *
     * @return array<int, int>
     */
    public function getCoreClusterIds(): array
    {
        $ids = [];
        foreach ($this->getDbscanResults()['cluster_summaries'] ?? [] as $summary) {
            $cid = (int) ($summary['cluster_id'] ?? -1);
            if ($cid >= 0) {
                $ids[] = $cid;
            }
        }

        if ($ids === []) {
            foreach (array_keys($this->getEclatResults()['cluster_rules'] ?? []) as $key) {
                if (is_numeric($key) && (int) $key >= 0) {
                    $ids[] = (int) $key;
                }
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }

    /**
     * Return the full cluster color palette keyed by cluster ID, including any IDs present in data.
     *
     * @return array<int, array<string, string>>
     */
    public function getClusterPalette(): array
    {
        $palette = self::CLUSTER_PALETTE;

        foreach ($this->getCoreClusterIds() as $clusterId) {
            if (! array_key_exists($clusterId, $palette)) {
                $palette[$clusterId] = $this->getClusterStyle($clusterId);
            }
        }

        return $palette;
    }

    /**
     * Return compact evaluation KPIs for the persistent sidebar widget.
     *
     * @return array{
     *     coverage_pct: float,
     *     noise_pct: float,
     *     oct_silhouette: float,
     *     nov_silhouette: float,
     *     silhouette_delta: float,
     *     training_dataset: string,
     *     validation_dataset: string,
     *     num_clusters: int,
     *     python_ready: bool,
     *     use_python: bool
     * }
     */
    public function getSidebarEvaluationMetrics(): array
    {
        $metadata = $this->getMetadata();
        $metrics = $this->getMetrics();
        $oct = $metrics['october_training'] ?? [];
        $nov = $metrics['november_validation'] ?? [];

        $noisePct = $this->normalizePercentage((float) ($oct['noise_ratio'] ?? 0.0));
        $coveragePct = round(max(0.0, 100.0 - $noisePct), 1);
        $octSilhouette = round((float) ($oct['silhouette_score'] ?? 0.0), 3);
        $novSilhouette = round((float) ($nov['silhouette_score'] ?? 0.0), 3);

        return [
            'coverage_pct' => $coveragePct,
            'noise_pct' => $noisePct,
            'oct_silhouette' => $octSilhouette,
            'nov_silhouette' => $novSilhouette,
            'silhouette_delta' => round($novSilhouette - $octSilhouette, 3),
            'training_dataset' => (string) ($metadata['training_dataset'] ?? '2019-Oct.csv'),
            'validation_dataset' => (string) ($metadata['validation_dataset'] ?? '2019-Nov.csv'),
            'num_clusters' => (int) ($metadata['num_clusters'] ?? 4),
            'python_ready' => $this->hasPythonArtifacts(),
            'use_python' => (bool) config('merqado.use_python', false),
        ];
    }

    /**
     * Return the top 4 KPI values for the Overview page.
     *
     * @return array{
     *     total_buyers_oct: int,
     *     total_buyers_nov: int,
     *     active_segments: int,
     *     non_noise_coverage_pct: float,
     *     noise_ratio_pct: float,
     *     strongest_lift: float,
     *     strongest_rule_label: string
     * }
     */
    public function getOverviewKpis(): array
    {
        $metadata = $this->getMetadata();
        $oct = $this->getMetrics()['october_training'] ?? [];
        $noisePct = $this->normalizePercentage((float) ($oct['noise_ratio'] ?? 0.0));

        $allRules = $this->getEclatResults()['global_rules'] ?? [];
        foreach ($this->getEclatResults()['cluster_rules'] ?? [] as $clusterRules) {
            $allRules = array_merge($allRules, $clusterRules);
        }

        $strongestRule = null;
        foreach ($allRules as $rule) {
            if ($strongestRule === null || (float) $rule['lift'] > (float) $strongestRule['lift']) {
                $strongestRule = $rule;
            }
        }

        $strongestLabel = $strongestRule !== null
            ? $this->formatCategoryName((string) $strongestRule['antecedent']).' -> '.$this->formatCategoryName((string) $strongestRule['consequent'])
            : 'N/A';

        return [
            'total_buyers_oct' => (int) ($metadata['total_customers_oct'] ?? 0),
            'total_buyers_nov' => (int) ($metadata['total_customers_nov'] ?? 0),
            'active_segments' => (int) ($metadata['num_clusters'] ?? 4),
            'non_noise_coverage_pct' => round(100.0 - $noisePct, 1),
            'noise_ratio_pct' => $noisePct,
            'strongest_lift' => round((float) ($strongestRule['lift'] ?? 0.0), 2),
            'strongest_rule_label' => $strongestLabel,
        ];
    }

    /**
     * Return global and per-cluster top category/product insights.
     *
     * @return array<string, mixed>
     */
    public function getTopInsights(): array
    {
        return $this->getDbscanResults()['top_insights'] ?? [];
    }

    /**
     * Return top categories for a given cluster ID.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTopCategoriesForCluster(int $clusterId, int $limit = 5): array
    {
        $insights = $this->getTopInsights();
        $perCluster = $insights['per_cluster_top_categories'] ?? [];
        $items = $perCluster[(string) $clusterId] ?? ($insights['global_top_categories'] ?? []);

        return array_slice($items, 0, $limit);
    }

    /**
     * Return top products for a given cluster ID.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTopProductsForCluster(int $clusterId, int $limit = 5): array
    {
        $insights = $this->getTopInsights();
        $perCluster = $insights['per_cluster_top_products'] ?? [];
        $items = $perCluster[(string) $clusterId] ?? ($insights['global_top_products'] ?? []);

        return array_slice($items, 0, $limit);
    }

    /**
     * Return ECLAT association rules for a scope ('global' or cluster ID string).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRulesForScope(string $scope = 'global'): array
    {
        $eclat = $this->getEclatResults();

        if ($scope === 'global') {
            $rules = $eclat['global_rules'] ?? [];
        } else {
            $rules = $eclat['cluster_rules'][$scope] ?? [];
        }

        return array_map(function (array $rule): array {
            $rule['antecedent_label'] = $this->formatCategoryName((string) $rule['antecedent']);
            $rule['consequent_label'] = $this->formatCategoryName((string) $rule['consequent']);

            return $rule;
        }, $rules);
    }

    /**
     * Return selectable scopes for the Market Basket explorer (core clusters + Noise if it has rules).
     *
     * @return array<int, array{
     *     scope: string,
     *     cluster_id: int|null,
     *     label: string,
     *     business_name: string,
     *     rule_count: int,
     *     style: array<string, string>|null
     * }>
     */
    public function getMarketBasketScopes(): array
    {
        $eclat = $this->getEclatResults();
        $clusterRules = $eclat['cluster_rules'] ?? [];

        $scopes = [
            [
                'scope' => 'global',
                'cluster_id' => null,
                'label' => 'Global (All)',
                'business_name' => 'Global (All Buyers)',
                'rule_count' => count($eclat['global_rules'] ?? []),
                'style' => null,
            ],
        ];

        foreach ($this->getClusterSummaries() as $summary) {
            $cid = (int) ($summary['cluster_id'] ?? -1);
            $key = (string) $cid;
            $count = count($clusterRules[$key] ?? []);

            if ($cid < 0 && $count === 0) {
                continue;
            }

            $scopes[] = [
                'scope' => $key,
                'cluster_id' => $cid,
                'label' => (string) ($summary['label'] ?? "Segment {$cid}"),
                'business_name' => (string) ($summary['business_name'] ?? "Segment {$cid}"),
                'rule_count' => $count,
                'style' => $summary['style'],
            ];
        }

        return $scopes;
    }

    /**
     * Return top ECLAT recommendations for a predicted cluster ID.
     * Uses segment-specific rules when available (including -1), falling back to global rules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecommendationsForCluster(int $clusterId, int $limit = 5): array
    {
        $rules = $this->getRulesForScope((string) $clusterId);

        if ($rules === []) {
            $rules = $this->getRulesForScope('global');
        }

        usort($rules, static fn (array $a, array $b): int => (float) $b['lift'] <=> (float) $a['lift']);

        return array_slice($rules, 0, $limit);
    }

    /**
     * Return whether recommendations for a cluster come from segment rules or global fallback.
     */
    public function getRecommendationSourceForCluster(int $clusterId): string
    {
        $rules = $this->getRulesForScope((string) $clusterId);

        return $rules !== [] ? 'segment' : 'global_fallback';
    }

    /**
     * Normalize a ratio/percentage field that may be exported as either 0..1 (e.g. 0.064) or 0..100 (e.g. 2.08).
     */
    public function normalizePercentage(float $raw): float
    {
        if ($raw > 0 && $raw <= 1.0) {
            return round($raw * 100, 2);
        }

        return round(max(0.0, $raw), 2);
    }

    /**
     * Format a product display name without duplicating the brand prefix.
     *
     * @param  array<string, mixed>  $product
     */
    public function formatProductDisplayName(array $product): string
    {
        $name = trim((string) ($product['product_name'] ?? ''));
        $brand = trim((string) ($product['brand'] ?? ''));

        if ($brand === '' || stripos($name, $brand) === 0) {
            return $name;
        }

        return ucwords($brand).' '.$name;
    }

    /**
     * Format a dotted Kaggle category name into a readable label.
     */
    public function formatCategoryName(string $rawCategory): string
    {
        $parts = array_filter(explode('.', $rawCategory));

        return implode(' / ', array_map(static fn (string $part): string => ucwords(str_replace('_', ' ', $part)), $parts));
    }

    /**
     * Determine whether real Python .joblib artifacts are present on disk.
     */
    public function hasPythonArtifacts(): bool
    {
        $dir = rtrim((string) config('merqado.storage_dir'), DIRECTORY_SEPARATOR);

        return is_file($dir.DIRECTORY_SEPARATOR.'scaler.joblib')
            && is_file($dir.DIRECTORY_SEPARATOR.'cluster_mapper.joblib');
    }

    /**
     * Read and decode a JSON artifact from storage/app/merqado/.
     *
     * @return array<string, mixed>
     */
    private function readJsonFile(string $filename): array
    {
        $path = rtrim((string) config('merqado.storage_dir'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;

        if (! is_file($path)) {
            throw new RuntimeException("Required MERQADO dataset file not found: {$path}");
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            throw new RuntimeException("Invalid JSON structure in MERQADO dataset file: {$path}");
        }

        return $decoded;
    }
}
