<?php

namespace App\Jobs;

use App\Imports\RawContactsImport;
use App\Models\Group;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ImportLargeContactFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Prevent automatic retries to avoid duplicate imports
    public $tries = 1;

    // Allow up to 30 minutes for large file processing
    public $timeout = 1800;

    protected $filePath;
    protected $groupId;
    protected $customerId;
    protected $csvMapping;

    /**
     * Create a new job instance.
     */
    public function __construct($filePath, $groupId, $customerId, $csvMapping = null)
    {
        $this->filePath = $filePath;
        $this->groupId = $groupId;
        $this->customerId = $customerId;
        $this->csvMapping = $csvMapping;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            // CRITICAL: Check if this import already completed to prevent duplicate processing
            $group = Group::find($this->groupId);
            if ($group && $group->import_status === 'completed') {
                Log::info('ImportLargeContactFile: Import already completed, skipping', [
                    'group_id' => $this->groupId
                ]);
                return; // Exit early - don't re-import!
            }

            Log::info('ImportLargeContactFile job started', [
                'group_id' => $this->groupId,
                'file_path' => $this->filePath
            ]);

            // Get customer
            $customer = \App\Models\Customer::find($this->customerId);
            if (!$customer) {
                throw new \Exception("Customer {$this->customerId} not found");
            }

            // Import contacts
            Excel::import(new RawContactsImport($customer, $this->groupId, $this->csvMapping), $this->filePath);

            // Get final contact count
            $contactCount = \App\Models\ContactGroup::where('group_id', $this->groupId)->count();

            // Update group status
            Group::where('id', $this->groupId)->update([
                'import_status' => 'completed'
            ]);

            Log::info('ImportLargeContactFile job completed', [
                'group_id' => $this->groupId,
                'contact_count' => $contactCount
            ]);

        } catch (\Exception $e) {
            Log::error('ImportLargeContactFile job failed', [
                'group_id' => $this->groupId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Update group status to failed
            Group::where('id', $this->groupId)->update([
                'import_status' => 'failed',
                'import_fail_message' => substr($e->getMessage(), 0, 191)
            ]);

            throw $e;
        }
    }
}
