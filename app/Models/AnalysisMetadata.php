<?php

namespace App\Models;

use Database\Factories\AnalysisMetadataFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'model_version',
    'training_dataset',
    'validation_dataset',
    'eps',
    'min_samples',
    'total_customers',
    'silhouette_score',
    'synced_at',
])]
class AnalysisMetadata extends Model
{
    /** @use HasFactory<AnalysisMetadataFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'eps' => 'float',
            'min_samples' => 'integer',
            'total_customers' => 'integer',
            'silhouette_score' => 'float',
            'synced_at' => 'datetime',
        ];
    }
}
