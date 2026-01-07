<?php

namespace App\Console\Commands;

use App\Services\CacheOptimizer;
use App\Services\DatabaseOptimizer;
use App\Services\QueueOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class OptimizePerformance extends Command
{
    protected $signature = 'nexus:optimize {type?} {--force}';
    
    protected $description = 'Optimize system performance (cache, database, queues)';
    
    protected $cacheOptimizer;
    protected $databaseOptimizer;
    protected $queueOptimizer;
    
    public function __construct()
    {
        parent::__construct();
        $this->cacheOptimizer = new CacheOptimizer();
        $this->databaseOptimizer = new DatabaseOptimizer();
        $this->queueOptimizer = new QueueOptimizer();
    }
    
    public function handle()
    {
        $type = $this->argument('type') ?? 'all';
        $force = $this->option('force');
        
        $this->info('Nexus SMS Performance Optimizer');
        $this->info('================================');
        
        switch ($type) {
            case 'cache':
                $this->optimizeCache();
                break;
            case 'database':
                $this->optimizeDatabase($force);
                break;
            case 'queue':
                $this->optimizeQueues();
                break;
            case 'all':
            default:
                $this->optimizeAll($force);
                break;
        }
        
        $this->info('Performance optimization completed!');
        return 0;
    }
    
    protected function optimizeAll($force = false)
    {
        $this->info('Starting comprehensive performance optimization...');
        
        $this->optimizeCache();
        $this->line('');
        
        $this->optimizeQueues();
        $this->line('');
        
        $this->optimizeDatabase($force);
        
        $this->showSystemStats();
    }
    
    protected function optimizeCache()
    {
        $this->info('🚀 Optimizing Cache System');
        $this->line('─────────────────────────');
        
        try {
            // Warm up cache
            $this->line('Warming up cache...');
            $this->cacheOptimizer->warmUpCache();
            $this->info('✓ Cache warm-up completed');
            
            // Get cache statistics
            $stats = $this->cacheOptimizer->getCacheStats();
            
            if (!isset($stats['error'])) {
                $this->table([
                    'Metric', 'Value'
                ], [
                    ['Memory Used', $stats['memory_used']],
                    ['Memory Peak', $stats['memory_peak']],
                    ['Total Keys', number_format($stats['total_keys'])],
                    ['Hit Ratio', $stats['hit_ratio']],
                    ['Expired Keys', number_format($stats['expired_keys'])],
                ]);
            }
            
            $this->info('✓ Cache optimization completed');
            
        } catch (\Exception $e) {
            $this->error('✗ Cache optimization failed: ' . $e->getMessage());
            Log::error('Cache optimization failed', ['error' => $e->getMessage()]);
        }
    }
    
    protected function optimizeQueues()
    {
        $this->info('📊 Optimizing Queue System');
        $this->line('─────────────────────────');
        
        try {
            // Get queue statistics before optimization
            $beforeStats = $this->queueOptimizer->getQueueStats();
            
            $this->table([
                'Queue Status', 'Count'
            ], [
                ['Pending', number_format($beforeStats['pending'])],
                ['Processing', number_format($beforeStats['processing'])],
                ['Completed Today', number_format($beforeStats['completed'])],
                ['Failed Today', number_format($beforeStats['failed'])],
            ]);
            
            // Process pending messages in batches
            $this->line('Processing pending messages in optimized batches...');
            $result = $this->queueOptimizer->processPendingMessages();
            
            $this->info("✓ Dispatched {$result['batches_dispatched']} batches with {$result['messages_processed']} messages");
            
            // Clean up old queue entries
            $this->line('Cleaning up old queue entries...');
            $cleanup = $this->queueOptimizer->cleanupQueues();
            
            $this->info("✓ Cleaned up {$cleanup['deleted_completed']} completed, {$cleanup['deleted_failed']} failed, reset {$cleanup['reset_processing']} stuck messages");
            
            // Get updated statistics
            $afterStats = $this->queueOptimizer->getQueueStats();
            $this->line('Updated queue statistics:');
            $this->table([
                'Queue Status', 'Count', 'Change'
            ], [
                ['Pending', number_format($afterStats['pending']), $this->getChangeIndicator($beforeStats['pending'], $afterStats['pending'])],
                ['Processing', number_format($afterStats['processing']), $this->getChangeIndicator($beforeStats['processing'], $afterStats['processing'])],
                ['Queue Depth', number_format($afterStats['queue_depth']), ''],
            ]);
            
            $this->info('✓ Queue optimization completed');
            
        } catch (\Exception $e) {
            $this->error('✗ Queue optimization failed: ' . $e->getMessage());
            Log::error('Queue optimization failed', ['error' => $e->getMessage()]);
        }
    }
    
    protected function optimizeDatabase($force = false)
    {
        $this->info('🗃️  Optimizing Database');
        $this->line('────────────────────────');
        
        try {
            // Get database stats before optimization
            $beforeStats = $this->databaseOptimizer->getDatabaseStats();
            
            if (!isset($beforeStats['error'])) {
                $this->line('Current table sizes:');
                $tableData = [];
                foreach ($beforeStats['table_sizes'] as $table) {
                    $tableData[] = [$table->TABLE_NAME, number_format($table->TABLE_ROWS), $table->size_mb . ' MB'];
                }
                $this->table(['Table', 'Rows', 'Size'], $tableData);
            }
            
            // Optimize campaign queries
            $this->line('Optimizing campaign queries...');
            $this->databaseOptimizer->optimizeCampaignQueries();
            $this->info('✓ Campaign query optimization completed');
            
            // Optimize queue queries
            $this->line('Optimizing queue queries...');
            $this->databaseOptimizer->optimizeQueueQueries();
            $this->info('✓ Queue query optimization completed');
            
            // Create reporting views
            $this->line('Creating optimized reporting views...');
            $this->databaseOptimizer->createReportingViews();
            $this->info('✓ Reporting views created');
            
            // Analyze slow queries
            $this->line('Analyzing slow queries...');
            $slowQueries = $this->databaseOptimizer->analyzeSlowQueries();
            
            if (!empty($slowQueries)) {
                $this->warn("Found " . count($slowQueries) . " slow query patterns. Check logs for details.");
            } else {
                $this->info('✓ No concerning slow queries found');
            }
            
            // Archive old data (only if forced or confirmed)
            if ($force || $this->confirm('Archive old data (90+ days)?', false)) {
                $this->line('Archiving old data...');
                $archiveResult = $this->databaseOptimizer->archiveOldData();
                $this->info("✓ Archived {$archiveResult['archived_messages']} messages and {$archiveResult['archived_logs']} logs");
            }
            
            // Optimize table structure (only if forced or confirmed)
            if ($force || $this->confirm('Optimize table structure? (This may take time)', false)) {
                $this->line('Optimizing table structure...');
                $this->databaseOptimizer->optimizeTableStructure();
                $this->info('✓ Table structure optimization completed');
            }
            
            $this->info('✓ Database optimization completed');
            
        } catch (\Exception $e) {
            $this->error('✗ Database optimization failed: ' . $e->getMessage());
            Log::error('Database optimization failed', ['error' => $e->getMessage()]);
        }
    }
    
    protected function showSystemStats()
    {
        $this->line('');
        $this->info('📈 System Performance Summary');
        $this->line('────────────────────────────');
        
        try {
            // Queue stats
            $queueStats = $this->queueOptimizer->getQueueStats();
            
            // Cache stats
            $cacheStats = $this->cacheOptimizer->getCacheStats();
            
            // Database stats
            $dbStats = $this->databaseOptimizer->getDatabaseStats();
            
            $this->table([
                'System Component', 'Status', 'Key Metric'
            ], [
                ['Queue System', '✓ Optimized', "{$queueStats['pending']} pending messages"],
                ['Cache System', '✓ Optimized', isset($cacheStats['hit_ratio']) ? "{$cacheStats['hit_ratio']} hit ratio" : 'Active'],
                ['Database', '✓ Optimized', count($dbStats['table_sizes']) . ' tables optimized'],
            ]);
            
            $this->line('');
            $this->info('🎉 All systems optimized successfully!');
            
            // Performance recommendations
            $this->showRecommendations($queueStats, $cacheStats);
            
        } catch (\Exception $e) {
            $this->error('Failed to generate system stats: ' . $e->getMessage());
        }
    }
    
    protected function showRecommendations($queueStats, $cacheStats)
    {
        $this->line('');
        $this->info('💡 Performance Recommendations');
        $this->line('─────────────────────────────');
        
        $recommendations = [];
        
        // Queue recommendations
        if ($queueStats['pending'] > 1000) {
            $recommendations[] = "Consider increasing queue workers - {$queueStats['pending']} messages pending";
        }
        
        if ($queueStats['failed'] > 100) {
            $recommendations[] = "Investigate failed messages - {$queueStats['failed']} failures today";
        }
        
        // Cache recommendations
        if (isset($cacheStats['hit_ratio'])) {
            $hitRatio = (float) str_replace('%', '', $cacheStats['hit_ratio']);
            if ($hitRatio < 80) {
                $recommendations[] = "Cache hit ratio is low ({$cacheStats['hit_ratio']}) - consider cache tuning";
            }
        }
        
        if (isset($cacheStats['evicted_keys']) && $cacheStats['evicted_keys'] > 1000) {
            $recommendations[] = "High cache eviction rate - consider increasing Redis memory";
        }
        
        // General recommendations
        $recommendations[] = "Schedule this optimization to run daily via cron: php artisan nexus:optimize";
        $recommendations[] = "Monitor queue depth during peak hours";
        $recommendations[] = "Consider implementing message prioritization for urgent campaigns";
        
        foreach ($recommendations as $recommendation) {
            $this->line("• " . $recommendation);
        }
    }
    
    protected function getChangeIndicator($before, $after)
    {
        $diff = $after - $before;
        
        if ($diff > 0) {
            return "<fg=red>+{$diff}</>";
        } elseif ($diff < 0) {
            return "<fg=green>{$diff}</>";
        } else {
            return "<fg=gray>No change</>";
        }
    }
}