<?php

namespace App\Console\Commands;

use App\Models\AnalysisMetadata;
use App\Models\PredictionLog;
use App\Services\MerqadoDataService;
use Illuminate\Console\Command;

class SyncMerqadoMetadata extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'merqado:sync
                            {--model-version=dbscan-eclat-v1.0 : Model version label to record}
                            {--clear-logs : Clear all existing prediction logs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync SQLite analysis metadata from storage/app/merqado JSON artifacts';

    /**
     * Execute the console command.
     */
    public function handle(MerqadoDataService $dataService): int
    {
        $metadata = $dataService->getMetadata();
        $metrics = $dataService->getMetrics();
        $eclat = $dataService->getEclatResults();
        $octMetrics = $metrics['october_training'] ?? [];
        $novMetrics = $metrics['november_validation'] ?? [];

        $modelVersion = (string) $this->option('model-version');
        $noisePct = $dataService->normalizePercentage((float) ($octMetrics['noise_ratio'] ?? 0.0));
        $coveragePct = round(max(0.0, 100.0 - $noisePct), 1);

        $record = AnalysisMetadata::query()->updateOrCreate(
            ['model_version' => $modelVersion],
            [
                'training_dataset' => (string) ($metadata['training_dataset'] ?? '2019-Oct.csv'),
                'validation_dataset' => (string) ($metadata['validation_dataset'] ?? '2019-Nov.csv'),
                'eps' => (float) ($metadata['eps'] ?? 0.65),
                'min_samples' => (int) ($metadata['min_samples'] ?? 15),
                'total_customers' => (int) ($metadata['total_customers_oct'] ?? 0),
                'silhouette_score' => (float) ($octMetrics['silhouette_score'] ?? 0.0),
                'synced_at' => now(),
            ]
        );

        $clearedCount = 0;
        if ((bool) $this->option('clear-logs')) {
            $clearedCount = PredictionLog::query()->count();
            PredictionLog::query()->delete();
        }

        $coreClusterCount = count($dataService->getCoreClusterIds());
        $globalRuleCount = count($eclat['global_rules'] ?? []);
        $artifactsStatus = $dataService->hasPythonArtifacts() ? 'Present (.joblib ready)' : 'Missing (PHP fallback active)';

        $this->info('MERQADO metadata synced successfully.');
        $this->table(
            ['Field', 'Value'],
            [
                ['Model Version', $record->model_version],
                ['Training / Validation', "{$record->training_dataset} / {$record->validation_dataset}"],
                ['eps / min_samples', "{$record->eps} / {$record->min_samples}"],
                ['Core Clusters', (string) $coreClusterCount],
                ['Coverage (Non-Noise)', "{$coveragePct}%"],
                ['Silhouette (Oct / Nov)', number_format((float) $record->silhouette_score, 3).' / '.number_format((float) ($novMetrics['silhouette_score'] ?? 0.0), 3)],
                ['ECLAT Global Rules', (string) $globalRuleCount],
                ['Python Artifacts', $artifactsStatus],
            ]
        );

        if ((bool) $this->option('clear-logs')) {
            $this->line("Cleared {$clearedCount} prediction log(s).");
        }

        return self::SUCCESS;
    }
}
