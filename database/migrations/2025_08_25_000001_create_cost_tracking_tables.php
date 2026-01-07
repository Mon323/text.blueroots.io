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
        // Create message_costs table for tracking actual costs from delivery reports
        Schema::create('message_costs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('message_type', 10); // SMS or MMS
            $table->decimal('cost', 10, 6); // Actual cost from Infobip
            $table->string('currency', 3)->default('EUR');
            $table->integer('sms_parts')->default(1);
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('status', 20); // delivered, failed, etc.
            $table->timestamps();

            // Indexes for performance
            $table->index(['customer_id', 'created_at']);
            $table->index(['gateway_id', 'created_at']);
            $table->index(['message_type', 'created_at']);
            $table->index(['message_id']);
            $table->index(['status', 'created_at']);
        });

        // Create cost_variances table for tracking estimated vs actual cost differences
        Schema::create('cost_variances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->decimal('estimated_cost', 10, 6);
            $table->decimal('actual_cost', 10, 6);
            $table->decimal('variance', 10, 6); // actual - estimated
            $table->decimal('variance_percent', 8, 2); // percentage variance
            $table->string('currency', 3)->default('EUR');
            $table->timestamps();

            $table->index(['message_id']);
            $table->index(['created_at', 'variance_percent']);
        });

        // Add cost tracking columns to existing sms_queues table
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->string('infobip_message_id', 50)->nullable()->after('message_id');
            $table->decimal('actual_cost', 10, 6)->nullable()->after('body');
            $table->string('cost_currency', 3)->nullable()->after('actual_cost');
            $table->integer('sms_parts')->default(1)->after('cost_currency');
            $table->timestamp('delivery_report_received_at')->nullable()->after('delivered_at');
            
            // Index for webhook lookups
            $table->index(['infobip_message_id']);
        });

        // Add cost tracking columns to existing message_logs table
        Schema::table('message_logs', function (Blueprint $table) {
            $table->string('infobip_message_id', 50)->nullable()->after('message_id');
            $table->decimal('actual_cost', 10, 6)->nullable()->after('body');
            
            // Index for webhook lookups
            $table->index(['infobip_message_id']);
        });

        // Create customer_billing_summary table for aggregated billing data
        Schema::create('customer_billing_summary', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->date('billing_date');
            $table->integer('sms_count')->default(0);
            $table->integer('mms_count')->default(0);
            $table->integer('total_sms_parts')->default(0);
            $table->decimal('sms_cost', 10, 2)->default(0);
            $table->decimal('mms_cost', 10, 2)->default(0);
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->timestamps();

            // Unique constraint to prevent duplicate billing entries
            $table->unique(['customer_id', 'billing_date']);
            $table->index(['billing_date']);
            $table->index(['customer_id', 'billing_date']);
        });

        // Create gateway_cost_stats table for gateway performance tracking
        Schema::create('gateway_cost_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gateway_id');
            $table->date('stats_date');
            $table->integer('messages_sent')->default(0);
            $table->integer('messages_delivered')->default(0);
            $table->integer('messages_failed')->default(0);
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->decimal('avg_cost_per_message', 10, 6)->default(0);
            $table->decimal('success_rate', 5, 2)->default(0); // percentage
            $table->string('currency', 3)->default('EUR');
            $table->timestamps();

            // Unique constraint and indexes
            $table->unique(['gateway_id', 'stats_date']);
            $table->index(['stats_date']);
            $table->index(['gateway_id', 'stats_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove added columns from existing tables
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropIndex(['infobip_message_id']);
            $table->dropColumn([
                'infobip_message_id',
                'actual_cost',
                'cost_currency',
                'sms_parts',
                'delivery_report_received_at'
            ]);
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropIndex(['infobip_message_id']);
            $table->dropColumn([
                'infobip_message_id',
                'actual_cost'
            ]);
        });

        // Drop new tables
        Schema::dropIfExists('gateway_cost_stats');
        Schema::dropIfExists('customer_billing_summary');
        Schema::dropIfExists('cost_variances');
        Schema::dropIfExists('message_costs');
    }
};