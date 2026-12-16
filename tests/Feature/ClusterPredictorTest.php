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
        $response = $this->followingRedirects()->post(route('predictor.single'), [
            'customer_ref' => 'TEST-TECH-001',
            'total_views' => 48,
            'purchase_freq' => 6,
            'total_spend' => 2640.00,
            'avg_item_price' => 440.00,
            'category_diversity' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertSee('High-Value Tech Loyalists');
        $response->assertSee('Personalized ECLAT Category Recommendations');
        $response->assertSee('TEST-TECH-001');

        $this->assertDatabaseHas('prediction_logs', [
            'input_mode' => 'single',
            'customer_ref' => 'TEST-TECH-001',
            'predicted_cluster' => 0,
            'cluster_label' => 'High-Value Tech Loyalists',
        ]);
    }

    public function test_single_customer_prediction_identifies_extreme_outlier_as_noise(): void
    {
        $response = $this->followingRedirects()->post(route('predictor.single'), [
            'customer_ref' => 'TEST-NOISE-999',
            'total_views' => 420,
            'purchase_freq' => 28,
            'total_spend' => 18500.00,
            'avg_item_price' => 660.71,
            'category_diversity' => 9,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Outliers / Irregular Buyers');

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
        $csvContent = implode("\n", [
            'customer_id,total_views,purchase_freq,total_spend,avg_item_price,category_diversity',
            '=SUM(1+1),52,6,2750.00,458.33,2',
            'UNSEEN-B2,128,2,385.00,192.50,4',
            'UNSEEN-B3,14,1,89.00,89.00,1',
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

    public function test_python_inference_bridge_is_invoked_when_enabled_and_artifacts_exist(): void
    {
        $tempDir = storage_path('framework/testing/merqado_py_'.uniqid());
        mkdir($tempDir, 0777, true);
        copy(storage_path('app/merqado/dbscan_results.json'), $tempDir.DIRECTORY_SEPARATOR.'dbscan_results.json');
        copy(storage_path('app/merqado/eclat_results.json'), $tempDir.DIRECTORY_SEPARATOR.'eclat_results.json');
        file_put_contents($tempDir.DIRECTORY_SEPARATOR.'scaler.joblib', 'dummy-scaler');
        file_put_contents($tempDir.DIRECTORY_SEPARATOR.'cluster_mapper.joblib', 'dummy-mapper');

        try {
            config()->set('merqado.use_python', true);
            config()->set('merqado.storage_dir', $tempDir);

            Process::fake([
                '*' => Process::result(output: json_encode(['predicted_cluster' => 1], JSON_THROW_ON_ERROR)),
            ]);

            $service = app(ClusterPredictorService::class);
            $result = $service->predictSingle([
                'customer_ref' => 'PY-TEST-1',
                'total_views' => 60,
                'purchase_freq' => 7,
                'total_spend' => 1400,
                'avg_item_price' => 200,
                'category_diversity' => 5,
            ]);

            $this->assertSame(1, $result['predicted_cluster']);
            $this->assertSame('python', $result['engine']);
            $this->assertSame('Frequent Multi-Category Shoppers', $result['business_name']);

            Process::assertRan(static fn ($process): bool => is_array($process->command) && str_contains(implode(' ', $process->command), 'predict.py'));
        } finally {
            foreach (['dbscan_results.json', 'eclat_results.json', 'scaler.joblib', 'cluster_mapper.joblib'] as $file) {
                @unlink($tempDir.DIRECTORY_SEPARATOR.$file);
            }
            @rmdir($tempDir);
        }
    }
}
