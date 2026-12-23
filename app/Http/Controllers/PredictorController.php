<?php

namespace App\Http\Controllers;

use App\Http\Requests\PredictBatchCsvRequest;
use App\Http\Requests\PredictSingleCustomerRequest;
use App\Models\PredictionLog;
use App\Services\ClusterPredictorService;
use App\Services\MerqadoDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PredictorController extends Controller
{
    private const REQUIRED_CSV_COLUMNS = [
        'customer_id',
        'total_views',
        'purchase_freq',
        'total_spend',
        'avg_item_price',
        'category_diversity',
    ];

    private const MAX_BATCH_ROWS = 500;

    public function __construct(
        private readonly ClusterPredictorService $predictor,
        private readonly MerqadoDataService $dataService
    ) {}

    /**
     * Render the Personalized Recommendation Engine page.
     */
    public function index(): View
    {
        $recentLogs = PredictionLog::query()
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(function (PredictionLog $log): array {
                return [
                    'id' => $log->id,
                    'input_mode' => $log->input_mode,
                    'customer_ref' => $log->customer_ref ?? 'Anonymous',
                    'total_views' => $log->total_views,
                    'purchase_freq' => $log->purchase_freq,
                    'total_spend' => $log->total_spend,
                    'avg_item_price' => $log->avg_item_price,
                    'category_diversity' => $log->category_diversity,
                    'predicted_cluster' => $log->predicted_cluster,
                    'cluster_label' => $log->cluster_label,
                    'recommended_items' => $log->recommended_items ?? [],
                    'style' => $this->dataService->getClusterStyle($log->predicted_cluster),
                    'created_at' => $log->created_at?->format('M d, H:i'),
                ];
            });

        return view('dashboard.predictor', [
            'presets' => $this->predictor->getDemoPresets(),
            'singlePrediction' => session('singlePrediction'),
            'batchResults' => session('merqado_last_batch'),
            'activeTab' => session('activeTab', session()->has('merqado_last_batch') && ! session()->has('singlePrediction') ? 'batch' : 'single'),
            'recentLogs' => $recentLogs,
            'usePython' => (bool) config('merqado.use_python', false),
            'pythonArtifactsReady' => $this->dataService->hasPythonArtifacts(),
        ]);
    }

    /**
     * Handle a single unseen customer prediction and log it to SQLite.
     */
    public function predictSingle(PredictSingleCustomerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $prediction = $this->predictor->predictSingle($validated);

        $this->storePredictionLog('single', $prediction);

        $redirect = redirect()
            ->route('predictor.index')
            ->withInput($validated)
            ->with('singlePrediction', $prediction)
            ->with('activeTab', 'single');

        if (! empty($prediction['python_warning'])) {
            $redirect->with('pythonWarning', 'Python inference failed; fell back to PHP heuristic: '.$prediction['python_warning']);
        }

        return $redirect;
    }

    /**
     * Handle an unseen customer CSV upload, run batch prediction, and log rows to SQLite.
     */
    public function predictBatch(PredictBatchCsvRequest $request): RedirectResponse
    {
        $file = $request->file('csv_file');
        $parsedRows = $this->parseCsvFile($file->getRealPath());

        $predictions = $this->predictor->predictBatch($parsedRows);

        DB::transaction(function () use ($predictions): void {
            foreach ($predictions as $prediction) {
                $this->storePredictionLog('batch', $prediction);
            }
        });

        $segmentCounts = [];
        foreach ($predictions as $prediction) {
            $cid = (string) $prediction['predicted_cluster'];
            $segmentCounts[$cid] = ($segmentCounts[$cid] ?? 0) + 1;
        }

        $batchPayload = [
            'filename' => $file->getClientOriginalName(),
            'total_rows' => count($predictions),
            'segment_counts' => $segmentCounts,
            'rows' => array_map(static function (array $prediction): array {
                return [
                    'customer_ref' => $prediction['input']['customer_ref'] ?? 'Unknown',
                    'total_views' => $prediction['input']['total_views'],
                    'purchase_freq' => $prediction['input']['purchase_freq'],
                    'total_spend' => $prediction['input']['total_spend'],
                    'avg_item_price' => $prediction['input']['avg_item_price'],
                    'category_diversity' => $prediction['input']['category_diversity'],
                    'predicted_cluster' => $prediction['predicted_cluster'],
                    'cluster_label' => $prediction['cluster_label'],
                    'business_name' => $prediction['business_name'],
                    'style' => $prediction['style'],
                    'recommendations' => array_slice($prediction['recommendations'], 0, 3),
                    'top_product' => $prediction['top_products'][0] ?? null,
                ];
            }, $predictions),
        ];

        session()->put('merqado_last_batch', $batchPayload);

        $redirect = redirect()
            ->route('predictor.index')
            ->with('activeTab', 'batch')
            ->with('batchSuccess', "Processed {$batchPayload['total_rows']} unseen customers from {$batchPayload['filename']}.");

        $pythonWarning = $predictions[0]['python_warning'] ?? null;
        if (! empty($pythonWarning)) {
            $redirect->with('pythonWarning', 'Python batch inference failed; fell back to PHP heuristic: '.$pythonWarning);
        }

        return $redirect;
    }

    /**
     * Delete all persisted prediction logs from SQLite.
     */
    public function clearLogs(): RedirectResponse
    {
        $deletedCount = PredictionLog::query()->count();
        PredictionLog::query()->delete();

        return redirect()
            ->route('predictor.index')
            ->with('logsCleared', "Cleared {$deletedCount} prediction log(s).");
    }

    /**
     * Stream a ready-to-use sample CSV template for unseen customer batch testing.
     */
    public function downloadSampleCsv(): StreamedResponse
    {
        $rows = [
            ['customer_id', 'total_views', 'purchase_freq', 'total_spend', 'avg_item_price', 'category_diversity'],
            ['UNSEEN-1001', '7', '1', '330.00', '330.00', '1'],
            ['UNSEEN-1002', '11', '3', '1135.00', '410.00', '1'],
            ['UNSEEN-1003', '14', '3', '850.00', '300.00', '2'],
            ['UNSEEN-1004', '5', '1', '180.00', '180.00', '1'],
            ['UNSEEN-1005', '18', '4', '1650.00', '412.50', '1'],
            ['UNSEEN-1006', '24', '5', '1420.00', '284.00', '3'],
        ];

        return response()->streamDownload(static function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 'merqado_sample_customers.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Stream the latest batch prediction results as a downloadable CSV.
     */
    public function exportBatchCsv(): StreamedResponse|RedirectResponse
    {
        $batch = session('merqado_last_batch');
        if (! is_array($batch) || empty($batch['rows'])) {
            return redirect()
                ->route('predictor.index')
                ->with('activeTab', 'batch');
        }

        return response()->streamDownload(function () use ($batch): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'customer_id',
                'total_views',
                'purchase_freq',
                'total_spend',
                'avg_item_price',
                'category_diversity',
                'predicted_cluster',
                'segment_name',
                'top_recommendations',
                'top_product',
            ]);

            foreach ($batch['rows'] as $row) {
                $recText = implode(' | ', array_map(
                    static fn (array $rule): string => "{$rule['antecedent_label']} -> {$rule['consequent_label']} (Lift {$rule['lift']})",
                    $row['recommendations'] ?? []
                ));
                $topProduct = isset($row['top_product']['display_name'])
                    ? (string) $row['top_product']['display_name']
                    : (isset($row['top_product']['product_name'])
                        ? "{$row['top_product']['brand']} {$row['top_product']['product_name']}"
                        : '');

                fputcsv($handle, [
                    $this->sanitizeCsvCell((string) $row['customer_ref']),
                    $row['total_views'],
                    $row['purchase_freq'],
                    $row['total_spend'],
                    $row['avg_item_price'],
                    $row['category_diversity'],
                    $row['predicted_cluster'],
                    $this->sanitizeCsvCell((string) $row['business_name']),
                    $this->sanitizeCsvCell($recText),
                    $this->sanitizeCsvCell($topProduct),
                ]);
            }

            fclose($handle);
        }, 'merqado_batch_predictions.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Persist a prediction record into prediction_logs.
     *
     * @param  array<string, mixed>  $prediction
     */
    private function storePredictionLog(string $inputMode, array $prediction): void
    {
        $input = $prediction['input'];
        $storedRecs = array_map(static function (array $rule): array {
            return [
                'antecedent' => $rule['antecedent'],
                'consequent' => $rule['consequent'],
                'lift' => $rule['lift'],
                'confidence' => $rule['confidence'],
            ];
        }, array_slice($prediction['recommendations'] ?? [], 0, 3));

        PredictionLog::query()->create([
            'input_mode' => $inputMode,
            'customer_ref' => $input['customer_ref'] ?? null,
            'total_views' => $input['total_views'],
            'purchase_freq' => $input['purchase_freq'],
            'total_spend' => $input['total_spend'],
            'avg_item_price' => $input['avg_item_price'],
            'category_diversity' => $input['category_diversity'],
            'predicted_cluster' => $prediction['predicted_cluster'],
            'cluster_label' => $prediction['business_name'],
            'recommended_items' => $storedRecs,
        ]);
    }

    /**
     * Parse and validate an uploaded unseen-customer CSV file.
     *
     * @return array<int, array<string, mixed>>
     */
    private function parseCsvFile(string|false $path): array
    {
        if ($path === false || ! is_file($path)) {
            throw ValidationException::withMessages([
                'csv_file' => 'Unable to read the uploaded CSV file.',
            ]);
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'csv_file' => 'Unable to open the uploaded CSV file.',
            ]);
        }

        try {
            $rawHeaders = fgetcsv($handle);
            if ($rawHeaders === false || $rawHeaders === [null]) {
                throw ValidationException::withMessages([
                    'csv_file' => 'The uploaded CSV file is empty.',
                ]);
            }

            // Strip UTF-8 BOM from first header cell if present.
            $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeaders[0]) ?? (string) $rawHeaders[0];
            $headers = array_map(static fn ($col): string => strtolower(trim((string) $col)), $rawHeaders);

            $missing = array_diff(self::REQUIRED_CSV_COLUMNS, $headers);
            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'csv_file' => 'Missing required CSV columns: '.implode(', ', $missing).'.',
                ]);
            }

            $columnIndexes = array_flip($headers);
            $rows = [];
            $lineNumber = 1;

            while (($record = fgetcsv($handle)) !== false) {
                $lineNumber++;
                if ($record === [null] || count(array_filter($record, static fn ($v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                if (count($rows) >= self::MAX_BATCH_ROWS) {
                    throw ValidationException::withMessages([
                        'csv_file' => 'Batch upload is limited to '.self::MAX_BATCH_ROWS.' rows per file.',
                    ]);
                }

                $customerId = trim((string) ($record[$columnIndexes['customer_id']] ?? ''));
                $views = $record[$columnIndexes['total_views']] ?? null;
                $freq = $record[$columnIndexes['purchase_freq']] ?? null;
                $spend = $record[$columnIndexes['total_spend']] ?? null;
                $price = $record[$columnIndexes['avg_item_price']] ?? null;
                $diversity = $record[$columnIndexes['category_diversity']] ?? null;

                foreach (['total_views' => $views, 'purchase_freq' => $freq, 'total_spend' => $spend, 'avg_item_price' => $price, 'category_diversity' => $diversity] as $col => $val) {
                    if ($val === null || ! is_numeric(trim((string) $val)) || (float) $val < 0) {
                        throw ValidationException::withMessages([
                            'csv_file' => "Invalid non-negative numeric value for '{$col}' on CSV line {$lineNumber}.",
                        ]);
                    }
                }

                if ((int) round((float) $diversity) < 1) {
                    throw ValidationException::withMessages([
                        'csv_file' => "Column 'category_diversity' must be at least 1 on CSV line {$lineNumber}.",
                    ]);
                }

                $rows[] = [
                    'customer_ref' => $customerId !== '' ? $customerId : "ROW-{$lineNumber}",
                    'total_views' => (int) round((float) $views),
                    'purchase_freq' => (int) round((float) $freq),
                    'total_spend' => (float) $spend,
                    'avg_item_price' => (float) $price,
                    'category_diversity' => (int) round((float) $diversity),
                ];
            }

            if ($rows === []) {
                throw ValidationException::withMessages([
                    'csv_file' => 'The uploaded CSV contains headers but no customer data rows.',
                ]);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Neutralize spreadsheet formula injection characters on exported text cells.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        if (str_starts_with($value, '-') && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value;
    }
}
