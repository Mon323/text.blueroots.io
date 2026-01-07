<?php

namespace App\Console\Commands;

use App\Models\Group;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixStuckImports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nexus:fix-stuck-imports {--force : Force completion without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix stuck group imports that have been running for too long';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for stuck imports...');

        // Find imports stuck for more than 3 minutes
        $stuckImports = Group::where('import_status', 'running')
            ->where('updated_at', '<', now()->subMinutes(3))
            ->get();

        if ($stuckImports->count() === 0) {
            $this->info('No stuck imports found.');
            return 0;
        }

        $this->info("Found {$stuckImports->count()} stuck import(s):");

        foreach ($stuckImports as $group) {
            $minutesStuck = $group->updated_at->diffInMinutes(now());
            $this->line("- Group '{$group->name}' (ID: {$group->id}) - stuck for {$minutesStuck} minutes");
        }

        if (!$this->option('force') && !$this->confirm('Do you want to mark these imports as completed?')) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $fixed = 0;
        foreach ($stuckImports as $group) {
            try {
                // Try Eloquent first
                $group->update(['import_status' => 'completed']);
                $this->info("✓ Fixed import for group '{$group->name}'");
                Log::info("FixStuckImports: Completed stuck import for group {$group->id}");
                $fixed++;
            } catch (\Exception $e) {
                // Fallback to raw query
                try {
                    DB::statement("UPDATE groups SET import_status = 'completed', updated_at = NOW() WHERE id = ?", [$group->id]);
                    $this->info("✓ Fixed import for group '{$group->name}' (via fallback)");
                    Log::info("FixStuckImports: Completed stuck import for group {$group->id} via fallback");
                    $fixed++;
                } catch (\Exception $e2) {
                    $this->error("✗ Failed to fix import for group '{$group->name}': " . $e2->getMessage());
                    Log::error("FixStuckImports: Failed to fix group {$group->id}: " . $e2->getMessage());
                }
            }
        }

        $this->info("Successfully fixed {$fixed} out of {$stuckImports->count()} stuck imports.");
        return 0;
    }
}
