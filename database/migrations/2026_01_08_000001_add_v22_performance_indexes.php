<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations - Add performance indexes for V2.2
     */
    public function up(): void
    {
        // sms_queues - most queried table for sending and status tracking
        Schema::table('sms_queues', function (Blueprint $table) {
            // For filtering by status and gateway (used in send jobs)
            $table->index(['status', 'dynamic_gateway_id'], 'idx_status_gateway');

            // For customer dashboard queries
            $table->index(['customer_id', 'created_at'], 'idx_customer_created');

            // For campaign tracking and reporting
            $table->index(['campaign_id', 'status'], 'idx_campaign_status');
        });

        // message_logs - heavily queried for chat interface and reporting
        Schema::table('message_logs', function (Blueprint $table) {
            // For chat unread count queries (N+1 fix prerequisite)
            $table->index(['customer_id', 'is_read', 'type'], 'idx_customer_read_type');

            // For conversation threading (incoming messages)
            $table->index(['to', 'created_at'], 'idx_to_created');

            // For conversation threading (outgoing messages)
            $table->index(['from', 'created_at'], 'idx_from_created');

            // For campaign message tracking
            $table->index(['campaign_id', 'status'], 'idx_campaign_status_log');
        });

        // contacts - searched frequently, especially during imports
        Schema::table('contacts', function (Blueprint $table) {
            // For contact search and lookup (security fix uses this)
            $table->index(['customer_id', 'number'], 'idx_customer_number');

            // For name-based searches
            $table->index(['customer_id', 'first_name'], 'idx_customer_firstname');
            $table->index(['customer_id', 'last_name'], 'idx_customer_lastname');
        });

        // campaigns - filtered frequently in dashboards and reports
        Schema::table('campaigns', function (Blueprint $table) {
            // For customer campaign listings with status filter
            $table->index(['customer_id', 'status', 'created_at'], 'idx_customer_status_date');
        });
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropIndex('idx_status_gateway');
            $table->dropIndex('idx_customer_created');
            $table->dropIndex('idx_campaign_status');
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropIndex('idx_customer_read_type');
            $table->dropIndex('idx_to_created');
            $table->dropIndex('idx_from_created');
            $table->dropIndex('idx_campaign_status_log');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('idx_customer_number');
            $table->dropIndex('idx_customer_firstname');
            $table->dropIndex('idx_customer_lastname');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex('idx_customer_status_date');
        });
    }
};
