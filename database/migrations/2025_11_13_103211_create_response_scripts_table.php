<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('response_scripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('response_group_id')->nullable()->constrained('response_groups')->onDelete('set null');
            $table->string('title', 150); // Short name for the response
            $table->text('content'); // The actual response text
            $table->string('shortcut', 50)->nullable(); // Optional keyboard shortcut like "/greeting"
            $table->boolean('variables_support')->default(true); // Supports {{first_name}}, etc.
            $table->integer('usage_count')->default(0); // Track how often it's used
            $table->integer('sort_order')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            // Indexes
            $table->index(['customer_id', 'response_group_id', 'status']);
            $table->index('shortcut');
            $table->index('sort_order');
            $table->index('usage_count'); // For popular responses
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('response_scripts');
    }
};
