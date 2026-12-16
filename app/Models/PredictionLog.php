<?php

namespace App\Models;

use Database\Factories\PredictionLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'input_mode',
    'customer_ref',
    'total_views',
    'purchase_freq',
    'total_spend',
    'avg_item_price',
    'category_diversity',
    'predicted_cluster',
    'cluster_label',
    'recommended_items',
])]
class PredictionLog extends Model
{
    /** @use HasFactory<PredictionLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_views' => 'integer',
            'purchase_freq' => 'integer',
            'total_spend' => 'float',
            'avg_item_price' => 'float',
            'category_diversity' => 'integer',
            'predicted_cluster' => 'integer',
            'recommended_items' => 'array',
        ];
    }
}
