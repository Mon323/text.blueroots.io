<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePerformanceBenchmarksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('performance_benchmarks', function (Blueprint $table) {
            $table->id();
            $table->string('benchmark_id')->unique()->index();
            $table->decimal('overall_score', 5, 2)->default(0.00)->index();
            $table->json('category_scores');
            $table->json('metric_measurements');
            $table->json('industry_comparisons')->nullable();
            $table->json('historical_comparisons')->nullable();
            $table->json('benchmark_summary')->nullable();
            $table->json('test_parameters')->nullable();
            $table->json('environment_info')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Add indexes for common queries
            $table->index(['overall_score', 'created_at']);
            $table->index('created_at');
            
            // Add index for score ranges
            $table->index(['overall_score', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('performance_benchmarks');
    }
}