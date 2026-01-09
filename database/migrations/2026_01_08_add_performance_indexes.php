<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance Optimization Indexes
 *
 * Phase 6: Database Optimization
 * Adds indexes to frequently queried columns
 *
 * @version 2.3.0
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Optimize message_costs table
        if (Schema::hasTable('message_costs')) {
            Schema::table('message_costs', function (Blueprint $table) {
                if (!$this->indexExists('message_costs', 'idx_message_costs_customer_created')) {
                    $table->index(['customer_id', 'created_at'], 'idx_message_costs_customer_created');
                }
            });
        }

        // conversation_threads table already has comprehensive indexes
        // from 2025_08_25_150001_create_conversation_threads_table migration

        // Optimize contact_groups table
        if (Schema::hasTable('contact_groups')) {
            Schema::table('contact_groups', function (Blueprint $table) {
                if (!$this->indexExists('contact_groups', 'idx_contact_groups_customer_contact')) {
                    $table->index(['customer_id', 'contact_id'], 'idx_contact_groups_customer_contact');
                }
            });
        }

        // Optimize message_logs table
        if (Schema::hasTable('message_logs')) {
            Schema::table('message_logs', function (Blueprint $table) {
                if (!$this->indexExists('message_logs', 'idx_message_logs_campaign_status_created')) {
                    $table->index(['campaign_id', 'status', 'created_at'], 'idx_message_logs_campaign_status_created');
                }
            });
        }

        // Optimize customers table
        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (!$this->indexExists('customers', 'idx_customers_email')) {
                    $table->index('email', 'idx_customers_email');
                }
                if (!$this->indexExists('customers', 'idx_customers_status')) {
                    $table->index('status', 'idx_customers_status');
                }
            });
        }

        // Optimize campaigns table
        if (Schema::hasTable('campaigns')) {
            Schema::table('campaigns', function (Blueprint $table) {
                if (!$this->indexExists('campaigns', 'idx_campaigns_customer_status')) {
                    $table->index(['customer_id', 'status'], 'idx_campaigns_customer_status');
                }
                if (!$this->indexExists('campaigns', 'idx_campaigns_created')) {
                    $table->index('created_at', 'idx_campaigns_created');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('message_costs')) {
            Schema::table('message_costs', function (Blueprint $table) {
                $table->dropIndex('idx_message_costs_customer_created');
            });
        }

        // conversation_threads indexes not modified by this migration

        if (Schema::hasTable('contact_groups')) {
            Schema::table('contact_groups', function (Blueprint $table) {
                $table->dropIndex('idx_contact_groups_customer_contact');
            });
        }

        if (Schema::hasTable('message_logs')) {
            Schema::table('message_logs', function (Blueprint $table) {
                $table->dropIndex('idx_message_logs_campaign_status_created');
            });
        }

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropIndex('idx_customers_email');
                $table->dropIndex('idx_customers_status');
            });
        }

        if (Schema::hasTable('campaigns')) {
            Schema::table('campaigns', function (Blueprint $table) {
                $table->dropIndex('idx_campaigns_customer_status');
                $table->dropIndex('idx_campaigns_created');
            });
        }
    }

    /**
     * Check if index exists
     */
    protected function indexExists(string $table, string $index): bool
    {
        $sm = Schema::getConnection()->getDoctrineSchemaManager();
        $indexes = $sm->listTableIndexes($table);
        return array_key_exists($index, $indexes);
    }
};
