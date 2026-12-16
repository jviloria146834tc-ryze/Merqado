<?php

namespace Database\Factories;

use App\Models\PredictionLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PredictionLog>
 */
class PredictionLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'input_mode' => 'single',
            'customer_ref' => 'CUST-'.fake()->numerify('####'),
            'total_views' => fake()->numberBetween(10, 150),
            'purchase_freq' => fake()->numberBetween(1, 10),
            'total_spend' => fake()->randomFloat(2, 80, 3200),
            'avg_item_price' => fake()->randomFloat(2, 40, 600),
            'category_diversity' => fake()->numberBetween(1, 6),
            'predicted_cluster' => 0,
            'cluster_label' => 'High-Value Tech Loyalists',
            'recommended_items' => [
                [
                    'antecedent' => 'electronics.smartphone',
                    'consequent' => 'electronics.clocks',
                    'lift' => 4.18,
                    'confidence' => 0.584,
                ],
            ],
        ];
    }

    /**
     * Configure the factory for single prediction mode.
     */
    public function single(): static
    {
        return $this->state(fn (): array => [
            'input_mode' => 'single',
        ]);
    }

    /**
     * Configure the factory for batch CSV import mode.
     */
    public function batch(): static
    {
        return $this->state(fn (): array => [
            'input_mode' => 'batch',
        ]);
    }
}
