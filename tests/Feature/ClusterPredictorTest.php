<?php

namespace Tests\Feature;

use App\Models\PredictionLog;
use App\Services\ClusterPredictorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ClusterPredictorTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_customer_prediction_logs_to_database_and_shows_recommendations(): void
    {
        config()->set('merqado.use_python', false);

        $response = $this->followingRedirects()->post(route('predictor.single'), [
            'customer_ref' => 'TEST-SEG2-001',
            'total_views' => 14,
            'purchase_freq' => 3,
            'total_spend' => 850.00,
            'avg_item_price' => 300.00,
            'category_diversity' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Multi-Category Explorers');
        $response->assertSee('Personalized ECLAT Category Recommendations');
        $response->assertSee('TEST-SEG2-001');

        $this->assertDatabaseHas('prediction_logs', [
            'input_mode' => 'single',
            'customer_ref' => 'TEST-SEG2-001',
            'predicted_cluster' => 2,
            'cluster_label' => 'Multi-Category Explorers',
        ]);
    }

    public function test_single_customer_prediction_identifies_extreme_outlier_as_noise(): void
    {
        config()->set('merqado.use_python', false);

        $response = $this->followingRedirects()->post(route('predictor.single'), [
            'customer_ref' => 'TEST-NOISE-999',
            'total_views' => 420,
            'purchase_freq' => 28,
            'total_spend' => 18500.00,
            'avg_item_price' => 660.71,
            'category_diversity' => 9,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Power Buyers / Outliers');

        $this->assertDatabaseHas('prediction_logs', [
            'customer_ref' => 'TEST-NOISE-999',
            'predicted_cluster' => -1,
        ]);
    }

    public function test_single_customer_prediction_validates_required_numeric_inputs(): void
    {
        $response = $this->post(route('predictor.single'), [
            'total_views' => -5,
            'purchase_freq' => 'invalid',
            'total_spend' => -10,
            'avg_item_price' => 10,
            'category_diversity' => 0,
        ]);

        $response->assertSessionHasErrors([
            'total_views',
            'purchase_freq',
            'total_spend',
            'category_diversity',
        ]);
        $this->assertSame(0, PredictionLog::query()->count());
    }

    public function test_batch_csv_upload_scores_rows_persists_logs_and_exports_csv(): void
    {
        config()->set('merqado.use_python', false);

        $csvContent = implode("\n", [
            'customer_id,total_views,purchase_freq,total_spend,avg_item_price,category_diversity',
            '=SUM(1+1),7,1,330.00,330.00,1',
            'UNSEEN-B2,11,3,1135.00,410.00,1',
            'UNSEEN-B3,14,3,850.00,300.00,2',
        ]);

        $file = UploadedFile::fake()->createWithContent('unseen_buyers.csv', $csvContent);

        $uploadResponse = $this->followingRedirects()->post(route('predictor.batch'), [
            'csv_file' => $file,
        ]);

        $uploadResponse->assertStatus(200);
        $uploadResponse->assertSee('Processed 3 unseen customers from unseen_buyers.csv.');
        $uploadResponse->assertSee('UNSEEN-B2');
        $uploadResponse->assertSee('UNSEEN-B3');

        $this->assertSame(3, PredictionLog::query()->where('input_mode', 'batch')->count());

        $exportResponse = $this->get(route('predictor.export-batch'));
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $exported = $exportResponse->streamedContent();
        $this->assertStringContainsString("'=SUM(1+1)", $exported);
        $this->assertStringContainsString('UNSEEN-B2', $exported);
    }

    public function test_batch_csv_upload_rejects_missing_required_columns(): void
    {
        $csvContent = "customer_id,total_views\nCUST-1,20\n";
        $file = UploadedFile::fake()->createWithContent('bad_headers.csv', $csvContent);

        $response = $this->post(route('predictor.batch'), [
            'csv_file' => $file,
        ]);

        $response->assertSessionHasErrors(['csv_file']);
        $this->assertSame(0, PredictionLog::query()->count());
    }

    public function test_sample_csv_download_returns_valid_template(): void
    {
        $response = $this->get(route('predictor.sample-csv'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('customer_id,total_views,purchase_freq,total_spend,avg_item_price,category_diversity', $content);
        $this->assertStringContainsString('UNSEEN-1001', $content);
    }

    public function test_real_python_inference_bridge_predicts_single_and_batch(): void
    {
        config()->set('merqado.use_python', true);
        config()->set('merqado.storage_dir', storage_path('app/merqado'));

        $envKeys = ['SystemRoot', 'SYSTEMROOT', 'windir', 'WINDIR'];
        $backupServer = [];
        $backupEnv = [];

        foreach ($envKeys as $key) {
            if (array_key_exists($key, $_SERVER)) {
                $backupServer[$key] = $_SERVER[$key];
                unset($_SERVER[$key]);
            }
            if (array_key_exists($key, $_ENV)) {
                $backupEnv[$key] = $_ENV[$key];
                unset($_ENV[$key]);
            }
        }

        try {
            $service = app(ClusterPredictorService::class);

            $singleSeg0 = $service->predictSingle([
                'customer_ref' => 'REAL-SEG0',
                'total_views' => 7,
                'purchase_freq' => 1,
                'total_spend' => 330,
                'avg_item_price' => 330,
                'category_diversity' => 1,
            ]);

            $this->assertSame('python', $singleSeg0['engine']);
            $this->assertNull($singleSeg0['python_warning']);
            $this->assertSame(0, $singleSeg0['predicted_cluster']);
            $this->assertSame('global_fallback', $singleSeg0['recommendation_source']);

            $batch = $service->predictBatch([
                ['customer_ref' => 'B-0', 'total_views' => 7, 'purchase_freq' => 1, 'total_spend' => 330, 'avg_item_price' => 330, 'category_diversity' => 1],
                ['customer_ref' => 'B-1', 'total_views' => 11, 'purchase_freq' => 3, 'total_spend' => 1135, 'avg_item_price' => 410, 'category_diversity' => 1],
                ['customer_ref' => 'B-2', 'total_views' => 14, 'purchase_freq' => 3, 'total_spend' => 850, 'avg_item_price' => 300, 'category_diversity' => 2],
            ]);

            $this->assertCount(3, $batch);
            $this->assertSame('python', $batch[0]['engine']);
            $this->assertNull($batch[0]['python_warning']);
            $this->assertSame([0, 1, 2], array_column($batch, 'predicted_cluster'));
            $this->assertSame('segment', $batch[2]['recommendation_source']);
        } finally {
            foreach ($backupServer as $key => $value) {
                $_SERVER[$key] = $value;
            }
            foreach ($backupEnv as $key => $value) {
                $_ENV[$key] = $value;
            }
        }
    }

    public function test_python_bridge_failure_falls_back_gracefully_with_warning(): void
    {
        config()->set('merqado.use_python', true);
        config()->set('merqado.storage_dir', storage_path('app/merqado'));

        Process::fake([
            '*' => Process::result(output: '', errorOutput: 'sklearn version mismatch', exitCode: 1),
        ]);

        $service = app(ClusterPredictorService::class);
        $result = $service->predictSingle([
            'customer_ref' => 'PY-FAIL-1',
            'total_views' => 14,
            'purchase_freq' => 3,
            'total_spend' => 850,
            'avg_item_price' => 300,
            'category_diversity' => 2,
        ]);

        $this->assertSame('php_fallback', $result['engine']);
        $this->assertSame(2, $result['predicted_cluster']);
        $this->assertNotNull($result['python_warning']);
        $this->assertStringContainsString('sklearn version mismatch', $result['python_warning']);
    }

    public function test_clear_logs_endpoint_deletes_all_prediction_logs(): void
    {
        PredictionLog::factory()->count(4)->create();

        $response = $this->followingRedirects()->delete(route('predictor.clear-logs'));

        $response->assertStatus(200);
        $response->assertSee('Cleared 4 prediction log(s).');
        $this->assertSame(0, PredictionLog::query()->count());
    }
}
