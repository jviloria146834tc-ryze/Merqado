<?php

namespace Database\Seeders;

use App\Models\AnalysisMetadata;
use App\Models\PredictionLog;
use Illuminate\Database\Seeder;

class MerqadoSeeder extends Seeder
{
    /**
     * Seed the MERQADO metadata and initial prediction logs.
     */
    public function run(): void
    {
        $dbscanPath = config('merqado.storage_dir').DIRECTORY_SEPARATOR.'dbscan_results.json';
        $dbscan = is_file($dbscanPath)
            ? json_decode((string) file_get_contents($dbscanPath), true)
            : [];

        $metadata = $dbscan['metadata'] ?? [];
        $octMetrics = $dbscan['metrics']['october_training'] ?? [];

        AnalysisMetadata::query()->updateOrCreate(
            ['model_version' => 'dbscan-eclat-v1.0'],
            [
                'training_dataset' => $metadata['training_dataset'] ?? '2019-Oct.csv',
                'validation_dataset' => $metadata['validation_dataset'] ?? '2019-Nov.csv',
                'eps' => (float) ($metadata['eps'] ?? 0.65),
                'min_samples' => (int) ($metadata['min_samples'] ?? 15),
                'total_customers' => (int) ($metadata['total_customers_oct'] ?? 48620),
                'silhouette_score' => (float) ($octMetrics['silhouette_score'] ?? 0.548),
                'synced_at' => now(),
            ]
        );

        if (PredictionLog::query()->count() === 0) {
            $samples = [
                [
                    'input_mode' => 'single',
                    'customer_ref' => 'CUST-1042',
                    'total_views' => 52,
                    'purchase_freq' => 6,
                    'total_spend' => 2740.00,
                    'avg_item_price' => 456.67,
                    'category_diversity' => 2,
                    'predicted_cluster' => 0,
                    'cluster_label' => 'High-Value Tech Loyalists',
                    'recommended_items' => [
                        ['antecedent' => 'electronics.smartphone', 'consequent' => 'electronics.clocks', 'lift' => 4.18, 'confidence' => 0.584],
                        ['antecedent' => 'electronics.smartphone', 'consequent' => 'electronics.audio.headphone', 'lift' => 3.86, 'confidence' => 0.612],
                    ],
                ],
                [
                    'input_mode' => 'single',
                    'customer_ref' => 'CUST-2089',
                    'total_views' => 68,
                    'purchase_freq' => 8,
                    'total_spend' => 1490.00,
                    'avg_item_price' => 186.25,
                    'category_diversity' => 5,
                    'predicted_cluster' => 1,
                    'cluster_label' => 'Frequent Multi-Category Shoppers',
                    'recommended_items' => [
                        ['antecedent' => 'appliances.kitchen.kettle', 'consequent' => 'appliances.kitchen.blender', 'lift' => 3.38, 'confidence' => 0.478],
                        ['antecedent' => 'electronics.smartphone', 'consequent' => 'appliances.kitchen.kettle', 'lift' => 3.24, 'confidence' => 0.442],
                    ],
                ],
                [
                    'input_mode' => 'batch',
                    'customer_ref' => 'BATCH-301',
                    'total_views' => 12,
                    'purchase_freq' => 1,
                    'total_spend' => 94.00,
                    'avg_item_price' => 94.00,
                    'category_diversity' => 1,
                    'predicted_cluster' => 2,
                    'cluster_label' => 'Budget Single-Item Buyers',
                    'recommended_items' => [
                        ['antecedent' => 'computers.peripherals.mouse', 'consequent' => 'computers.peripherals.keyboard', 'lift' => 3.49, 'confidence' => 0.468],
                        ['antecedent' => 'appliances.kitchen.kettle', 'consequent' => 'appliances.kitchen.toaster', 'lift' => 3.16, 'confidence' => 0.415],
                    ],
                ],
                [
                    'input_mode' => 'batch',
                    'customer_ref' => 'BATCH-302',
                    'total_views' => 132,
                    'purchase_freq' => 2,
                    'total_spend' => 410.00,
                    'avg_item_price' => 205.00,
                    'category_diversity' => 4,
                    'predicted_cluster' => 3,
                    'cluster_label' => 'High-Browse Window Shoppers',
                    'recommended_items' => [
                        ['antecedent' => 'computers.notebook', 'consequent' => 'computers.peripherals.mouse', 'lift' => 3.58, 'confidence' => 0.492],
                        ['antecedent' => 'electronics.smartphone', 'consequent' => 'electronics.audio.headphone', 'lift' => 3.31, 'confidence' => 0.448],
                    ],
                ],
                [
                    'input_mode' => 'single',
                    'customer_ref' => 'B2B-9901',
                    'total_views' => 340,
                    'purchase_freq' => 24,
                    'total_spend' => 14800.00,
                    'avg_item_price' => 616.67,
                    'category_diversity' => 8,
                    'predicted_cluster' => -1,
                    'cluster_label' => 'Outliers / Irregular Buyers',
                    'recommended_items' => [
                        ['antecedent' => 'computers.desktop', 'consequent' => 'computers.components.videocards', 'lift' => 3.65, 'confidence' => 0.478],
                        ['antecedent' => 'computers.notebook', 'consequent' => 'computers.peripherals.mouse', 'lift' => 3.42, 'confidence' => 0.512],
                    ],
                ],
            ];

            foreach ($samples as $sample) {
                PredictionLog::query()->create($sample);
            }
        }
    }
}
