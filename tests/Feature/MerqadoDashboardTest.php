<?php

namespace Tests\Feature;

use App\Models\AnalysisMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerqadoDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_page_renders_kpis_top_insights_and_sidebar_metrics(): void
    {
        $response = $this->get(route('dashboard.overview'));

        $response->assertStatus(200);
        $response->assertSee('MERQADO Business Intelligence');
        $response->assertSee('Data-Driven Insights: Top Categories &amp; Top Products', false);
        $response->assertSee('Cluster Coverage');
        $response->assertSee('93.6%');
        $response->assertSee('Galaxy A51 128GB');
    }

    public function test_segmentation_page_renders_pca_kdistance_and_cluster_profiles(): void
    {
        $response = $this->get(route('dashboard.segmentation'));

        $response->assertStatus(200);
        $response->assertSee('DBSCAN Customer Segmentation');
        $response->assertSee('2D PCA Cluster Projection');
        $response->assertSee('k-Distance Elbow Graph');
        $response->assertSee('High-Value Tech Loyalists');
        $response->assertSee('Outliers / Irregular Buyers');
    }

    public function test_market_basket_page_renders_rules_and_accepts_segment_query(): void
    {
        $response = $this->get(route('dashboard.market-basket', ['segment' => '0']));

        $response->assertStatus(200);
        $response->assertSee('ECLAT Market Basket');
        $response->assertSee('ECLAT Rule Threshold Controls');
        $response->assertSee('Min Support');
        $response->assertSee('Min Confidence');
        $response->assertSee('Min Lift');
        $response->assertSee('Reset Thresholds');
        $response->assertSee('Association Rules Explorer');
        $response->assertSee('electronics.smartphone');
        $response->assertSee('4.18');
    }

    public function test_evaluation_page_renders_metrics_and_synced_metadata(): void
    {
        AnalysisMetadata::factory()->create([
            'model_version' => 'dbscan-eclat-v1.0',
            'training_dataset' => '2019-Oct.csv',
            'validation_dataset' => '2019-Nov.csv',
        ]);

        $response = $this->get(route('dashboard.evaluation'));

        $response->assertStatus(200);
        $response->assertSee('Model Evaluation &amp; Cross-Month Validation', false);
        $response->assertSee('0.548');
        $response->assertSee('0.612');
        $response->assertSee('18,426.4');
        $response->assertSee('2019-Oct.csv');
        $response->assertSee('2019-Nov.csv');
        $response->assertSee('DBSCAN Parameter Sensitivity');
        $response->assertSee('0.50');
        $response->assertSee('0.65');
        $response->assertSee('0.80');
        $response->assertSee('Optimal (Selected)');
    }

    public function test_predictor_page_renders_single_and_batch_tabs(): void
    {
        $response = $this->get(route('predictor.index'));

        $response->assertStatus(200);
        $response->assertSee('Personalized Recommendation Engine');
        $response->assertSee('Single Customer Input');
        $response->assertSee('Batch CSV Import (Unseen Data)');
        $response->assertSee('Download Sample CSV');
    }
}
