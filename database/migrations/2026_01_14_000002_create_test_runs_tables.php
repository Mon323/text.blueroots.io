<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTestRunsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('test_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('run_id')->unique();
            $table->enum('trigger_type', ['manual', 'scheduled', 'post-deploy']);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->enum('status', ['running', 'passed', 'failed', 'error']);
            $table->integer('tests_passed')->default(0);
            $table->integer('tests_failed')->default(0);
            $table->string('artifacts_path')->nullable();
            $table->boolean('email_sent')->default(false);
            $table->string('commit_hash', 40)->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('started_at');
            $table->index('trigger_type');
        });

        Schema::create('test_run_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_run_id')->constrained('test_runs')->onDelete('cascade');
            $table->string('test_name');
            $table->enum('status', ['passed', 'failed', 'skipped', 'error']);
            $table->decimal('duration_seconds', 6, 2);
            $table->text('error_message')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->string('log_path')->nullable();
            $table->timestamps();

            $table->index('test_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('test_run_details');
        Schema::dropIfExists('test_runs');
    }
}
