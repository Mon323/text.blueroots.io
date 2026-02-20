<?php

namespace App\Jobs;

use App\Imports\RawCampaignContactsImport;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Group;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

/**
 * LargeExcelImportJob - Handles Excel imports for large campaigns in background
 *
 * CREATED: 2026-01-11
 * PURPOSE: Avoid HTTP timeout for 100k+ contact imports
 *
 * FLOW:
 * 1. User uploads large XLS file
 * 2. Controller saves file and dispatches this job
 * 3. This job runs Excel::import() in background (no timeout)
 * 4. RawCampaignContactsImport's AfterImport event dispatches XLSXCampaignCreateJob
 * 5. XLSXCampaignCreateJob sends the messages
 *
 * ROLLBACK: Delete this file and revert CampaignController.php changes
 */
class LargeExcelImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $customer_id;
    public $campaign_id;
    public $group_id;
    public $file_path;
    public $from;
    public $find_gateway_id;
    public $body;
    public $start_date;
    public $end_date;
    public $start_time;
    public $end_time;
    public $from_selected_type;
    public $message_files;
    public $csv_mapping;
    public $suppressed_contacts;

    /**
     * Job timeout - 30 minutes for large imports
     */
    public $timeout = 1800;

    /**
     * Number of retry attempts - MUST be 1 to prevent duplicate imports.
     * Multiple retries cause duplicate XLSXCampaignCreateJob dispatches,
     * which get blocked by duplicate prevention, leaving contacts unprocessed.
     */
    public $tries = 1;

    /**
     * Allow the job to run for up to 30 minutes before being marked as failed.
     * This prevents the worker's --tries flag from killing long-running imports.
     * Combined with $tries=1: the job runs ONCE but gets 30 minutes to finish.
     */
    public function retryUntil()
    {
        return now()->addMinutes(30);
    }

    public function __construct(
        $customer_id,
        $campaign_id,
        $group_id,
        $file_path,
        $from,
        $find_gateway_id,
        $body,
        $start_date,
        $end_date,
        $start_time,
        $end_time,
        $from_selected_type = 'sms',
        $message_files = [],
        $csv_mapping = null,
        $suppressed_contacts = []
    ) {
        $this->customer_id = $customer_id;
        $this->campaign_id = $campaign_id;
        $this->group_id = $group_id;
        $this->file_path = $file_path;
        $this->from = $from;
        $this->find_gateway_id = $find_gateway_id;
        $this->body = $body;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->start_time = $start_time;
        $this->end_time = $end_time;
        $this->from_selected_type = $from_selected_type;
        $this->message_files = $message_files;
        $this->csv_mapping = $csv_mapping;
        $this->suppressed_contacts = $suppressed_contacts;
    }

    public function handle()
    {
        Log::info('LargeExcelImportJob: Starting import', [
            'campaign_id' => $this->campaign_id,
            'group_id' => $this->group_id,
            'file_path' => $this->file_path,
            'customer_id' => $this->customer_id
        ]);

        // Verify campaign exists and hasn't already been processed
        $campaign = Campaign::find($this->campaign_id);
        if (!$campaign) {
            Log::error('LargeExcelImportJob: Campaign not found', ['campaign_id' => $this->campaign_id]);
            return;
        }

        // DUPLICATE PREVENTION: Check if already completed
        if ($campaign->status === 'completed') {
            Log::warning('LargeExcelImportJob: Campaign already completed, skipping', [
                'campaign_id' => $this->campaign_id
            ]);
            return;
        }

        // Get customer for import
        $customer = Customer::find($this->customer_id);
        if (!$customer) {
            Log::error('LargeExcelImportJob: Customer not found', ['customer_id' => $this->customer_id]);
            Campaign::where('id', $this->campaign_id)->update([
                'status' => 'failed',
                'import_fail_message' => 'Customer not found'
            ]);
            return;
        }

        // Verify file exists
        if (!file_exists($this->file_path)) {
            Log::error('LargeExcelImportJob: File not found', ['file_path' => $this->file_path]);
            Campaign::where('id', $this->campaign_id)->update([
                'status' => 'failed',
                'import_fail_message' => 'Import file not found'
            ]);
            return;
        }

        try {
            // Run the Excel import - same as synchronous path
            // RawCampaignContactsImport's AfterImport event will dispatch XLSXCampaignCreateJob
            Excel::import(
                new RawCampaignContactsImport(
                    $customer,
                    $this->campaign_id,
                    $this->group_id,
                    $this->from,
                    $this->find_gateway_id,
                    $this->body,
                    $this->start_date,
                    $this->end_date,
                    $this->start_time,
                    $this->end_time,
                    $this->from_selected_type,
                    $this->message_files,
                    $this->csv_mapping,
                    $this->suppressed_contacts
                ),
                $this->file_path
            );

            Log::info('LargeExcelImportJob: Import completed successfully', [
                'campaign_id' => $this->campaign_id,
                'group_id' => $this->group_id
            ]);

            // Clean up the temporary file
            if (file_exists($this->file_path)) {
                unlink($this->file_path);
                Log::info('LargeExcelImportJob: Cleaned up temp file', ['file_path' => $this->file_path]);
            }

        } catch (\Exception $e) {
            Log::error('LargeExcelImportJob: Import failed', [
                'campaign_id' => $this->campaign_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Update campaign status to failed
            Campaign::where('id', $this->campaign_id)->update([
                'status' => 'failed',
                'import_fail_message' => substr($e->getMessage(), 0, 191)
            ]);

            // Update group status to failed
            Group::where('id', $this->group_id)->update([
                'import_status' => 'failed',
                'import_fail_message' => substr($e->getMessage(), 0, 191)
            ]);

            throw $e; // Re-throw to mark job as failed
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception)
    {
        Log::error('LargeExcelImportJob: Job failed permanently', [
            'campaign_id' => $this->campaign_id,
            'error' => $exception->getMessage()
        ]);

        Campaign::where('id', $this->campaign_id)->update([
            'status' => 'failed',
            'import_fail_message' => 'Import job failed: ' . substr($exception->getMessage(), 0, 150)
        ]);
    }
}
