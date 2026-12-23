<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PredictorController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'overview'])->name('dashboard.overview');
Route::get('/segmentation', [DashboardController::class, 'segmentation'])->name('dashboard.segmentation');
Route::get('/market-basket', [DashboardController::class, 'marketBasket'])->name('dashboard.market-basket');
Route::get('/evaluation', [DashboardController::class, 'evaluation'])->name('dashboard.evaluation');

Route::get('/predictor', [PredictorController::class, 'index'])->name('predictor.index');
Route::post('/predictor/single', [PredictorController::class, 'predictSingle'])->name('predictor.single');
Route::post('/predictor/batch', [PredictorController::class, 'predictBatch'])->name('predictor.batch');
Route::get('/predictor/sample-csv', [PredictorController::class, 'downloadSampleCsv'])->name('predictor.sample-csv');
Route::get('/predictor/export-batch', [PredictorController::class, 'exportBatchCsv'])->name('predictor.export-batch');
Route::delete('/predictor/logs', [PredictorController::class, 'clearLogs'])->name('predictor.clear-logs');
