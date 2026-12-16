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
        Schema::create('analysis_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('model_version');
            $table->string('training_dataset');
            $table->string('validation_dataset');
            $table->decimal('eps', 6, 4);
            $table->unsignedInteger('min_samples');
            $table->unsignedInteger('total_customers');
            $table->decimal('silhouette_score', 6, 4);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analysis_metadata');
    }
};
