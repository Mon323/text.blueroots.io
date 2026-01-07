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
        // Table: system_health_metrics - Store real-time system metrics
        Schema::create('system_health_metrics', function (Blueprint $table) {
            $table->id();
            $table->enum('metric_type', [
                'cpu', 'memory', 'disk', 'queue', 'webhook', 'api', 
                'database', 'message_processing', 'cache', 'system_load'
            ]);
            $table->decimal('metric_value', 10, 2);
            $table->string('metric_unit', 20);
            $table->enum('status', ['healthy', 'warning', 'critical']);
            $table->timestamp('recorded_at');
            $table->json('metadata')->nullable(); // Additional context data
            $table->string('component', 50)->nullable(); // Specific component name
            $table->decimal('threshold_warning', 10, 2)->nullable();
            $table->decimal('threshold_critical', 10, 2)->nullable();
            
            $table->index(['metric_type', 'recorded_at']);
            $table->index(['status', 'recorded_at']);
            $table->index('recorded_at');
        });

        // Table: alert_configurations - Configure alert thresholds and notifications
        Schema::create('alert_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('alert_name', 100);
            $table->string('metric_type', 50);
            $table->string('component', 50)->nullable(); // Specific component to monitor
            $table->decimal('warning_threshold', 10, 2);
            $table->decimal('critical_threshold', 10, 2);
            $table->json('notification_channels'); // email, sms, slack, webhook
            $table->boolean('is_active')->default(true);
            $table->integer('check_interval')->default(30); // seconds
            $table->integer('escalation_delay')->default(300); // seconds for escalation
            $table->json('escalation_channels')->nullable(); // Additional escalation channels
            $table->text('description')->nullable();
            $table->timestamps();
            
            $table->index(['metric_type', 'is_active']);
            $table->unique(['alert_name', 'metric_type', 'component']);
        });

        // Table: alert_history - Track triggered alerts and their resolution
        Schema::create('alert_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_configuration_id')->constrained()->onDelete('cascade');
            $table->enum('severity', ['warning', 'critical']);
            $table->decimal('trigger_value', 10, 2);
            $table->timestamp('triggered_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('acknowledged_by', 100)->nullable();
            $table->text('acknowledgment_notes')->nullable();
            $table->json('notification_log')->nullable(); // Track which notifications were sent
            $table->boolean('auto_resolved')->default(false);
            $table->timestamps();
            
            $table->index(['triggered_at', 'severity']);
            $table->index(['alert_configuration_id', 'triggered_at']);
        });

        // Table: system_performance_summary - Aggregated performance data for reporting
        Schema::create('system_performance_summary', function (Blueprint $table) {
            $table->id();
            $table->date('report_date');
            $table->string('metric_type', 50);
            $table->decimal('avg_value', 10, 2);
            $table->decimal('min_value', 10, 2);
            $table->decimal('max_value', 10, 2);
            $table->integer('healthy_count')->default(0);
            $table->integer('warning_count')->default(0);
            $table->integer('critical_count')->default(0);
            $table->decimal('uptime_percentage', 5, 2)->default(100.00);
            $table->json('hourly_breakdown')->nullable(); // 24-hour breakdown
            $table->timestamps();
            
            $table->unique(['report_date', 'metric_type']);
            $table->index('report_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_performance_summary');
        Schema::dropIfExists('alert_history');
        Schema::dropIfExists('alert_configurations');
        Schema::dropIfExists('system_health_metrics');
    }
};
