<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('prediction_logs', function (Blueprint $table) {
            $table->id();
            $table->string('input_mode', 20)->index();
            $table->string('customer_ref')->nullable();
            $table->unsignedInteger('total_views');
            $table->unsignedInteger('purchase_freq');
            $table->decimal('total_spend', 12, 2);
            $table->decimal('avg_item_price', 10, 2);
            $table->unsignedInteger('category_diversity');
            $table->smallInteger('predicted_cluster')->index();
            $table->string('cluster_label');
            $table->json('recommended_items');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prediction_logs');
    }
};
