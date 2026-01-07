<?php

namespace App\Jobs;

use App\Models\Group;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AfterGenerate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $group;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($group)
    {
        $this->group=$group;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            Log::info("AfterGenerate job starting for group: {$this->group->name} (ID: {$this->group->id})");

            $updated = Group::where('id', $this->group->id)->update(['import_status' => 'completed']);

            if ($updated) {
                Log::info("Successfully completed import for group: {$this->group->name} (ID: {$this->group->id})");
            } else {
                Log::warning("Failed to update import status for group ID: {$this->group->id}");
            }
        } catch (\Exception $e) {
            Log::error("AfterGenerate job failed for group {$this->group->id}: " . $e->getMessage());

            // Mark as failed instead of leaving it in running state
            Group::where('id', $this->group->id)->update([
                'import_status' => 'failed',
                'import_fail_message' => 'Import completion failed: ' . $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     *
     * @param  \Throwable  $exception
     * @return void
     */
    public function failed(\Throwable $exception)
    {
        Log::error("AfterGenerate job failed permanently for group {$this->group->id}: " . $exception->getMessage());

        Group::where('id', $this->group->id)->update([
            'import_status' => 'failed',
            'import_fail_message' => 'Import failed: ' . $exception->getMessage()
        ]);
    }
}
