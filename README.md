# MERQADO — Business Intelligence Dashboard

A Laravel-based Business Intelligence (BI) dashboard for **Customer Segmentation (DBSCAN)** and **Market Basket Analysis (ECLAT)**, designed for administrators and analysts to inspect buyer cohorts, explore association rules, validate cross-month stability, and score unseen customer data.

## Tech Stack

- **Backend:** Laravel 13 (PHP 8.5), SQLite
- **Frontend:** Blade, Tailwind CSS v4, Alpine.js, Chart.js
- **ML Serving Bridge:** Python (`numpy`, `joblib`, `scikit-learn`) via `Illuminate\Support\Facades\Process` (with deterministic PHP fallback when disabled or unavailable)

## Quick Start

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## Dashboard Pages

| Route | Page | Purpose |
| --- | --- | --- |
| `/` | Overview | KPIs, segment share, top categories & products |
| `/segmentation` | Segmentation | 2D PCA projection, k-distance elbow, segment profiles |
| `/market-basket` | Market Basket | Global & per-segment ECLAT rules with live Support/Confidence/Lift sliders |
| `/evaluation` | Evaluation | Silhouette, Davies-Bouldin, Calinski-Harabasz, Oct vs. Nov validation, `eps` sensitivity |
| `/predictor` | Recommendations | Single-customer input, unseen CSV batch import/export, prediction history logs |

## Hot-Swapping Real Google Colab Artifacts

1. Export the trained files from Google Colab into `storage/app/merqado/`:
   - `dbscan_results.json`
   - `eclat_results.json`
   - `scaler.joblib`
   - `cluster_mapper.joblib`
2. Sync SQLite metadata (and optionally clear mock demo logs):
   ```bash
   php artisan merqado:sync --clear-logs
   ```
   You can also label the release version:
   ```bash
   php artisan merqado:sync --model-version=colab-v1.0
   ```
3. Enable Python inference in `.env`:
   ```env
   MERQADO_USE_PYTHON=true
   MERQADO_PYTHON_BINARY=python
   ```
   If Python execution fails (for example, a scikit-learn version mismatch), MERQADO logs the error and gracefully falls back to the PHP heuristic predictor while showing a non-blocking warning banner in the UI.

## Verification

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```
