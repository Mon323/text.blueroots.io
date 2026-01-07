<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOptimizationRecommendationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('optimization_recommendations', function (Blueprint $table) {
            $table->id();
            $table->string('recommendation_id')->unique()->index();
            $table->enum('category', ['critical', 'high', 'medium', 'low'])->index();
            $table->enum('type', [
                'performance_optimization',
                'cost_optimization', 
                'capacity_planning',
                'failure_prevention',
                'queue_optimization',
                'resource_allocation'
            ])->index();
            $table->string('title');
            $table->text('description');
            $table->json('implementation_data');
            $table->json('expected_impact');
            $table->decimal('confidence', 3, 2)->default(0.50);
            $table->enum('status', [
                'pending_approval',
                'approved', 
                'rejected',
                'implemented',
                'failed',
                'completed'
            ])->default('pending_approval')->index();
            $table->boolean('requires_approval')->default(false)->index();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('implemented_at')->nullable();
            $table->json('implementation_result')->nullable();
            $table->json('actual_impact')->nullable();
            $table->decimal('feedback_score', 3, 2)->nullable();
            $table->text('feedback_notes')->nullable();
            $table->timestamps();
            
            // Add indexes for common queries
            $table->index(['status', 'category']);
            $table->index(['type', 'confidence']);
            $table->index(['requires_approval', 'status']);
            $table->index(['created_at', 'category']);
            
            // Foreign key constraint (if Admin model exists)
            // $table->foreign('approved_by')->references('id')->on('admins')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('optimization_recommendations');
    }
}