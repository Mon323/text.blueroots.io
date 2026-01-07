<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DatabaseOptimizer
{
    /**
     * Optimize campaign queries with proper indexing and caching
     */
    public function optimizeCampaignQueries()
    {
        Log::info('DatabaseOptimizer: Starting campaign query optimization');
        
        try {
            // Create composite indexes for frequently queried combinations
            $this->createIndexIfNotExists('sms_queues', 'idx_status_gateway', ['status', 'dynamic_gateway_id']);
            $this->createIndexIfNotExists('sms_queues', 'idx_customer_status', ['customer_id', 'status']);
            $this->createIndexIfNotExists('sms_queues', 'idx_schedule_status', ['schedule_datetime', 'status']);
            $this->createIndexIfNotExists('sms_queues', 'idx_campaign_status', ['campaign_id', 'status']);
            
            // Message logs optimization
            $this->createIndexIfNotExists('message_logs', 'idx_customer_date', ['customer_id', 'created_at']);
            $this->createIndexIfNotExists('message_logs', 'idx_status_delivered', ['status', 'delivered_at']);
            $this->createIndexIfNotExists('message_logs', 'idx_campaign_status', ['campaign_id', 'status']);
            
            // Campaigns table optimization
            $this->createIndexIfNotExists('campaigns', 'idx_customer_status', ['customer_id', 'status']);
            $this->createIndexIfNotExists('campaigns', 'idx_created_status', ['created_at', 'status']);
            
            // Contacts optimization for personalization
            $this->createIndexIfNotExists('contacts', 'idx_customer_number', ['customer_id', 'number']);
            $this->createIndexIfNotExists('contacts', 'idx_number_lookup', ['number']);
            
            Log::info('DatabaseOptimizer: Campaign query optimization completed');
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Campaign optimization failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Optimize queue processing queries
     */
    public function optimizeQueueQueries()
    {
        Log::info('DatabaseOptimizer: Starting queue query optimization');
        
        try {
            // Partitioning suggestions for large sms_queues table
            $this->suggestPartitioning();
            
            // Create covering indexes for queue processing
            $this->createIndexIfNotExists('sms_queues', 'idx_queue_processing', [
                'status', 'dynamic_gateway_id', 'schedule_datetime', 'created_at'
            ]);
            
            // Index for batch processing
            $this->createIndexIfNotExists('sms_queues', 'idx_batch_process', [
                'status', 'message_files', 'dynamic_gateway_id'
            ]);
            
            // Failed message analysis
            $this->createIndexIfNotExists('sms_queues', 'idx_failed_analysis', [
                'status', 'error_message', 'updated_at'
            ]);
            
            Log::info('DatabaseOptimizer: Queue query optimization completed');
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Queue optimization failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create optimized views for reporting
     */
    public function createReportingViews()
    {
        Log::info('DatabaseOptimizer: Creating reporting views');
        
        try {
            // Campaign performance view
            DB::statement("
                CREATE OR REPLACE VIEW campaign_performance AS
                SELECT 
                    c.id as campaign_id,
                    c.campaign_name,
                    c.customer_id,
                    c.created_at as campaign_created,
                    COUNT(sq.id) as total_messages,
                    COUNT(CASE WHEN sq.status = 'completed' THEN 1 END) as delivered_count,
                    COUNT(CASE WHEN sq.status = 'failed' THEN 1 END) as failed_count,
                    COUNT(CASE WHEN sq.status = 'pending' THEN 1 END) as pending_count,
                    ROUND(
                        (COUNT(CASE WHEN sq.status = 'completed' THEN 1 END) * 100.0) / 
                        NULLIF(COUNT(sq.id), 0), 2
                    ) as delivery_rate,
                    MIN(sq.created_at) as first_message,
                    MAX(sq.delivered_at) as last_delivery
                FROM campaigns c
                LEFT JOIN sms_queues sq ON c.id = sq.campaign_id
                GROUP BY c.id, c.campaign_name, c.customer_id, c.created_at
            ");
            
            // Daily message statistics view
            DB::statement("
                CREATE OR REPLACE VIEW daily_message_stats AS
                SELECT 
                    DATE(created_at) as date,
                    customer_id,
                    dynamic_gateway_id,
                    COUNT(*) as total_messages,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as successful,
                    COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed,
                    COUNT(CASE WHEN message_files IS NOT NULL THEN 1 END) as mms_count,
                    COUNT(CASE WHEN message_files IS NULL THEN 1 END) as sms_count,
                    AVG(
                        CASE WHEN delivered_at IS NOT NULL AND created_at IS NOT NULL 
                        THEN TIMESTAMPDIFF(SECOND, created_at, delivered_at) 
                        END
                    ) as avg_delivery_time_seconds
                FROM sms_queues
                WHERE created_at >= CURDATE() - INTERVAL 30 DAY
                GROUP BY DATE(created_at), customer_id, dynamic_gateway_id
            ");
            
            // Gateway performance view
            DB::statement("
                CREATE OR REPLACE VIEW gateway_performance AS
                SELECT 
                    dg.id as gateway_id,
                    dg.gateway_name,
                    dg.customer_id,
                    COUNT(sq.id) as total_messages_24h,
                    COUNT(CASE WHEN sq.status = 'completed' THEN 1 END) as delivered_24h,
                    COUNT(CASE WHEN sq.status = 'failed' THEN 1 END) as failed_24h,
                    ROUND(
                        (COUNT(CASE WHEN sq.status = 'completed' THEN 1 END) * 100.0) / 
                        NULLIF(COUNT(sq.id), 0), 2
                    ) as success_rate_24h,
                    AVG(
                        CASE WHEN sq.delivered_at IS NOT NULL AND sq.created_at IS NOT NULL 
                        THEN TIMESTAMPDIFF(SECOND, sq.created_at, sq.delivered_at) 
                        END
                    ) as avg_delivery_time
                FROM dynamic_gateways dg
                LEFT JOIN sms_queues sq ON dg.id = sq.dynamic_gateway_id 
                    AND sq.created_at >= NOW() - INTERVAL 24 HOUR
                GROUP BY dg.id, dg.gateway_name, dg.customer_id
            ");
            
            Log::info('DatabaseOptimizer: Reporting views created successfully');
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Failed to create reporting views: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Analyze and optimize slow queries
     */
    public function analyzeSlowQueries()
    {
        Log::info('DatabaseOptimizer: Analyzing slow queries');
        
        try {
            // Enable slow query log temporarily for analysis
            DB::statement("SET GLOBAL slow_query_log = 'ON'");
            DB::statement("SET GLOBAL long_query_time = 2");
            
            // Get slow query statistics
            $slowQueries = DB::select("
                SELECT 
                    SUBSTRING(sql_text, 1, 100) as query_sample,
                    count_star as execution_count,
                    avg_timer_wait/1000000000000 as avg_duration_seconds,
                    sum_timer_wait/1000000000000 as total_duration_seconds
                FROM performance_schema.events_statements_summary_by_digest
                WHERE avg_timer_wait > 2000000000000
                ORDER BY avg_timer_wait DESC
                LIMIT 10
            ");
            
            Log::info('DatabaseOptimizer: Found ' . count($slowQueries) . ' slow query patterns');
            
            foreach ($slowQueries as $query) {
                Log::warning('Slow query detected', [
                    'query_sample' => $query->query_sample,
                    'avg_duration' => $query->avg_duration_seconds,
                    'execution_count' => $query->execution_count
                ]);
            }
            
            return $slowQueries;
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Slow query analysis failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Clean up and archive old data
     */
    public function archiveOldData($daysToKeep = 90)
    {
        Log::info("DatabaseOptimizer: Starting data archival (keeping {$daysToKeep} days)");
        
        try {
            $cutoffDate = now()->subDays($daysToKeep);
            
            // Archive old completed messages to separate table
            DB::statement("
                CREATE TABLE IF NOT EXISTS sms_queues_archive LIKE sms_queues
            ");
            
            // Move old completed records
            $archivedMessages = DB::statement("
                INSERT INTO sms_queues_archive 
                SELECT * FROM sms_queues 
                WHERE status = 'completed' 
                AND delivered_at < ?
            ", [$cutoffDate]);
            
            // Delete archived records from main table
            $deletedMessages = DB::table('sms_queues')
                ->where('status', 'completed')
                ->where('delivered_at', '<', $cutoffDate)
                ->delete();
            
            // Archive old message logs
            DB::statement("
                CREATE TABLE IF NOT EXISTS message_logs_archive LIKE message_logs
            ");
            
            $archivedLogs = DB::statement("
                INSERT INTO message_logs_archive 
                SELECT * FROM message_logs 
                WHERE created_at < ?
            ", [$cutoffDate]);
            
            $deletedLogs = DB::table('message_logs')
                ->where('created_at', '<', $cutoffDate)
                ->delete();
            
            // Clean up old failed messages (older than 30 days)
            $deletedFailed = DB::table('sms_queues')
                ->where('status', 'failed')
                ->where('created_at', '<', now()->subDays(30))
                ->delete();
            
            Log::info('DatabaseOptimizer: Data archival completed', [
                'archived_messages' => $deletedMessages,
                'archived_logs' => $deletedLogs,
                'deleted_failed' => $deletedFailed
            ]);
            
            return [
                'archived_messages' => $deletedMessages,
                'archived_logs' => $deletedLogs,
                'deleted_failed' => $deletedFailed
            ];
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Data archival failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Optimize table structure and rebuild indexes
     */
    public function optimizeTableStructure()
    {
        Log::info('DatabaseOptimizer: Optimizing table structure');
        
        try {
            $tables = ['sms_queues', 'message_logs', 'campaigns', 'contacts'];
            
            foreach ($tables as $table) {
                // Analyze table
                DB::statement("ANALYZE TABLE {$table}");
                
                // Optimize table structure
                DB::statement("OPTIMIZE TABLE {$table}");
                
                Log::info("DatabaseOptimizer: Optimized table {$table}");
            }
            
            // Update table statistics
            DB::statement("ANALYZE TABLE sms_queues, message_logs, campaigns, contacts");
            
            Log::info('DatabaseOptimizer: Table optimization completed');
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Table optimization failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get database performance statistics
     */
    public function getDatabaseStats()
    {
        try {
            $stats = [];
            
            // Table sizes
            $tableSizes = DB::select("
                SELECT 
                    TABLE_NAME,
                    ROUND(((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024), 2) as size_mb,
                    TABLE_ROWS
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME IN ('sms_queues', 'message_logs', 'campaigns', 'contacts')
                ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC
            ");
            
            $stats['table_sizes'] = $tableSizes;
            
            // Index usage
            $indexUsage = DB::select("
                SELECT 
                    TABLE_NAME,
                    INDEX_NAME,
                    CARDINALITY
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME IN ('sms_queues', 'message_logs', 'campaigns', 'contacts')
                ORDER BY TABLE_NAME, CARDINALITY DESC
            ");
            
            $stats['index_usage'] = $indexUsage;
            
            // Current connections and queries
            $processlist = DB::select("SHOW PROCESSLIST");
            $stats['active_queries'] = count($processlist);
            
            return $stats;
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Failed to get database stats: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Helper methods
     */
    protected function createIndexIfNotExists($table, $indexName, $columns)
    {
        try {
            // Check if index exists
            $indexExists = DB::select("
                SELECT COUNT(*) as count
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND INDEX_NAME = ?
            ", [$table, $indexName]);
            
            if ($indexExists[0]->count == 0) {
                $columnList = implode(', ', $columns);
                DB::statement("CREATE INDEX {$indexName} ON {$table} ({$columnList})");
                Log::info("DatabaseOptimizer: Created index {$indexName} on {$table}");
            }
            
        } catch (\Exception $e) {
            Log::warning("DatabaseOptimizer: Failed to create index {$indexName}: " . $e->getMessage());
        }
    }

    protected function suggestPartitioning()
    {
        try {
            // Check if sms_queues table is large enough to benefit from partitioning
            $tableSize = DB::select("
                SELECT TABLE_ROWS, 
                       ROUND(((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024), 2) as size_mb
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'sms_queues'
            ");
            
            if ($tableSize[0]->TABLE_ROWS > 1000000 || $tableSize[0]->size_mb > 1000) {
                Log::info('DatabaseOptimizer: sms_queues table is large, consider partitioning by date', [
                    'rows' => $tableSize[0]->TABLE_ROWS,
                    'size_mb' => $tableSize[0]->size_mb
                ]);
                
                // Note: Actual partitioning would require careful planning and downtime
                // This is just a suggestion logged for manual implementation
            }
            
        } catch (\Exception $e) {
            Log::error('DatabaseOptimizer: Partitioning analysis failed: ' . $e->getMessage());
        }
    }
}