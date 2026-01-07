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
        // Add campaign linking fields to conversation_threads (if not exists)
        Schema::table('conversation_threads', function (Blueprint $table) {
            if (!Schema::hasColumn('conversation_threads', 'campaign_id')) {
                $table->unsignedInteger('campaign_id')->nullable()->after('customer_id');
                $table->index(['campaign_id', 'created_at']);
                $table->foreign('campaign_id')->references('id')->on('campaigns')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('conversation_threads', 'message_reference')) {
                $table->string('message_reference', 255)->nullable()->after('message_type');
            }
        });
        
        // Add response statistics to campaigns table (if not exists)
        Schema::table('campaigns', function (Blueprint $table) {
            if (!Schema::hasColumn('campaigns', 'response_count')) {
                $table->integer('response_count')->default(0)->after('status');
            }
            if (!Schema::hasColumn('campaigns', 'response_rate')) {
                $table->decimal('response_rate', 5, 2)->default(0.00)->after('response_count');
            }
            if (!Schema::hasColumn('campaigns', 'last_response_at')) {
                $table->timestamp('last_response_at')->nullable()->after('response_rate');
            }
        });
        
        // Add campaign_id to sms_queues for outbound message tracking
        Schema::table('sms_queues', function (Blueprint $table) {
            if (!Schema::hasColumn('sms_queues', 'campaign_id')) {
                $table->unsignedInteger('campaign_id')->nullable()->after('customer_id');
                $table->index(['campaign_id', 'created_at']);
                $table->foreign('campaign_id')->references('id')->on('campaigns')->onDelete('set null');
            }
        });
        
        // Add campaign_id to inbound_messages for inbound message tracking (if not exists)
        Schema::table('inbound_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('inbound_messages', 'campaign_id')) {
                $table->unsignedInteger('campaign_id')->nullable()->after('customer_id');
                $table->index(['campaign_id', 'received_at']);
                $table->foreign('campaign_id')->references('id')->on('campaigns')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('inbound_messages', 'original_message_id')) {
                $table->string('original_message_id', 100)->nullable()->after('infobip_message_id');
                $table->index(['original_message_id']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove foreign keys first
        Schema::table('conversation_threads', function (Blueprint $table) {
            $table->dropForeign(['campaign_id']);
            $table->dropIndex(['campaign_id', 'created_at']);
            $table->dropColumn(['campaign_id', 'message_reference']);
        });
        
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['response_count', 'response_rate', 'last_response_at']);
        });
        
        Schema::table('inbound_messages', function (Blueprint $table) {
            $table->dropForeign(['campaign_id']);
            $table->dropIndex(['original_message_id']);
            $table->dropIndex(['campaign_id', 'received_at']);
            $table->dropColumn(['campaign_id', 'original_message_id']);
        });
        
        if (Schema::hasColumn('sms_queues', 'campaign_id')) {
            Schema::table('sms_queues', function (Blueprint $table) {
                $table->dropForeign(['campaign_id']);
                $table->dropIndex(['campaign_id', 'created_at']);
                $table->dropColumn('campaign_id');
            });
        }
    }
};