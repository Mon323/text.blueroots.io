<?php

namespace App\Jobs;

use App\Http\Controllers\Customer\CampaignController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;


class XLSXCampaignCreateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $group_id;
    public $customer_id;
    public $campaign_id;
    public $from;
    public $find_gateway_id;
    public $body;
    public $start_date;
    public $end_date;
    public $start_time;
    public $end_time;
    public $from_selected_type;
    public $message_files;

    public function __construct($from,$customer_id,$group_id, $campaign_id, $find_gateway_id, $body,$start_date, $end_date, $start_time, $end_time, $from_selected_type = 'sms', $message_files = [])
    {

        $this->from=$from;
        $this->customer_id=$customer_id;
        $this->group_id=$group_id;
        $this->campaign_id=$campaign_id;
        $this->find_gateway_id=$find_gateway_id;
        $this->body=$body;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->start_time = $start_time;
        $this->end_time = $end_time;
        $this->from_selected_type = $from_selected_type;
        $this->message_files = $message_files;


    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        // AUTHENTICATION FIX: Authenticate the customer for the job context
        $customer = \App\Models\Customer::find($this->customer_id);
        if (!$customer) {
            \Log::error('XLSXCampaignCreateJob: Customer not found', ['customer_id' => $this->customer_id]);
            return;
        }

        // Set the authenticated customer for this job
        auth('customer')->login($customer);

        // DUPLICATE PREVENTION FIX: Get campaign's submission_token to prevent duplicate processing
        // This ensures the controller's duplicate detection (line 491-503) works correctly
        $campaign = \App\Models\Campaign::find($this->campaign_id);
        $submissionToken = $campaign ? $campaign->submission_token : null;

        if (!$submissionToken) {
            \Log::warning('XLSXCampaignCreateJob: Campaign missing submission_token', [
                'campaign_id' => $this->campaign_id,
                'customer_id' => $this->customer_id
            ]);
        }

        $request_data['regenerate']=true;
        $request_data['recipient_type']='group';
        $request_data['groups']=[$this->group_id];
        $request_data['pre_generated_from']=$this->from;
        $request_data['customer_id']=$this->customer_id;
        $request_data['campaign_id']=$this->campaign_id;
        $request_data['from_selected_type']=$this->from_selected_type;
        $request_data['campaign_id']=$this->campaign_id;
        $request_data['find_gateway_id']=$this->find_gateway_id;
        $request_data['template_body']=$this->body;
        $request_data['start_date']=$this->start_date;
        $request_data['end_date']=$this->end_date;
        $request_data['start_time']=$this->start_time;
        $request_data['end_time']=$this->end_time;
        $request_data['submission_token']=$submissionToken; // CRITICAL: Pass token for duplicate prevention
        // For MMS: Don't pass message_files as form data since they're already processed URLs
        // We'll handle them separately in the controller
        if ($this->from_selected_type === 'mms' && !empty($this->message_files)) {
            $request_data['_processed_message_files'] = $this->message_files;  // Use a different key
        } else {
            $request_data['message_files'] = $this->message_files;
        }

        $customRequest = Request::create(route('customer.campaign.store'), 'POST', $request_data);

        \Log::info('XLSXCampaignCreateJob: Calling CampaignController::store()', [
            'campaign_id' => $this->campaign_id,
            'group_id' => $this->group_id,
            'from' => $this->from,
            'from_selected_type' => $this->from_selected_type
        ]);

        try {
            $store = new CampaignController();
            $response = $store->store($customRequest);
            
            \Log::info('XLSXCampaignCreateJob: CampaignController::store() completed', [
                'campaign_id' => $this->campaign_id,
                'response_type' => get_class($response)
            ]);
        } catch (\Exception $e) {
            \Log::error('XLSXCampaignCreateJob: CampaignController::store() failed', [
                'campaign_id' => $this->campaign_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

}
