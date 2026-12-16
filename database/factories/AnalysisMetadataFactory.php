<?php

namespace Database\Factories;

use App\Models\AnalysisMetadata;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnalysisMetadata>
 */
class AnalysisMetadataFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'model_version' => 'dbscan-eclat-v1.0',
            'training_dataset' => '2019-Oct.csv',
            'validation_dataset' => '2019-Nov.csv',
            'eps' => 0.65,
            'min_samples' => 15,
            'total_customers' => 48620,
            'silhouette_score' => 0.548,
            'synced_at' => now(),
        ];
    }
}
