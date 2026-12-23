<?php

namespace Tests\Feature;

use App\Models\AnalysisMetadata;
use App\Models\PredictionLog;
use App\Services\MerqadoDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerqadoDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_cluster_style_handles_extended_and_wrapped_cluster_ids(): void
    {
        $service = app(MerqadoDataService::class);

        $style4 = $service->getClusterStyle(4);
        $style5 = $service->getClusterStyle(5);
        $style8 = $service->getClusterStyle(8);
        $styleNoise = $service->getClusterStyle(-1);

        $this->assertNotSame($style4['hex'], $styleNoise['hex']);
        $this->assertNotSame($style5['hex'], $style4['hex']);
        $this->assertSame($service->getClusterStyle(0)['hex'], $style8['hex']);
        $this->assertSame($styleNoise['hex'], $service->getClusterStyle(-5)['hex']);
    }

    public function test_merqado_sync_command_updates_metadata_and_optionally_clears_logs(): void
    {
        PredictionLog::factory()->count(3)->create();

        $this->artisan('merqado:sync', [
            '--model-version' => 'colab-v2.0',
            '--clear-logs' => true,
        ])->assertSuccessful();

        $this->assertDatabaseHas('analysis_metadata', [
            'model_version' => 'colab-v2.0',
            'eps' => 0.95,
            'min_samples' => 150,
            'total_customers' => 65163,
        ]);
        $this->assertSame(0, PredictionLog::query()->count());
    }

    public function test_overview_page_renders_kpis_top_insights_and_sidebar_metrics(): void
    {
        $response = $this->get(route('dashboard.overview'));

        $response->assertStatus(200);
        $response->assertSee('MERQADO Business Intelligence');
        $response->assertSee('Data-Driven Insights: Top Categories &amp; Top Products', false);
        $response->assertSee('Non-Noise Coverage');
        $response->assertDontSee('Model Reliability');
        $response->assertSee('65,163');
        $response->assertSee('97.9%');
        $response->assertSee('Samsung Smartphone (#1004856)');
    }

    public function test_segmentation_page_renders_pca_kdistance_and_cluster_profiles(): void
    {
        $response = $this->get(route('dashboard.segmentation'));

        $response->assertStatus(200);
        $response->assertSee('DBSCAN Customer Segmentation');
        $response->assertSee('2D PCA Cluster Projection');
        $response->assertSee('k-Distance Elbow Graph');
        $response->assertSee('One-Time Single-Category Buyers');
        $response->assertSee('Repeat Single-Category Buyers');
        $response->assertSee('Multi-Category Explorers');
        $response->assertSee('Power Buyers / Outliers');
    }

    public function test_market_basket_page_renders_rules_and_accepts_segment_query(): void
    {
        $response = $this->get(route('dashboard.market-basket', ['segment' => '2']));

        $response->assertStatus(200);
        $response->assertSee('ECLAT Market Basket');
        $response->assertSee('ECLAT Rule Threshold Controls');
        $response->assertSee('Min Support');
        $response->assertSee('Min Confidence');
        $response->assertSee('Min Lift');
        $response->assertSee('Reset Thresholds');
        $response->assertSee('Association Rules Explorer');
        $response->assertSee('construction.tools.welding');
        $response->assertSee('Outliers / Noise');
    }

    public function test_evaluation_page_renders_metrics_and_synced_metadata(): void
    {
        AnalysisMetadata::factory()->create([
            'model_version' => 'colab-v1.0',
            'training_dataset' => '2019-Oct.csv (8 chunks / 8M raw events)',
            'validation_dataset' => '2019-Nov.csv (8 chunks / 8M raw events)',
        ]);

        $response = $this->get(route('dashboard.evaluation'));

        $response->assertStatus(200);
        $response->assertSee('Model Evaluation &amp; Cross-Month Validation', false);
        $response->assertSee('0.308');
        $response->assertSee('1.263');
        $response->assertSee('15,914.7');
        $response->assertSee('97.9% non-noise coverage');
        $response->assertSee('log1p (all 5 features) + StandardScaler');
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
