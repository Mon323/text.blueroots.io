<?php

namespace App\Http\Controllers\Customer;

use App\Export\DuplicateInvalidExport;
use App\Http\Controllers\Controller;
use App\Imports\CampaignContactsImport;
use App\Imports\RawCampaignContactsImport;
use App\Imports\DuplicateChecks;
use App\Jobs\CampaignCreateJob;
use App\Jobs\ImportLargeContactFile;
use App\Jobs\LargeExcelImportJob;
use App\Models\AssignStaffContact;
use App\Models\Campaign;
use App\Models\CampaignStaff;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Coverage;
use App\Models\Customer;
use App\Models\Exception;
use App\Models\FromGroup;
use App\Models\Group;
use App\Models\InboundMessage;
use App\Models\Message;
use App\Models\Number;
use App\Models\SenderId;
use App\Models\Settings;
use App\Models\ShortLink;
use App\Models\ShortLinkOverView;
use App\Models\SmsQueue;
use App\Models\SmsTemplate;
use App\Services\MmsFileProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Facades\Excel;

class CampaignController extends Controller
{
    public function index()
    {
        return view('customer.campaign.index');
    }

    public function smsTemplate()
    {
        $customer = auth('customer')->user();
        $data['sms_templates'] = SmsTemplate::where('customer_id', $customer->id)->get();
        return view('customer.template.sms_template', $data);
    }

    public function report(Request $request)
    {
        $customer = auth('customer')->user();
        if ($request->campaign_id)
            $campaign = $customer->campaings()->where('id', $request->campaign_id)->firstOrFail();
        $messageLogs = $customer->message_logs()->select(['from', 'to', 'body', 'response_code', 'updated_at']);

        if ($request->campaign_id) {
            $messageLogs = $messageLogs->where('campaign_id', $campaign->id);
        }
        if ($request->response_code) {
            $messageLogs = $messageLogs->where('response_code', $request->response_code);
        }
        if ($request->campaign_id) {
            $data['reports'] = $messageLogs->simplePaginate(20);
        } else {
            $data['reports'] = '';
        }
        $data['campaigns'] = $customer->campaings;
        $data['requestData'] = $request->only('campaign_id', 'response_code');
        return view('customer.campaign.report', $data);
    }

    public function getAll()
    {
        $customerId = auth('customer')->user()->id;
        $campaings = auth('customer')->user()->campaings()
            ->where('is_dynamic', 'no')
            ->where('is_dlt', 'no')
            ->withCount([
                'sms_queue',
                'total_processed',
                'sms_queue as sent_count' => function ($query) {
                    $query->whereIn('status', ['sent', 'delivered', 'failed']);
                }
            ])
            ->orderByDesc('id');
        return datatables()->of($campaings)
            ->addColumn('title', function ($q) {
                $title = $q->title;
                if ($q->sms_queue_count) {
                    $title .= '(' . $q->sent_count . '/' . $q->sms_queue_count . ')';
                }
                return $title;
            })
            ->addColumn('start_date', function ($q) {
                return $q->start_date->format('Y-m-d');
            })
            ->addColumn('end_date', function ($q) {
                return $q->end_date->format('Y-m-d');
            })
            ->addColumn('responses_count', function ($q) use ($customerId) {
                // Count inbound messages received during campaign timeframe
                return \App\Models\InboundMessage::where('customer_id', $customerId)
                    ->where('created_at', '>=', $q->created_at)
                    ->where('created_at', '<=', $q->updated_at)
                    ->count();
            })
            ->addColumn('status', function ($q) {


                if ($q->import_fail_message) {
                    return ' <button type="button" class="btn light btn-sm btn-danger">Import Failed</button> <br>' . $q->import_fail_message;
                }

                if ($q->status == 'running') {
                    if ($q->total_processed_count >= $q->sms_queue_count) {
                        return ' <button type="button" style="cursor:default" class="btn btn-sm btn-success">Completed</button>';
                    }

                    return '  <button type="button" class="btn light btn-sm btn-success dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                Running
                               </button>
                                <div class="dropdown-menu" x-placement="bottom-start" style="position: absolute; will-change: transform; top: 0px; left: 0px; transform: translate3d(0px, 38px, 0px);">
                                     <button data-message="Are you sure, you want to change this campaign status?" data-action=' . route('customer.campaign.status', ['id' => $q->id, 'status' => 'paused']) . '
                                        data-input={"_method":"post"} data-toggle="modal" data-target="#modal-confirm" class="dropdown-item">
                                                    Pause
                                     </button>
                                </div>';
                } elseif ($q->status == 'failed') {
                    return '  <button type="button" class="btn light btn-sm btn-danger">Failed</button> <br>' . $q->import_fail_message;
                } elseif ($q->status == 'importing') {
                    return "<span data-id='" . $q->id . "' class='importing'> <i class=\"fas fa-spinner fa-pulse\"></i> importing</span>";
                } else if ($q->status == 'completed') {
                    return ' <button type="button" class="btn light btn-sm btn-primary">Completed</button>';
                } else {
                    return '<button type="button" class="btn light btn-sm btn-warning dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                Pause
                               </button>
                                <div class="dropdown-menu" x-placement="bottom-start" style="position: absolute; will-change: transform; top: 0px; left: 0px; transform: translate3d(0px, 38px, 0px);">
                                     <button data-message="Are you sure, you want to change this campaign status?" data-action=' . route('customer.campaign.status', ['id' => $q->id, 'status' => 'running']) . '
                                        data-input={"_method":"post"} data-toggle="modal" data-target="#modal-confirm" class="dropdown-item">
                                                    Running
                                     </button>
                                </div>';
                }
            })->addColumn('action', function ($q) {
                $report = '<a href="' . route('customer.campaign.overview', [$q->id]) . '" class="btn light btn-sm btn-success mr-2" title="Statistic"><i class="fa fa-eye"></i></a>';
                return $report . '<a href="' . route('customer.campaign.statistic', [$q->id]) . '" target="_blank" class="btn light btn-sm btn-info mr-2" title="Statistic"><i class="fa fa-file"></i></a>' . '<button class="btn btn-sm btn-danger" data-message="Are you sure, you want to delete this campaign? <br> <br> <small>N.B: This will delete all messages including sent and queue related to this campaign.</small>"
                                        data-action=' . route('customer.campaign.destroy', [$q]) . '
                                        data-input={"_method":"delete"}
                                        data-toggle="modal" data-target="#modal-confirm" title="Delete"><i class="fa fa-trash"></i></button>';
            })->rawColumns(['title', 'action', 'status'])->toJson();
    }


    public function overview($id)
    {
        $campaign = Campaign::where('id', $id)->firstOrFail();
        $short_link_ids = ShortLink::where('customer_id', auth('customer')->user()->id)->where('campaign_id', $campaign->id)->pluck('id');
        $short_links = ShortLink::where('customer_id', auth('customer')->user()->id)->where('campaign_id', $campaign->id)->get();

        $data['total_contact'] = SmsQueue::where('campaign_id', $campaign->id)->count();
        $data['overviews'] = ShortLinkOverView::whereIn('short_link_id', $short_link_ids)->orderByDesc('created_at')->with('contact')->get();
        $data['short_links'] = $short_links;
        $data['campaign_id'] = $id;

        return view('customer.campaign.overview', $data);
    }

    public function getCampaignStats($id)
    {
        $customer = auth('customer')->user();
        $campaign = Campaign::where('customer_id', $customer->id)->where('id', $id)->firstOrFail();

        // Try to get stats from sms_queues (new campaigns)
        $queueTotal = $customer->sms_queues()->where('campaign_id', $campaign->id)->count();

        if ($queueTotal > 0) {
            // New campaign - use sms_queues
            $totalSms = $queueTotal;

            // Count delivered messages (sent or delivered status)
            $deliveredSms = $customer->sms_queues()
                ->where('campaign_id', $campaign->id)
                ->whereIn('status', ['sent', 'delivered'])
                ->count();

            // Count failed messages (regardless of schedule_completed)
            $failedSms = $customer->sms_queues()
                ->where('campaign_id', $campaign->id)
                ->where('status', 'failed')
                ->count();

            // Count running/pending messages
            $runningSms = $customer->sms_queues()
                ->where('campaign_id', $campaign->id)
                ->whereIn('status', ['pending', 'processing', 'running', 'paused'])
                ->count();
        } else {
            // Old campaign - use message_logs
            $totalSms = \DB::table('message_logs')
                ->where('campaign_id', $campaign->id)
                ->count();

            $deliveredSms = \DB::table('message_logs')
                ->where('campaign_id', $campaign->id)
                ->where('status', 'succeed')
                ->count();

            $failedSms = \DB::table('message_logs')
                ->where('campaign_id', $campaign->id)
                ->where('status', 'failed')
                ->count();

            $runningSms = \DB::table('message_logs')
                ->where('campaign_id', $campaign->id)
                ->where('status', 'sent')
                ->count();
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'total' => $totalSms,
                'delivered' => $deliveredSms,
                'failed' => $failedSms,
                'running' => $runningSms
            ]
        ]);
    }

    public function getUrlResult(Request $request)
    {
        if (!$request->id || !$request->campaign_id) {
            return response()->json(['status' => 'failed']);
        }

        $short_link = ShortLink::where('customer_id', auth('customer')->user()->id)->where('campaign_id', $request->campaign_id)->where('id', $request->id)->first();
        if (!$short_link) {
            return response()->json(['status' => 'failed']);
        }
        $clicked = ShortLinkOverView::where('short_link_id', $short_link->id)->count();

        return response()->json(['status' => 'success', 'clicked' => $clicked]);
    }

    public function allSenders(Request $request)
    {
        $customer = auth('customer')->user();

        $fromGroups = $customer->from_groups()->where('type', $request->type)->get();
        $numbers = $customer->numbers()->where('expire_date','>', now());
        if ($request->from_selected_type == 'sms') {
            $numbers->where('sms_capability', 'yes');
        } else if ($request->from_selected_type == 'mms') {
            $numbers->where('mms_capability', 'yes');
        } else if ($request->from_selected_type == 'whatsapp') {
            $numbers->where('whatsapp_capability', 'yes');
        } else if ($request->from_selected_type == 'voicecall') {
            $numbers->where('voice_capability', 'yes');
        }

        $numbers = $numbers->get();
        $usersFormGroups = [];
        $usersFormNumbers = [];
        if ($request->from_selected_type != 'mms') {
            foreach ($fromGroups as $group) {
                $usersFormGroups[] = ['value' => $group->name, 'id' => $group->id, 'type' => 'group'];
            }
        }
        if ($request->type != 'sender_id') {
            foreach ($numbers as $key => $number) {
                $usersFormNumbers[] = ['number' => $number->number, 'type' => 'from'];
            }
        }

        if ($request->type == 'sender_id') {
            $senderIds = $customer->sender_ids->where('is_dlt','no')->where('expire_date','>', now());
            foreach ($senderIds as $senderId) {
                $usersFormNumbers[] = ['number' => $senderId->sender_id, 'id' => $senderId->id, 'type' => 'from'];
            }
        }


        return response()->json(['number' => $usersFormNumbers, 'groups' => $usersFormGroups, 'status' => 'success']);
    }

    public function create()
    {
        $customer = auth('customer')->user();
        $current_plan = $customer->plan;
        if (!$current_plan)
            return back()->withErrors(['failed' => trans('customer.messages.empty_plan')]);

        $data['templates'] = SmsTemplate::where('customer_id', $customer->id)->where('status', 'active')->get();
        $data['groups'] = $customer->groups()->withCount('contacts')->get();
        $data['from_groups'] = $customer->from_groups;

        $usersFormGroups = [];
        $usersFormNumbers = [];
        $from_groups = $customer->from_groups()->where('type', 'number')->get();
        foreach ($from_groups as $group) {
            $usersFormGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_numbers = $customer->numbers()->where('sms_capability', 'yes')->get();
        foreach ($all_numbers as $key => $number) {
            $usersFormNumbers[] = ['number' => $number->number, 'type' => 'from'];
        }

        $usersFormSenderIdGroups = [];
        $usersFormSenders = [];
        $from_groups = $customer->from_groups()->where('type', 'sender_id')->get();
        foreach ($from_groups as $group) {
            $usersFormSenderIdGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_senders = $customer->numbers()->where('sms_capability', 'yes')->get();
        foreach ($all_senders as $key => $number) {
            $usersFormSenders[] = ['number' => $number->sender_id, 'id' => $number->id, 'type' => 'from'];
        }

        $data['users_from_groups'] = $usersFormGroups;
        $data['users_from_number'] = $usersFormNumbers;

        $data['senderid_from_groups'] = $usersFormSenderIdGroups;
        $data['from_sender_ids'] = $usersFormSenders;
        $data['plain_sms'] = $current_plan->plain_sms ? intval($current_plan->plain_sms, '0') : 1;
        $data['staffs'] = Customer::where('admin_id', auth('customer')->user()->id)->where('type', 'staff')->get();
        return view('customer.campaign.create', $data);
    }

    public function getTemplate(Request $request)
    {

        $customer = auth('customer')->user();
        $template = SmsTemplate::where('id', $request->template_id)->where('customer_id', $customer->id)->first();

        return response()->json(['status' => 'success', 'data' => $template->body]);
    }

    public function createRedesigned()
    {
        $customer = auth('customer')->user();
        $current_plan = $customer->plan;
        if (!$current_plan)
            return back()->withErrors(['failed' => trans('customer.messages.empty_plan')]);
        $data['templates'] = SmsTemplate::where('customer_id', $customer->id)->where('status', 'active')->get();
        $data['groups'] = $customer->groups()->withCount('contacts')->get();
        $data['from_groups'] = $customer->from_groups;
        $usersFormGroups = [];
        $usersFormNumbers = [];
        $from_groups = $customer->from_groups()->where('type', 'number')->get();
        foreach ($from_groups as $group) {
            $usersFormGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_numbers = $customer->numbers()->where('sms_capability', 'yes')->get();
        foreach ($all_numbers as $key => $number) {
            $usersFormNumbers[] = ['number' => $number->number, 'type' => 'from'];
        }
        $usersFormSenderIdGroups = [];
        $usersFormSenders = [];
        $from_groups = $customer->from_groups()->where('type', 'sender_id')->get();
        foreach ($from_groups as $group) {
            $usersFormSenderIdGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_senders = $customer->numbers()->where('sms_capability', 'yes')->get();
        foreach ($all_senders as $key => $number) {
            $usersFormSenders[] = ['number' => $number->sender_id, 'id' => $number->id, 'type' => 'from'];
        }
        $data['users_from_groups'] = $usersFormGroups;
        $data['users_from_number'] = $usersFormNumbers;
        $data['senderid_from_groups'] = $usersFormSenderIdGroups;
        $data['from_sender_ids'] = $usersFormSenders;
        $data['plain_sms'] = $current_plan->plain_sms ? intval($current_plan->plain_sms, '0') : 1;
        $data['staffs'] = Customer::where('admin_id', auth('customer')->user()->id)->where('type', 'staff')->get();
        return view('customer.campaign.create-redesigned', $data);
    }

    public function createBeta()
    {
        $customer = auth('customer')->user();
        $current_plan = $customer->plan;
        if (!$current_plan)
            return back()->withErrors(['failed' => trans('customer.messages.empty_plan')]);

        // Use same data preparation logic as original create method
        $data = $this->prepareCreateData();
        return view('customer.campaign.create-beta', $data);
    }

    private function prepareCreateData()
    {
        $customer = auth('customer')->user();
        $current_plan = $customer->plan;

        $data['templates'] = SmsTemplate::where('customer_id', $customer->id)->where('status', 'active')->get();
        $data['groups'] = $customer->groups()->withCount('contacts')->get();
        $data['from_groups'] = $customer->from_groups;

        // Prepare from groups and numbers for Number type
        $usersFormGroups = [];
        $usersFormNumbers = [];
        $from_groups = $customer->from_groups()->where('type', 'number')->get();
        foreach ($from_groups as $group) {
            $usersFormGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_numbers = $customer->numbers()->where('sms_capability', 'yes')->get();
        foreach ($all_numbers as $key => $number) {
            $usersFormNumbers[] = ['number' => $number->number, 'type' => 'from'];
        }

        // Prepare from groups and numbers for Sender ID type
        $usersFormSenderIdGroups = [];
        $usersFormSenders = [];
        $from_groups = $customer->from_groups()->where('type', 'sender_id')->get();
        foreach ($from_groups as $group) {
            $usersFormSenderIdGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_senders = $customer->numbers()->where('sms_capability', 'yes')->get();
        foreach ($all_senders as $key => $number) {
            $usersFormSenders[] = ['number' => $number->sender_id, 'id' => $number->id, 'type' => 'from'];
        }

        $data['users_from_groups'] = $usersFormGroups;
        $data['users_from_number'] = $usersFormNumbers;
        $data['senderid_from_groups'] = $usersFormSenderIdGroups;
        $data['from_sender_ids'] = $usersFormSenders;
        $data['plain_sms'] = $current_plan->plain_sms ? intval($current_plan->plain_sms, '0') : 1;
        $data['staffs'] = Customer::where('admin_id', auth('customer')->user()->id)->where('type', 'staff')->get();

        return $data;
    }

    public function get_from_numbers(Request $request)
    {
        $customer = auth('customer')->user();
        if ($request->type == 'sms') {
            $type = 'number';
        } else if ($request->type == 'mms') {
            $type = 'mms';
        } else if ($request->type == 'whatsapp') {
            $type = 'whatsapp';
        } else if ($request->type == 'voicecall') {
            $type = 'voicecall';
        }

        if (!$type) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid type']);
        }
        $groups = $customer->from_groups()->where('type', $type)->get();
        $numbers = $customer->numbers();

        if ($request->type == 'sms') {
            $numbers = $numbers->where('sms_capability', 'yes');
        }
        if ($request->type == 'mms') {
            $numbers = $numbers->where('mms_capability', 'yes');
        }
        if ($request->type == 'whatsapp') {
            $numbers = $numbers->where('whatsapp_capability', 'yes');
        }
        if ($request->type == 'voicecall') {
            $numbers = $numbers->where('voice_capability', 'yes');
        }

        $numbers = $numbers->get();

        $usersFormGroups = [];
        $usersFormNumbers = [];
        foreach ($groups as $group) {
            $usersFormGroups[] = ['value' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        foreach ($numbers as $key => $number) {
            $usersFormNumbers[] = ['value' => $number->number, 'number' => $number->number, 'type' => 'from'];
        }
        return response()->json(['numbers' => $usersFormNumbers, 'groups' => $usersFormGroups, 'status' => 'success']);
    }

    /**
     * Send a test message to verify campaign content before sending.
     * This does NOT create a campaign - it sends 1-2 messages directly.
     */
    public function sendTest(Request $request)
    {
        $request->validate([
            'test_numbers' => 'required|string|max:500',
            'message' => 'required|string|max:1600',
            'from_number' => 'required|string',
            'message_type' => 'required|in:sms,mms',
        ]);

        $customer = auth('customer')->user();
        $customerId = $customer->id;

        // Parse test numbers (comma or newline separated, max 3)
        $rawNumbers = preg_split('/[\s,]+/', trim($request->test_numbers));
        $numbers = [];
        foreach ($rawNumbers as $num) {
            $num = preg_replace('/[^0-9]/', '', trim($num));
            if (empty($num)) continue;
            // Ensure US numbers have country code
            if (strlen($num) === 10) {
                $num = '1' . $num;
            }
            if (strlen($num) >= 10) {
                $numbers[] = $num;
            }
        }

        $numbers = array_unique(array_slice($numbers, 0, 3)); // Max 3 test numbers

        if (empty($numbers)) {
            return response()->json(['status' => 'error', 'message' => 'No valid phone numbers provided.'], 422);
        }

        // Verify the from number belongs to this customer
        $fromNumber = $request->from_number;
        $customerNumber = \App\Models\CustomerNumber::where('customer_id', $customerId)
            ->where('number', $fromNumber)
            ->first();

        if (!$customerNumber) {
            // Check sender IDs
            $senderId = SenderId::where('customer_id', $customerId)
                ->where('sender_id', $fromNumber)
                ->where('status', 'active')
                ->first();
            if (!$senderId) {
                return response()->json(['status' => 'error', 'message' => 'Sender number not authorized.'], 422);
            }
            $gatewayId = $senderId->dynamic_gateway_id ?? 1;
        } else {
            $gatewayId = $customerNumber->dynamic_gateway_id ?? 1;
        }

        // Process MMS files if present
        $messageFilesJson = null;
        if ($request->message_type === 'mms' && $request->hasFile('message_files')) {
            try {
                $processor = new MmsFileProcessor();
                $processedFiles = $processor->processFiles($request->file('message_files'));
                $cdnUrls = [];
                if (is_array($processedFiles)) {
                    foreach ($processedFiles as $processedFile) {
                        if (isset($processedFile['cdn_url'])) {
                            $cdnUrls[] = $processedFile['cdn_url'];
                        }
                    }
                }
                if (!empty($cdnUrls)) {
                    $messageFilesJson = json_encode($cdnUrls);
                }
            } catch (\Exception $e) {
                Log::error('Test send MMS processing failed', ['error' => $e->getMessage()]);
                return response()->json(['status' => 'error', 'message' => 'Failed to process MMS files: ' . $e->getMessage()], 500);
            }
        }

        $smsType = $request->message_type;
        $sentCount = 0;
        $errors = [];

        foreach ($numbers as $toNumber) {
            try {
                // Look up contact by phone number to resolve template tags
                $messageBody = $request->message;
                $contact = Contact::where('customer_id', $customerId)
                    ->where(function ($q) use ($toNumber) {
                        $q->where('number', $toNumber)
                          ->orWhere('number', ltrim($toNumber, '1'))
                          ->orWhere('number', '1' . $toNumber);
                    })
                    ->first();

                if ($contact) {
                    $messageBody = str_replace('{first_name}', $contact->first_name ?: '', $messageBody);
                    $messageBody = str_replace('{last_name}', $contact->last_name ?: '', $messageBody);
                    $messageBody = str_replace('{phone}', $toNumber, $messageBody);
                    $messageBody = str_replace('{email}', $contact->email ?: '', $messageBody);
                    $messageBody = str_replace('{city}', $contact->city ?: '', $messageBody);
                    $messageBody = str_replace('{state}', $contact->state ?: '', $messageBody);
                    $messageBody = str_replace('{zip_code}', $contact->zip_code ?: '', $messageBody);
                } else {
                    // No contact found - replace with friendly defaults
                    $messageBody = str_replace('{first_name}', 'there', $messageBody);
                    $messageBody = str_replace('{last_name}', '', $messageBody);
                    $messageBody = str_replace('{phone}', $toNumber, $messageBody);
                    $messageBody = str_replace('{email}', '', $messageBody);
                    $messageBody = str_replace('{city}', '', $messageBody);
                    $messageBody = str_replace('{state}', '', $messageBody);
                    $messageBody = str_replace('{zip_code}', '', $messageBody);
                }

                // Clean up double spaces from empty replacements
                $messageBody = preg_replace('/  +/', ' ', trim($messageBody));

                // Create sms_queue entry
                $queueId = DB::table('sms_queues')->insertGetId([
                    'customer_id' => $customerId,
                    'from' => $fromNumber,
                    'to' => $toNumber,
                    'body' => $messageBody,
                    'message_files' => $messageFilesJson,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'status' => 'pending',
                    'is_auto_reply' => false,
                    'dynamic_gateway_id' => $gatewayId,
                    'message_id' => 0,
                    'from_type' => 'test_send',
                ]);

                DB::table('sms_queues')->where('id', $queueId)->update(['message_id' => $queueId]);

                // Note: No message_logs entry created here - SendSms job handles that
                // This prevents test messages from appearing in chat history

                // Dispatch via queue
                $queueMessage = SmsQueue::find($queueId);
                if ($queueMessage) {
                    $queueType = \App\Services\CustomerQueueRouter::inferQueueType($messageFilesJson);
                    \App\Services\CustomerQueueRouter::registerQueue($customerId, $queueType);
                    \App\Jobs\SendSms::dispatch($queueMessage, $smsType)
                        ->onQueue(\App\Services\CustomerQueueRouter::getQueue($customerId, $queueType));
                }

                $sentCount++;
            } catch (\Exception $e) {
                Log::error('Test send failed', ['to' => $toNumber, 'error' => $e->getMessage()]);
                $errors[] = $toNumber;
            }
        }

        if ($sentCount > 0) {
            return response()->json([
                'status' => 'success',
                'message' => "Test message queued to {$sentCount} number(s).",
                'sent_to' => $numbers,
                'errors' => $errors,
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'Failed to send test messages.'], 500);
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {

            // ===== DUPLICATE PREVENTION SYSTEM =====
            // 1. Check for submission token (prevents double form submission)
            // IMPORTANT: Skip duplicate check when regenerate=true (XLSXCampaignCreateJob re-entry)
            // The job needs to re-enter store() with the same token to complete the campaign
            if ($request->submission_token && !isset($request->regenerate)) {
                $existingCampaign = Campaign::where('submission_token', $request->submission_token)->first();
                if ($existingCampaign) {
                    Log::warning('Duplicate campaign submission attempt blocked', [
                        'customer_id' => auth('customer')->id(),
                        'submission_token' => $request->submission_token,
                        'existing_campaign_id' => $existingCampaign->id,
                        'ip_address' => $request->ip()
                    ]);
                    return redirect()->route('customer.campaign.index')
                        ->with('success', 'Campaign "' . $existingCampaign->title . '" has already been created.');
                }
            }

            // 2. Time-based duplicate detection (prevents rapid resubmission)
            // IMPORTANT: Skip when regenerate=true (XLSXCampaignCreateJob re-entry)
            if (!isset($request->regenerate)) {
                $customerId = auth('customer')->id();
                $recentCampaign = Campaign::where('customer_id', $customerId)
                    ->where('title', $request->title)
                    ->where('created_at', '>', now()->subMinutes(5))
                    ->first();

                if ($recentCampaign) {
                    Log::warning('Time-based duplicate campaign blocked', [
                        'customer_id' => $customerId,
                        'title' => $request->title,
                        'recent_campaign_id' => $recentCampaign->id,
                        'time_diff_seconds' => now()->diffInSeconds($recentCampaign->created_at)
                    ]);
                    return redirect()->route('customer.campaign.index')
                        ->with('success', 'Campaign "' . $recentCampaign->title . '" was recently created. Please wait before creating another with the same title.');
                }
            }

            // 3. Generate unique submission token for this request
            $submissionToken = Str::uuid()->toString();

            if (env("APP_DEMO")) {
                return redirect()->back()->withErrors(['msg' => trans('admin.app_demo_message')]);
            }

            if (!$request->start_date) {
                $start_date = now()->format('Y-m-d');
                $request['start_date'] = $start_date;
            }

            if (!$request->end_date) {
                $end_date = now()->format('Y-m-d');
                $request['end_date'] = $end_date;
            }

            if (!$request->start_time) {
                $start_time = now()->format('H:i');
                $request['start_time'] = $start_time;
            }

            if (!$request->end_time) {
                $end_time = (now()->addSeconds(10))->format('H:i');
                $request['end_time'] = $end_time;
            }
            
            if ($request->start_time > $request->end_time) {
                return back()->withErrors(['failed' => trans('The start time must be earlier than the end time.')]);
            }
            if ($request->start_date > $request->end_date) {
                return back()->withErrors(['failed' => trans('The start date must be earlier than the end date.')]);
            }
            
            if (!isset($request->regenerate)) {
                // Allow empty template_body if MMS files are present
                $bodyRequired = $request->message_files ? 'nullable' : 'required';
                
                $request->validate([
                    'title' => 'required',
                    'start_date' => 'required',
                    'template_body' => $bodyRequired,
                    'end_date' => 'required',
                    'start_time' => 'required',
                    'end_time' => 'required',
                ]);
            }
            if ($request->customer_id) {
                $customer = Customer::findOrFail($request->customer_id);
            } else {
                $customer = auth('customer')->user();
            }


            $current_plan = $customer->plan;
            if (!$current_plan)
                return back()->withErrors(['failed' => trans('customer.messages.empty_plan')]);

            if ($current_plan->unlimited_sms_send == 'no') {
                $sendlimit_expire = $current_plan->created_at->addMonths(1);
                $total_sms_queue = auth('customer')->user()->sms_queues()->whereBetween('created_at', [$current_plan->created_at, $sendlimit_expire])->count();

                if ($sendlimit_expire < now()) {
                    return redirect()->route('customer.billing.index')->withErrors(['failed' => trans('customer.messages.sms_limit_expired')]);
                }
                if ($current_plan->sms_sending_limit <= $total_sms_queue) {
                    return redirect()->route('customer.billing.index')->withErrors(['failed' => trans('admin.messages.sms_limit_ended')]);
                }
            }

            $coverages = Coverage::whereIn('id', json_decode($current_plan->coverage_ids))->get();


            $coverage_rate = [];
            if ($coverages) {
                foreach ($coverages as $coverage) {
                    if ($request->from_selected_type == 'sms') {
                        $coverage_rate[$coverage->country_code] = $coverage->plain_sms;
                    } else if ($request->from_selected_type == 'mms') {
                        $coverage_rate[$coverage->country_code] = $coverage->send_mms;
                    } else if ($request->from_selected_type == 'whatsapp') {
                        $coverage_rate[$coverage->country_code] = $coverage->send_voice_sms;
                    } else if ($request->from_selected_type == 'voicecall') {
                        $coverage_rate[$coverage->country_code] = $coverage->send_whatsapp_sms;
                    }
                }
            }


            if (!$request->regenerate) {
                $to = [];
            }

            $totalTo = [];
            $totalSmsAmount = 0;

            if ($request->recipient_type == 'group') {
                $totalTo = [];
                $totalSmsAmount = 0;
                $findStaffContactNumber = [];

                // DEBUG LOGGING
                \Log::info('CampaignController: Processing group recipients', [
                    'groups' => $request->groups,
                    'coverage_rate_keys' => array_keys($coverage_rate),
                    'from_selected_type' => $request->from_selected_type
                ]);

                // FIXED 2026-02-02: Use chunked DB query instead of Eloquent relationship
                // to handle 100k+ contacts without timeout/memory issues
                $groupIds = $request->groups;
                $chunkSize = 10000;
                
                foreach ($groupIds as $groupId) {
                    $offset = 0;
                    while (true) {
                        $contacts = \DB::table('contact_groups')
                            ->join('contacts', 'contacts.id', '=', 'contact_groups.contact_id')
                            ->where('contact_groups.group_id', $groupId)
                            ->select('contacts.id', 'contacts.contact_dial_code', 'contacts.number')
                            ->offset($offset)
                            ->limit($chunkSize)
                            ->get();
                        
                        if ($contacts->isEmpty()) {
                            break;
                        }
                        
                        foreach ($contacts as $contact) {
                            if (isset($coverage_rate[str_replace('+', '', $contact->contact_dial_code)])) {
                                $totalTo[] = $contact->contact_dial_code . $contact->number;
                                $totalSmsAmount = $totalSmsAmount + $coverage_rate[str_replace('+', '', $contact->contact_dial_code)];
                                $findStaffContactNumber[$contact->number] = $contact->id;
                            }
                        }
                        
                        $offset += $chunkSize;
                        unset($contacts); // Free memory
                    }
                }

                // Rename pre-imported group to campaign title (when sent via import → group path)
                if ($request->title && count($groupIds) === 1) {
                    Group::where('id', $groupIds[0])
                        ->where('name', 'LIKE', 'Campaign Import%')
                        ->update(['name' => $request->title]);
                }

                // DEBUG LOGGING
                \Log::info('CampaignController: Group processing complete', [
                    'totalTo_count' => count($totalTo),
                    'totalSmsAmount' => $totalSmsAmount
                ]);

            } else if ($request->recipient_type == 'paste_number') {
                $request_paste_number = preg_replace('/\s+/', ',', str_replace(array("\r\n", "\r", "\n"), ' ', trim($request->paste_numbers)));
                $recipient_numbers = explode(',', $request_paste_number);
                $recipient_numbers = array_unique($recipient_numbers);
                $insertContact = [];
                foreach ($recipient_numbers as $recipient_number) {
                    $number_code = getCountryDialCode($recipient_number);
                    $number_without_code = getPhoneNumberWithoutDialCode($recipient_number);
                    if (isset($coverage_rate[str_replace('+', '', $number_code)])) {
                        $totalTo[] = $number_without_code;
                        $totalSmsAmount = $totalSmsAmount + $coverage_rate[str_replace('+', '', $number_code)];

                        $insertContact[] = [
                            'customer_id' => auth('customer')->user()->id,
                            'contact_dial_code' => $number_code,
                            'number' => $number_without_code
                        ];
                    }
                }

                if (!$insertContact || count($insertContact) <= 0) {
                    return redirect()->back()->withErrors(['failed' => trans('customer.messages.coverage_not_match')]);
                }

                if ($insertContact) {
                    $customer->contacts()->createMany($insertContact);
                }
            }

            if ($request->recipient_type != 'import_xls') {
                $totalTo = array_unique($totalTo);

                if (count($totalTo) <= 0) {
                    return redirect()->back()->withErrors(['failed' => trans('customer.messages.select_one_group')]);
                }
                // FIXED 2026-02-02: Chunk the opt-out check to avoid MySQL "too many placeholders" error
                $onException = [];
                foreach (array_chunk($totalTo, 10000) as $chunk) {
                    $chunkExceptions = Exception::where('customer_id', auth('customer')->id())
                        ->whereIn('number', $chunk)
                        ->pluck('number')
                        ->toArray();
                    $onException = array_merge($onException, $chunkExceptions);
                }
                $to = array_values(array_diff($totalTo, $onException));

                // Apply suppression list if provided (used when pre-imported group sent as recipient_type=group)
                if ($request->has('suppressed_contacts') && $request->suppressed_contacts) {
                    $suppressedContacts = json_decode($request->suppressed_contacts, true);
                    if (is_array($suppressedContacts) && count($suppressedContacts) > 0) {
                        $suppressedSet = array_flip($suppressedContacts);
                        $beforeCount = count($to);
                        $to = array_values(array_filter($to, function($num) use ($suppressedSet) {
                            return !isset($suppressedSet[$num]);
                        }));
                        Log::info('CampaignController: Applied suppression list', [
                            'before' => $beforeCount,
                            'suppressed' => count($suppressedContacts),
                            'after' => count($to)
                        ]);
                    }
                }

            } else if (!isset($request->regenerate)) {

            }

            if (isset($request->regenerate)) {
                // FIXED 2026-02-02: Chunk the opt-out check to avoid MySQL "too many placeholders" error
                $onException = [];
                foreach (array_chunk($totalTo, 10000) as $chunk) {
                    $chunkExceptions = Exception::where('customer_id', auth('customer')->id())
                        ->whereIn('number', $chunk)
                        ->pluck('number')
                        ->toArray();
                    $onException = array_merge($onException, $chunkExceptions);
                }
                $to = array_values(array_diff($totalTo, $onException));
                
                \Log::info('CampaignController: Opt-out check complete (regenerate)', [
                    'totalTo' => count($totalTo),
                    'optOut' => count($onException),
                    'to' => count($to)
                ]);
                
                if (count($to) <= 0) {
                    return redirect()->back()->withErrors(['failed' => trans('customer.messages.unavailable_to_numbers')]);
                }
            }
            //subtracting one sms TODO:: will need to count text and sub that
            $wallet = auth('customer')->user()->wallet()->first();


            // Count Template Body Characters
            $totalCount = 1;
//            $requestCharacters=implode('',$request->template_body);
            $requestCharacters = $request->template_body;
            $characters = mb_strlen($requestCharacters, "UTF-8");
            if (strlen($requestCharacters) != strlen(utf8_decode($requestCharacters))) {
                if ($characters && $characters > 70) {
                    $grandTotal = ceil($characters / 70);
                    if ($grandTotal > 1)
                        $totalCount = $grandTotal;
                }
            } else {
                if ($characters && $characters > 160) {
                    $grandTotal = ceil($characters / 160);
                    if ($grandTotal > 1)
                        $totalCount = $grandTotal;
                }
            }

            $totalToNumbers = ($totalSmsAmount * $totalCount);

            if ($current_plan) {
                if ($wallet->credit < $totalToNumbers) {
                    return redirect()->back()->withErrors(['failed'=> trans('customer.messages.not_enough_sms')])->withInput();
                }
            }


            $allGroupIds = [];
            $allFromNumber = [];


            if (!isset($request->regenerate)) {
                if ($request->type == 'number') {
                    foreach ($request->from_number as $item) {
                        $number = (array)json_decode($item);
                        if (isset($number['type'])) {
                            if ($number['type'] == 'from') {
                                $allFromNumber[] = $number['number'];
                            } elseif ($number['type'] == 'group') {
                                $allGroupIds[] = $number['id'];
                            }
                        }
                    }

                    $fromGroups = FromGroup::where('status', 'active')->whereIn('id', $allGroupIds)->get();
                    foreach ($fromGroups as $from_group) {
                        foreach ($from_group->from_group_numbers as $from_number) {
                            $allFromNumber[] = $from_number->number;
                        }
                    }
                    $allNumbers = Number::whereIn('number', $allFromNumber)->get();

                    $find_gateway_id = [];
                    foreach ($allNumbers as $from_gateway) {
                        $find_gateway_id[$from_gateway->number] = $from_gateway->dynamic_gateway_id;
                    }

                } else if ($request->type == 'sender_id') {
                    $allFromSenderIds = [];
                    foreach ($request->from_number as $item) {
                        $number = (array)json_decode($item);
                        if (isset($number['type'])) {
                            if ($number['type'] == 'from') {
                                $allFromSenderIds[] = $number['id'];
                            } elseif ($number['type'] == 'group') {
                                $allGroupIds[] = $number['id'];
                            }
                        }
                    }

                    $senderIds = SenderId::whereIn('id', $allFromSenderIds)->get();
                    foreach ($senderIds as $senderid) {
                        $allFromNumber[] = $senderid->sender_id;
                    }
                    $allNumbers = $allFromNumber;

                    $find_gateway_id = [];
                    foreach ($senderIds as $from_gateway) {
                        $find_gateway_id[$from_gateway->sender_id] = $from_gateway->dynamic_gateway_id;
                    }
                } else {
                    $allFromNumber = [$request->whatsapp_from_number];
                }
            } else {
                $allFromNumber = $request->pre_generated_from;
                $find_gateway_id = $request->find_gateway_id;
            }

            $voice_obj = [];
            if ($request->language && $request->voice_type) {
                $voice_obj = [
                    'language' => $request->language,
                    'voice_type' => $request->voice_type
                ];
            }


            $allFromNumber = array_values(array_unique($allFromNumber));
            $from = $allFromNumber;

            if (!isset($request->campaign_id)) {
                $s_date=Carbon::parse($request->start_date);
                $e_date=Carbon::parse($request->end_date);

                $campaign = new Campaign();
                $campaign->title = $request->title;
                $campaign->customer_id = $customer->id;
                $campaign->from_number = json_encode($allFromNumber);
                $campaign->to_number = json_encode($to);
                $campaign->start_date = $s_date->format('Y/m/d');
                $campaign->end_date = $e_date->format('Y/m/d');
                $campaign->start_time = $request->start_time;
                $campaign->end_time = $request->end_time;
                $campaign->template_id = $request->template_id;
                $campaign->message_body = json_encode($request->template_body);

                // ===== DUPLICATE PREVENTION FIELDS =====
                $campaign->submission_token = $submissionToken;
                $campaign->processing_lock = 1; // Lock during processing
                $campaign->message_send_rate = 999999;
                $campaign->from_group_id = json_encode($allGroupIds);
                $campaign->status = 'importing';
                $campaign->from_type = $request->from_selected_type ?? 'sms'; // Set campaign type based on selection
                $campaign->save();


                // TODO::Replace Message Link (optional)
                // Default behavior is to track links (preserves existing behavior for older forms that don't send track_links)
                $trackLinks = $request->has('track_links') ? $request->boolean('track_links') : true;

                if ($trackLinks) {
                    $pattern = '#\bhttps?://[^,\s()<>]+(?:\([\w\d]+\)|([^,[:punct:]\s]|/))#';
                    $string = preg_replace('/\s+/', ' ', trim($request->template_body));
                    preg_match_all($pattern, $string, $matches);

                    if (isset($matches[0]) && count($matches[0]) > 0) {
                        foreach ($matches[0] as $index => $originalLink) {
                            $code = $this->generateShortCode($originalLink);

                            // Check if short link already exists for this customer and URL
                            $existingShortLink = ShortLink::where('customer_id', auth('customer')->user()->id)
                                ->where('short_code', $code)
                                ->first();

                            if ($existingShortLink) {
                                // Reuse existing short link - just update campaign_id to current campaign
                                $existingShortLink->campaign_id = $campaign->id;
                                $existingShortLink->save();
                                $shortLinkCode = $existingShortLink->short_code;
                            } else {
                                // Create new short link
                                $shortLink = new ShortLink();
                                $shortLink->customer_id = auth('customer')->user()->id;
                                $shortLink->url = $originalLink;
                                $shortLink->short_code = $code;
                                $shortLink->campaign_id = $campaign->id;
                                $shortLink->save();
                                $shortLinkCode = $code;
                            }

                            $request['template_body'] = str_replace($originalLink, route('shorten.url', [$shortLinkCode, 'c' => 'contact__id']), $request->template_body);
                        }
                    }
                }


                if ($request->staff_ids) {
                    $campaign_staffs = [];
                    foreach ($request->staff_ids as $staff_id) {
                        $campaign_staffs[] = [
                            'campaign_id' => $campaign->id,
                            'customer_id' => $customer->id,
                            'staff_id' => $staff_id,
                            'created_at' => now(),
                            'updated_at' => now()
                        ];
                    }
                    CampaignStaff::insert($campaign_staffs);

                    $genStaffContacts = [];
                    for ($i = 0; $i < count($to); $i += count($request->staff_ids)) {
                        for ($j = 0; $j < count($request->staff_ids); $j++) {
                            if (isset($to[$i + $j])) {
                                $genStaffContacts[$request->staff_ids[$j]][] = trim($to[$i + $j]);
                            }
                        }
                    }
                    if ($genStaffContacts) {
                        foreach ($genStaffContacts as $key => $genStaff) {
                            foreach ($genStaff as $contact) {
                                if (isset($findStaffContactNumber[getPhoneNumberWithoutDialCode($contact)])) {
                                    $new_staff_contact = new AssignStaffContact();
                                    $new_staff_contact->customer_id = auth('customer')->user()->id;
                                    $new_staff_contact->staff_id = $key;
                                    $new_staff_contact->contact_id = $findStaffContactNumber[getPhoneNumberWithoutDialCode($contact)];
                                    $new_staff_contact->campaign_id = $campaign->id;
                                    $new_staff_contact->save();
                                }
                            }
                        }
                    }
                }


            } else {
                $campaign = Campaign::findOrFail($request->campaign_id);
                $campaign->to_number = json_encode($to);
                $campaign->status = 'running';
                $campaign->save();


                $request['start_date'] = $campaign->start_date;
                $request['end_date'] = $campaign->end_date;
                $request['start_time'] = $campaign->start_time;
                $request['end_time'] = $campaign->end_time;
            }


            $totalSmsCredit = $totalToNumbers;
            if ($request->recipient_type != 'import_xls' && !isset($request->regenerate)) {
                if ($current_plan) {
                    $wallet->credit = $wallet->credit - $totalSmsCredit;
                    $wallet->save();
                }
            } else if (isset($request->regenerate)) {
                if ($current_plan) {
                    $wallet->credit = $wallet->credit - $totalSmsCredit;
                    $wallet->save();
                }
            }

            $totalToNumbersCount = 0;
            $totalFromNumbersCount = count($allFromNumber);
            $generatedToNumbers = [];
            $lastKey = end($from);
            
            \Log::info('CampaignController: Building generatedToNumbers', [
                'to_count' => count($to),
                'from_count' => count($from),
                'from' => $from,
                'to_sample' => array_slice($to, 0, 5)
            ]);
            
            for ($i = 0; $i < count($to); $i += count($from)) {
                for ($j = 0; $j < count($from); $j++) {
                    if (isset($to[$i + $j])) {
                        $generatedToNumbers[$from[$j]][] = trim($to[$i + $j]);
                        $totalToNumbersCount++;
                    }
                }
            }
            
            \Log::info('CampaignController: generatedToNumbers built', [
                'totalToNumbersCount' => $totalToNumbersCount,
                'generatedToNumbers_keys' => array_keys($generatedToNumbers),
                'sample_counts' => array_map(function($nums) { return count($nums); }, $generatedToNumbers)
            ]);

            $messageFiles = [];

            // Handle pre-processed MMS files from imported campaigns
            if (!empty($request->_processed_message_files)) {
                $messageFiles = $request->_processed_message_files;
                Log::info('Using pre-processed MMS files from import', [
                    'files_count' => count($messageFiles),
                    'files' => $messageFiles
                ]);
            }
            
            // Debug MMS request
            if ($request->from_selected_type === 'mms') {
                Log::info('MMS Campaign Debug', [
                    'from_selected_type' => $request->from_selected_type,
                    'hasFile_message_files' => $request->hasFile('message_files'),
                    'all_files' => $request->allFiles(),
                    'all_input' => $request->except(['_token', 'template_body'])
                ]);
            }
            
            // Validate MMS type requires files (either uploaded files or pre-processed files from import)
            if ($request->from_selected_type === 'mms' && !$request->hasFile('message_files') && empty($request->_processed_message_files)) {
                return back()->withErrors(['failed' => 'MMS campaigns require at least one media file. Please upload an image, video, or document.']);
            }
            
            if ($request->hasFile('message_files')) {
                Log::info('MMS files detected, starting processing', [
                    'files_count' => count($request->file('message_files')),
                    'file_names' => array_map(function($file) { return $file->getClientOriginalName(); }, $request->file('message_files'))
                ]);
                
                try {
                    $processor = new MmsFileProcessor();
                    $uploadedFiles = $request->file('message_files');

                    // Ensure we have an array of files
                    if (!$uploadedFiles || !is_array($uploadedFiles)) {
                        throw new \Exception('No valid files uploaded for MMS processing');
                    }

                    $processedFiles = $processor->processFiles($uploadedFiles);

                    // Ensure processedFiles is an array before foreach
                    if (is_array($processedFiles)) {
                        foreach ($processedFiles as $processedFile) {
                            if (isset($processedFile['cdn_url'])) {
                                $messageFiles[] = $processedFile['cdn_url'];
                            }
                        }
                    } else {
                        throw new \Exception('MMS file processing returned invalid data');
                    }
                    
                    Log::info("Campaign MMS files processed successfully", [
                        'campaign_type' => $request->from_selected_type,
                        'files_count' => count($messageFiles),
                        'files' => $messageFiles
                    ]);
                    
                } catch (\Exception $e) {
                    Log::error("Campaign MMS file processing failed: " . $e->getMessage(), [
                        'exception' => $e->getTraceAsString()
                    ]);
                    return back()->withErrors(['failed' => 'MMS file processing failed: ' . $e->getMessage()]);
                }
                
                // Double-check that files were actually processed
                if ($request->from_selected_type === 'mms' && empty($messageFiles)) {
                    Log::error("MMS campaign has no processed files despite file upload", [
                        'hasFile' => $request->hasFile('message_files'),
                        'fileCount' => $request->hasFile('message_files') ? count($request->file('message_files')) : 0
                    ]);
                    return back()->withErrors(['failed' => 'MMS file processing failed. Files could not be processed properly. Please check file formats and sizes.']);
                }
            } else if ($request->from_selected_type === 'mms') {
                Log::warning('MMS campaign submitted without files - this should not happen due to validation');
            }

            if ($request->recipient_type && $request->recipient_type == 'import_xls') {
                $importContact = new Group();
                $importContact->customer_id = $customer->id;
                $importContact->name = $request->title;
                $importContact->save();

                // Parse suppressed contacts if provided (from suppression list feature)
                $suppressedContacts = [];
                if ($request->has('suppressed_contacts') && $request->suppressed_contacts) {
                    $suppressedContacts = json_decode($request->suppressed_contacts, true);
                    if (!is_array($suppressedContacts)) {
                        $suppressedContacts = [];
                    }
                    Log::info('Suppressed contacts received', [
                        'count' => count($suppressedContacts),
                        'contacts' => array_slice($suppressedContacts, 0, 10) // Log first 10 for debugging
                    ]);
                }

                if ($request->hasFile('import_xls')) {
                    $data = $request->file('import_xls');
                    $fileName = $importContact->id . '.' . $data->getClientOriginalExtension();
                    $fileSize = $data->getSize();
                    $data->move(public_path() . '/uploads', $fileName);
                    $file_url = public_path() . '/uploads/' . $fileName;

                    // ============================================================
                    // ASYNC PATH FOR LARGE FILES (> 5MB)
                    // Added 2026-01-11 to prevent timeout on 100k+ campaigns
                    // Files > 5MB are processed in background via LargeExcelImportJob
                    // Small files continue with synchronous import (no change)
                    // ROLLBACK: Remove this if block to revert to sync-only
                    // ============================================================
                    $asyncThreshold = 2 * 1024 * 1024; // 2MB threshold - for xlsx efficiency
                    if ($fileSize > $asyncThreshold) {
                        Log::info('CampaignController: Large file detected, using async import', [
                            'campaign_id' => $campaign->id,
                            'file_size_mb' => round($fileSize / 1024 / 1024, 2),
                            'threshold_mb' => 2
                        ]);

                        // Parse CSV mapping if provided
                        $csvMapping = null;
                        if ($request->has('csv_mapping') && $request->csv_mapping) {
                            $csvMapping = json_decode($request->csv_mapping, true);
                        }

                        // Dispatch background job
                        LargeExcelImportJob::dispatch(
                            $customer->id,
                            $campaign->id,
                            $importContact->id,
                            $file_url,
                            $from,
                            $find_gateway_id,
                            $request->template_body,
                            $request->start_date,
                            $request->end_date,
                            $request->start_time,
                            $request->end_time,
                            $request->from_selected_type ?? 'sms',
                            $messageFiles,
                            $csvMapping,
                            $suppressedContacts
                        )->onQueue('default');

                        // Update campaign status
                        $campaign->status = 'importing';
                        $campaign->processing_lock = 1;
                        $campaign->save();

                        DB::commit();

                        // Return immediately - no waiting for import
                        return redirect()->route('customer.campaign.index')
                            ->with('success', 'Your campaign "' . $campaign->title . '" is being processed in the background. This may take a few minutes for large files. Refresh the page to check status.');
                    }
                    // ============================================================
                    // END ASYNC PATH - Continue with sync import for small files
                    // ============================================================

                    try {

                        /*Start*/
                        $startDate = new Carbon($request->start_date);
                        $endDate = new Carbon($request->end_date);
                        $startTime = new Carbon($request->start_time);
                        $endTime = new Carbon($request->end_time);
                        $difference_time = $startTime->diffInSeconds($endTime);
                        $difference_date = $startDate->diffInDays($endDate) + 1; // Add 1 to include both start and end date
                        $total_minute = $difference_time * $difference_date;
                        $send_speed = floor($total_minute / 2);
//                        $send_speed = floor($total_minute / $totalToNumbersCount);
                        /*End - FIXED: Removed subDay() bug that caused duplicate campaigns*/


                        // DEBUG: Check messageFiles before import
                        Log::info('CampaignController: Before Excel::import', [
                            'campaign_id' => $campaign->id,
                            'from_selected_type' => $request->from_selected_type ?? 'sms',
                            'messageFiles' => $messageFiles,
                            'messageFiles_count' => count($messageFiles)
                        ]);

                        // Parse CSV mapping data if provided
                        $csvMapping = null;
                        if ($request->has('csv_mapping') && $request->csv_mapping) {
                            $csvMapping = json_decode($request->csv_mapping, true);
                            Log::info('CSV mapping data received', [
                                'raw_data' => $request->csv_mapping,
                                'parsed_data' => $csvMapping
                            ]);
                        } else {
                            Log::info('No CSV mapping data received', [
                                'has_csv_mapping' => $request->has('csv_mapping'),
                                'csv_mapping_value' => $request->csv_mapping
                            ]);
                        }

                        // Use RawCampaignContactsImport to handle files with 20+ columns
                        // This avoids WithHeadingRow issues and uses manual header parsing
                        try {
                            Excel::import(new RawCampaignContactsImport($customer, $campaign->id, $importContact->id, $from, $find_gateway_id, $request->template_body, $request->start_date, $request->end_date, $request->start_time, $request->end_time, $request->from_selected_type ?? 'sms', $messageFiles, $csvMapping, $suppressedContacts), $file_url);

                            Log::info('Campaign import dispatched with RawCampaignContactsImport', [
                                'campaign_id' => $campaign->id,
                                'file' => $file_url,
                                'has_csv_mapping' => !empty($csvMapping),
                                'suppressed_contacts_count' => count($suppressedContacts)
                            ]);
                        } catch (\Exception $importEx) {
                            // Check if this is an OLE file format error
                            if (strpos($importEx->getMessage(), 'OLE file') !== false ||
                                strpos($importEx->getMessage(), 'not recognised') !== false) {

                                Log::warning("CampaignController: OLE file error detected, using CloudConvert", [
                                    'file' => $fileName,
                                    'error' => $importEx->getMessage()
                                ]);

                                // Use CloudConvert API to convert to CSV
                                $cloudConvert = new \App\Services\CloudConvertService();
                                $inputFormat = pathinfo($fileName, PATHINFO_EXTENSION);

                                $conversionResult = $cloudConvert->convertToCsv($file_url, $inputFormat);

                                if (!$conversionResult['success']) {
                                    throw new \Exception($conversionResult['error'] ?? 'CloudConvert conversion failed');
                                }

                                $csvPath = $conversionResult['file_path'];

                                Log::info("CampaignController: CloudConvert conversion successful", [
                                    'original' => $fileName,
                                    'csv' => basename($csvPath),
                                    'format' => $inputFormat
                                ]);

                                // Retry import with CSV file
                                Excel::import(new RawCampaignContactsImport($customer, $campaign->id, $importContact->id, $from, $find_gateway_id, $request->template_body, $request->start_date, $request->end_date, $request->start_time, $request->end_time, $request->from_selected_type ?? 'sms', $messageFiles, $csvMapping, $suppressedContacts), $csvPath);

                                // Clean up original file
                                @unlink($file_url);

                                Log::info('Campaign import completed after CloudConvert conversion', [
                                    'campaign_id' => $campaign->id,
                                    'file' => $csvPath,
                                    'suppressed_contacts_count' => count($suppressedContacts)
                                ]);
                            } else {
                                // Re-throw other exceptions
                                throw $importEx;
                            }
                        }
                    } catch (\Exception $ex) {
                        DB::rollBack();
                        Log::error('CampaignController: Import failed', [
                            'error' => $ex->getMessage(),
                            'file' => $file_url ?? 'unknown'
                        ]);
                        if (isset($ex->validator)) {
                            return redirect()->back()->withErrors($ex->validator->errors());
                        } else {
                            return redirect()->back()->withErrors(['msg' => 'Error importing file: ' . $ex->getMessage() . '. Please save your file as CSV format and try again.']);
                        }
                    }

                }
            } else {
                \Log::info('CampaignController: Starting CampaignCreateJob dispatch loop', [
                    'generatedToNumbers_count' => count($generatedToNumbers),
                    'find_gateway_id' => $find_gateway_id
                ]);
                
                foreach ($generatedToNumbers as $key => $toNumbers) {
                    $dynamic_gateway_id = isset($find_gateway_id[$key]) ? $find_gateway_id[$key] : '';
                    
                    \Log::info('CampaignController: Processing from number', [
                        'from_number' => $key,
                        'to_numbers_count' => count($toNumbers),
                        'dynamic_gateway_id' => $dynamic_gateway_id,
                        'gateway_id_isset' => isset($find_gateway_id[$key])
                    ]);
                    
                    if ($dynamic_gateway_id) {
                        /*Start*/
                        $startDate = new Carbon($request->start_date);
                        $endDate = new Carbon($request->end_date);
                        $startTime = new Carbon($request->start_time);
                        $endTime = new Carbon($request->end_time);
                        $difference_time = $startTime->diffInSeconds($endTime);
                        $difference_date = $startDate->diffInDays($endDate) + 1; // Add 1 to include both start and end date
                        $total_minute = $difference_time * $difference_date;
                        $send_speed = floor($total_minute / $totalToNumbersCount);
                        /*End - FIXED: Removed subDay() bug that caused duplicate campaigns*/

                        //create new message
                        $newMessage = new Message();
                        $newMessage->customer_id = $customer->id;
                        $newMessage->body = json_encode($request->template_body);
                        $newMessage->numbers = json_encode(['from' => $key, 'to' => $toNumbers]);
                        $newMessage->campaign_id = $campaign->id;
                        $newMessage->message_files = json_encode($messageFiles);
                        $newMessage->sender_type = $request->from_selected_type;
                        $newMessage->type = 'sent';
                        $newMessage->read = 'no';
                        $newMessage->voice_obj = json_encode($voice_obj);
                        $newMessage->save();

                        $others=[
                            'dynamic_gateway_id'=>$dynamic_gateway_id
                        ];
                        
                        \Log::info('CampaignController: About to dispatch CampaignCreateJob', [
                            'campaign_id' => $campaign->id,
                            'from' => $key,
                            'to_count' => count($toNumbers),
                            'gateway_id' => $dynamic_gateway_id,
                            'message_id' => $newMessage->id
                        ]);
                        
                        try {
                            CampaignCreateJob::dispatch($key, $toNumbers, $campaign, $newMessage, $totalToNumbersCount, $totalFromNumbersCount, $difference_date, $startDate, $startTime, $send_speed, $customer, $lastKey, $others);
                            
                            \Log::info('CampaignController: CampaignCreateJob dispatched successfully', [
                                'campaign_id' => $campaign->id
                            ]);
                        } catch (\Exception $e) {
                            \Log::error('CampaignController: CampaignCreateJob dispatch FAILED', [
                                'campaign_id' => $campaign->id,
                                'error' => $e->getMessage(),
                                'trace' => $e->getTraceAsString()
                            ]);
                            throw $e;
                        }
                    }
                }
            }

            // ===== UNLOCK CAMPAIGN AFTER SUCCESSFUL CREATION =====
            if (isset($campaign)) {
                $campaign->processing_lock = 0; // Unlock after successful processing

                // IMPORTANT: Don't set status to 'completed' for XLS imports!
                // XLS imports dispatch XLSXCampaignCreateJob which handles the actual sending.
                // Setting 'completed' here would mark it done BEFORE messages are sent.
                // The job will set the proper status after processing.
                if ($request->recipient_type != 'import_xls') {
                    $campaign->status = 'completed';
                }
                // For import_xls, the AfterImport event already set status to 'running'
                // and dispatched XLSXCampaignCreateJob - let that job handle completion

                $campaign->save();
            }

            DB::commit();
            return redirect()->route('customer.campaign.index')->with('success', trans('customer.messages.campaign_created'));
        } catch (\Exception $ex) {
            DB::rollBack();
            return redirect()->back()->withErrors(['failed' => $ex->getMessage()]);
        }

    }


    function generateShortCode($url)
    {
        $rand_length = ['5', '6', '7', '8', '10', '11', '12', '13', '14', '15', '17', '19', '20', '22', '25'];
        $rand_length_key = array_rand($rand_length);
        $rand_length = $rand_length[$rand_length_key];

        $hash = md5($url);
        // Extract a portion of the hash as the short code
        $shortCode = substr($hash, 0, $rand_length);
        return $shortCode;
    }

    public function destroy(Campaign $campaign)
    {
        if ($campaign->sms_queue) {
            $campaign->sms_queue()->delete();
        }
        if ($campaign->messages) {
            $campaign->messages()->delete();
        }
        $campaign->delete();

        return redirect()->route('customer.campaign.index')->with('success', trans('customer.messages.campaign_deleted'));
    }

    public function status(Request $request)
    {
        $request->validate([
            'status' => 'required|in:running,paused',
        ]);

        $customer = auth('customer')->user();
        $campaign = Campaign::where('customer_id', $customer->id)->where('id', $request->id)->firstOrFail();
        $campaign->status = $request->status;
        $campaign->save();

        SmsQueue::where('campaign_id', $campaign->id)->where('schedule_completed', 'no')->where('status', $request->status == 'paused' ? 'running' : 'paused')->update(['status' => $request->status]);

        return redirect()->route('customer.campaign.index')->with('success', trans('customer.messages.campiagn_status_changed'));

    }

    public function statistic($id)
    {
        $customer = auth('customer')->user();
        $campaign = $customer->campaings()->where('id', $id)->firstOrFail();
        $data['messageRunningLogs'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->orderBy('schedule_datetime')->whereIn('status', ['pending', 'processing', 'running'])->paginate(20, ['*'], 'running');
        $data['messagePausedLogs'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->orderBy('schedule_datetime')->where('status', 'paused')->paginate(20, ['*'], 'paused');
        $data['messageFailedLogs'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->orderBy('schedule_datetime')->where('status', 'failed')->paginate(20, ['*'], 'failed');
        $data['messageDeliveredLogs'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->orderBy('schedule_datetime')->whereIn('status', ['sent', 'delivered'])->paginate(20, ['*'], 'delivered');


        $data['totalSms'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->count();
        $data['totalDeliveredSms'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->whereIn('status', ['sent', 'delivered'])->count();
        $data['totalFailedSms'] = $customer->sms_queues()->where('campaign_id', $campaign->id)->where('status', 'failed')->count();


        return view('customer.campaign.statistic', $data);
    }

    public function checkImportStatus(Request $request)
    {
        $request_ids = json_decode($request->ids);
        if (!$request_ids || count($request_ids) <= 0) {
            return response()->json(['status' => 'failed']);
        }
        $hasChanged = auth('customer')->user()->campaings()->whereIn('id', $request_ids)->where('status', 'running')->count();

        return response()->json(['status' => 'success', 'data' => $hasChanged]);
    }

    public function checkDuplicates(Request $request)
    {
        \Log::info('CheckDuplicates called', [
            'method' => $request->method(),
            'has_file' => $request->hasFile('import_xls'),
            'has_mapping' => $request->has('csv_mapping'),
            'all_params' => array_keys($request->all())
        ]);

        $result = [];
        if ($request->isMethod('post') && $request->hasFile('import_xls')) {
            try {
                $randomId = Str::random(16);
                $file = $request->file('import_xls');

                \Log::info('File details', [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType()
                ]);

                // For large files (>2MB), process immediately and import to temporary group
                // User wants to see progress and actual contact count before proceeding
                if ($file->getSize() > 2097152) { // 2MB
                    $fileSizeMB = round($file->getSize() / 1048576, 2);

                    \Log::info('Large file detected - processing immediately into group', [
                        'file_size' => $file->getSize(),
                        'file_size_mb' => $fileSizeMB
                    ]);

                    try {
                        // Create temporary group for this import
                        $customer = auth('customer')->user();
                        $tempGroupName = "Campaign Import " . date('Y-m-d H:i:s');

                        $tempGroup = new Group();
                        $tempGroup->customer_id = $customer->id;
                        $tempGroup->name = $tempGroupName;
                        $tempGroup->import_status = 'running';
                        $tempGroup->save();

                        // Move uploaded file to permanent location
                        $fileName = $tempGroup->id . '.' . $file->getClientOriginalExtension();
                        $file->move(public_path() . '/uploads', $fileName);
                        $file_path = public_path() . '/uploads/' . $fileName;

                        // Parse CSV mapping
                        $csvMapping = null;
                        if ($request->has('csv_mapping')) {
                            $csvMapping = is_string($request->csv_mapping)
                                ? json_decode($request->csv_mapping, true)
                                : $request->csv_mapping;
                        }

                        \Log::info('Large file import dispatching to queue', [
                            'group_id' => $tempGroup->id,
                            'file_path' => $file_path,
                            'has_csv_mapping' => !empty($csvMapping)
                        ]);

                        // Dispatch async import job for large files to avoid browser timeout
                        ImportLargeContactFile::dispatch($file_path, $tempGroup->id, $customer->id, $csvMapping);

                        // Store validation files with group info
                        Storage::put("duplicates/" . $randomId . ".dp", json_encode([]));
                        Storage::put("imported/" . $randomId . ".valid", json_encode(['group_id' => $tempGroup->id]));

                        // Return immediate response - file is being processed in background
                        $result['valid_count'] = 0;
                        $result['duplicate_count'] = 0;
                        $result['invalid_count'] = 0;
                        $result['opt_out_count'] = 0;
                        $result['total_issues'] = 0;
                        $result['count'] = 0;
                        $result['file'] = $randomId;
                        $result['valid_numbers'] = [];
                        $result['total_valid'] = 0;
                        $result['opt_out_matches'] = [];
                        $result['large_file_processed'] = true;
                        $result['large_file_processing'] = true; // NEW: indicates async processing
                        $result['temp_group_id'] = $tempGroup->id;
                        $result['temp_group_name'] = $tempGroupName;
                        $result['message'] = "Processing your file ({$fileSizeMB} MB) in the background. This may take a few minutes. Please check the group for import status.";

                        return response()->json($result);

                    } catch (\Exception $e) {
                        \Log::error('Large file import failed', [
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);

                        return response()->json([
                            'error' => true,
                            'message' => 'Error importing large file: ' . $e->getMessage()
                        ], 500);
                    }
                }

                // For smaller files, perform duplicate checking
                try {
                    set_time_limit(120); // 2 minutes for smaller files
                    ini_set('memory_limit', '512M');

                    \Log::info('Starting Excel::toArray()');
                    $allData = Excel::toArray(new \App\Imports\RawDuplicateChecks(), $file);
                    \Log::info('Excel::toArray() completed', ['sheets' => count($allData)]);

                    if (empty($allData) || empty($allData[0])) {
                        throw new \Exception('Excel file is empty or could not be read');
                    }

                    $data = collect($allData[0]); // First sheet
                    \Log::info('Excel file parsed successfully', ['rows' => count($data)]);
                } catch (\Throwable $excelError) {
                    \Log::error('Excel parsing failed', [
                        'error' => $excelError->getMessage(),
                        'error_class' => get_class($excelError),
                        'line' => $excelError->getLine(),
                        'file' => $excelError->getFile(),
                        'trace' => substr($excelError->getTraceAsString(), 0, 1000)
                    ]);
                    return response()->json([
                        'error' => true,
                        'message' => 'Excel parsing error: ' . $excelError->getMessage()
                    ], 500);
                }

                // Get CSV mapping if provided
                $csvMapping = null;
                if ($request->has('csv_mapping')) {
                    $csvMapping = is_string($request->csv_mapping)
                        ? json_decode($request->csv_mapping, true)
                        : $request->csv_mapping;
                    \Log::info('CSV mapping received in checkDuplicates', ['mapping' => $csvMapping]);
                }

                // Extract header row (first row) and build header-to-index mapping
                $headerRow = $data->first();
                if (!$headerRow) {
                    throw new \Exception('Excel file is empty');
                }

                $headerMapping = [];
                foreach ($headerRow as $index => $header) {
                    // Clean header and store both original and cleaned versions
                    $cleanHeader = trim((string)$header);
                    if ($cleanHeader) {
                        $headerMapping[$cleanHeader] = $index;
                    }
                }

                \Log::info('CSV headers extracted', [
                    'headers' => array_keys($headerMapping),
                    'total_columns' => count($headerMapping)
                ]);

                // Process data rows (skip first row which is headers)
                $processedData = [];
                $duplicates = [];
                $invalidNumbers = [];
                $validNumbers = [];
                $seenNumbers = [];

                foreach ($data->slice(1) as $row) {
                    $rowData = is_array($row) ? $row : (array)$row;

                    // Extract values using CSV mapping and header mapping
                    $number = null;
                    $countryCode = '1';
                    $firstName = '';
                    $lastName = '';

                    if ($csvMapping) {
                        // Use CSV mapping to find column names, then use header mapping to get values
                        foreach ($csvMapping as $csvColumn => $systemField) {
                            // CRITICAL: Trim the CSV column name - frontend may include leading/trailing spaces
                            // that the backend Excel parser strips from headers
                            $columnIndex = $headerMapping[trim($csvColumn)] ?? null;
                            if ($columnIndex !== null && isset($rowData[$columnIndex])) {
                                $value = trim((string)$rowData[$columnIndex]);

                                switch ($systemField) {
                                    case 'number':
                                        $number = $value;
                                        break;
                                    case 'country_code':
                                        $countryCode = $value ?: '1';
                                        break;
                                    case 'first_name':
                                        $firstName = $value ?: '';
                                        break;
                                    case 'last_name':
                                        $lastName = $value ?: '';
                                        break;
                                }
                            }
                        }
                    } else {
                        // Fallback: assume first column is phone number
                        $number = trim((string)($rowData[0] ?? ''));
                        $countryCode = trim((string)($rowData[1] ?? '1')) ?: '1';
                        $firstName = trim((string)($rowData[2] ?? ''));
                        $lastName = trim((string)($rowData[3] ?? ''));
                    }

                    if (!$number) continue;
                
                // Normalize phone number
                $cleanNumber = preg_replace('/\D/', '', $number);
                
                // Add country code if not present
                if (strlen($cleanNumber) == 10 && $countryCode == '1') {
                    $cleanNumber = '1' . $cleanNumber;
                } elseif (strlen($cleanNumber) == 10) {
                    $cleanNumber = $countryCode . $cleanNumber;
                }
                
                // Validate number length (US format)
                if (strlen($cleanNumber) < 10 || strlen($cleanNumber) > 15) {
                    $invalidNumbers[] = [
                        'number' => $number,
                        'reason' => 'Invalid length',
                        'name' => trim($firstName . ' ' . $lastName)
                    ];
                    continue;
                }
                
                // Check for duplicates
                if (in_array($cleanNumber, $seenNumbers)) {
                    $duplicates[] = [
                        'number' => $cleanNumber,
                        'reason' => 'Duplicate',
                        'name' => trim($firstName . ' ' . $lastName)
                    ];
                    continue;
                }
                
                // Add to valid numbers
                $seenNumbers[] = $cleanNumber;
                $validNumbers[] = [
                    'number' => $cleanNumber,
                    'original_number' => $number,
                    'name' => trim($firstName . ' ' . $lastName),
                    'country_code' => $countryCode
                ];
            }

            // Check for Opt Out contacts if requested
            $optOutMatches = [];
            if ($request->has('check_opt_out') && $request->check_opt_out == '1') {
                $customerId = auth('customer')->user()->id;

                // Get Opt Out group for this customer
                $optOutGroup = \DB::table('groups')
                    ->where('customer_id', $customerId)
                    ->where(function($query) {
                        $query->where('name', 'LIKE', '%opt%out%')
                              ->orWhere('name', 'LIKE', '%Opt Out%');
                    })
                    ->first();

                if ($optOutGroup) {
                    // Get all contacts in the Opt Out group
                    $optOutContacts = \DB::table('contact_groups')
                        ->join('contacts', 'contact_groups.contact_id', '=', 'contacts.id')
                        ->where('contact_groups.group_id', $optOutGroup->id)
                        ->pluck('contacts.number')
                        ->toArray();

                    // Normalize opt-out numbers for comparison
                    $normalizedOptOut = array_map(function($number) {
                        return preg_replace('/\D/', '', $number);
                    }, $optOutContacts);

                    // Check for opt-out matches in valid numbers
                    foreach ($validNumbers as $index => $contact) {
                        $checkNumber = preg_replace('/\D/', '', $contact['number']);
                        if (in_array($checkNumber, $normalizedOptOut)) {
                            $optOutMatches[] = [
                                'number' => $contact['number'],
                                'name' => $contact['name'],
                                'reason' => 'In Opt Out list'
                            ];
                            // Remove from valid numbers to exclude them
                            unset($validNumbers[$index]);
                        }
                    }

                    // Re-index the array after removing opt-out contacts
                    $validNumbers = array_values($validNumbers);
                }
            }

            // Combine all issues (duplicates + invalid + opt-out)
            $allIssues = array_merge($duplicates, $invalidNumbers, $optOutMatches);

            $result['valid_count'] = count($validNumbers);
            $result['duplicate_count'] = count($duplicates);
            $result['invalid_count'] = count($invalidNumbers);
            $result['opt_out_count'] = count($optOutMatches);
            $result['total_issues'] = count($allIssues);
            $result['count'] = count($allIssues); // Frontend compatibility - expects 'count' field
            $result['file'] = $randomId;
            $result['valid_numbers'] = array_slice($validNumbers, 0, 10); // Show first 10 for preview
            $result['total_valid'] = count($validNumbers);
            $result['opt_out_matches'] = $optOutMatches; // Send opt-out matches to frontend

            // Store both issues and valid numbers for download
            Storage::put("duplicates/" . $randomId . ".dp", json_encode($allIssues));
            Storage::put("imported/" . $randomId . ".valid", json_encode($validNumbers));

            } catch (\Throwable $e) {
                \Log::error('CheckDuplicates error: ' . $e->getMessage(), [
                    'error_class' => get_class($e),
                    'file' => $request->hasFile('import_xls') ? $request->file('import_xls')->getClientOriginalName() : 'no file',
                    'line' => $e->getLine(),
                    'error_file' => $e->getFile(),
                    'trace' => $e->getTraceAsString()
                ]);
                return response()->json([
                    'error' => true,
                    'message' => 'Error processing CSV file: ' . $e->getMessage()
                ], 500);
            }

        } else if ($request->id && strlen($request->id) == 16) {
            if (Storage::exists("duplicates/" . $request->id . ".dp")) {
                return new DuplicateInvalidExport($request->id);
            } else {
                return redirect()->back()->withErrors(['msg' => trans('customer.messages.file_not_exist_reupload')]);
            }
        }

        \Log::info('CheckDuplicates returning result', [
            'valid_count' => $result['valid_count'] ?? 0,
            'duplicate_count' => $result['duplicate_count'] ?? 0,
            'invalid_count' => $result['invalid_count'] ?? 0
        ]);

        return response()->json($result);
    }

    /**
     * Helper method to get mapped value from CSV row data (for duplicate checking)
     */
    private function getMappedValueDuplicate($row, $systemField, $csvMapping)
    {
        // Find which CSV column maps to this system field
        foreach ($csvMapping as $csvColumn => $mappedField) {
            if ($mappedField === $systemField) {
                // Try exact case match first
                if (isset($row[$csvColumn])) {
                    return $row[$csvColumn];
                }

                // Try case-insensitive match
                foreach ($row as $actualColumn => $value) {
                    if (strtolower($actualColumn) === strtolower($csvColumn)) {
                        return $value ?? '';
                    }
                }
                return '';
            }
        }
        return ''; // Field not mapped
    }

    /**
     * Check import progress for large file imports
     */
    public function checkImportProgress(Request $request)
    {
        $groupId = $request->input('group_id');

        if (!$groupId) {
            return response()->json(['error' => 'Group ID required'], 400);
        }

        $group = Group::find($groupId);

        if (!$group) {
            return response()->json(['error' => 'Group not found'], 404);
        }

        // Get contact count
        $contactCount = ContactGroup::where('group_id', $groupId)->count();

        // Try to get duplicate stats from the latest log (optimized - only read last 5000 lines)
        $duplicateStats = null;
        try {
            $logFile = storage_path('logs/laravel.log');
            if (file_exists($logFile)) {
                // Read only the last 5000 lines instead of entire file (MUCH faster!)
                $lines = [];
                $file = new \SplFileObject($logFile, 'r');
                $file->seek(PHP_INT_MAX);
                $lastLine = $file->key();
                $startLine = max(0, $lastLine - 5000);

                $file->seek($startLine);
                while (!$file->eof()) {
                    $lines[] = $file->current();
                    $file->next();
                }

                $logContent = implode('', $lines);

                // Find the completion log for this group with all stats
                if (preg_match('/RawContactsImport completed.*"group_id":' . $groupId . '.*"data_rows_in_excel":(\d+).*"total_duplicates_removed":(\d+).*"empty_phone_numbers":(\d+).*"invalid_phone_numbers":(\d+).*"unique_contacts_imported":(\d+)/', $logContent, $matches)) {
                    $duplicateStats = [
                        'total_rows' => (int)$matches[1], // Total data rows in Excel (excluding header)
                        'duplicates' => (int)$matches[2], // Total duplicates removed
                        'empty_numbers' => (int)$matches[3],
                        'invalid_numbers' => (int)$matches[4],
                        'unique_imported' => (int)$matches[5], // Unique contacts imported
                        'total_skipped' => (int)$matches[2] + (int)$matches[3] + (int)$matches[4]
                    ];
                }
            }
        } catch (\Exception $e) {
            // Ignore log parsing errors
        }

        return response()->json([
            'import_status' => $group->import_status,
            'contact_count' => $contactCount,
            'group_name' => $group->name,
            'completed' => $group->import_status === 'completed',
            'failed' => $group->import_status === 'failed',
            'fail_message' => $group->import_fail_message,
            'duplicate_stats' => $duplicateStats // NEW: Show duplicate stats if available
        ]);
    }

    /**
     * Check suppression list against imported contacts (for large file support)
     * Called after large file import completes to compare suppression numbers
     */
    public function checkSuppressionList(Request $request)
    {
        $groupId = $request->input('group_id');
        $suppressionNumbersRaw = $request->input('suppression_numbers');

        if (!$groupId) {
            return response()->json(['error' => 'Group ID required'], 400);
        }

        // Parse JSON string if needed
        $suppressionNumbers = $suppressionNumbersRaw;
        if (is_string($suppressionNumbersRaw)) {
            $suppressionNumbers = json_decode($suppressionNumbersRaw, true);
        }

        if (!$suppressionNumbers || !is_array($suppressionNumbers)) {
            Log::error('checkSuppressionList: Invalid suppression numbers', [
                'raw_type' => gettype($suppressionNumbersRaw),
                'raw_value' => is_string($suppressionNumbersRaw) ? substr($suppressionNumbersRaw, 0, 200) : $suppressionNumbersRaw
            ]);
            return response()->json(['error' => 'Suppression numbers array required'], 400);
        }

        Log::info('checkSuppressionList called', [
            'group_id' => $groupId,
            'suppression_count' => count($suppressionNumbers)
        ]);

        $group = Group::find($groupId);
        if (!$group) {
            return response()->json(['error' => 'Group not found'], 404);
        }

        // Get all contact phone numbers from the imported group
        // Use chunking to avoid "too many placeholders" error with large datasets
        $contactNumbers = [];
        ContactGroup::where('group_id', $groupId)
            ->select('contact_id')
            ->chunk(5000, function ($chunk) use (&$contactNumbers) {
                $ids = $chunk->pluck('contact_id')->toArray();
                $numbers = Contact::whereIn('id', $ids)->pluck('number')->toArray();
                $contactNumbers = array_merge($contactNumbers, $numbers);
            });

        Log::info('Comparing suppression list with contacts', [
            'group_id' => $groupId,
            'contact_count' => count($contactNumbers),
            'suppression_count' => count($suppressionNumbers)
        ]);

        // Create lookup set from suppression numbers (normalized)
        $suppressionSet = [];
        foreach ($suppressionNumbers as $num) {
            // Normalize to 11-digit US format
            $clean = preg_replace('/[^0-9]/', '', $num);
            if (strlen($clean) == 10) {
                $clean = '1' . $clean;
            }
            if (strlen($clean) >= 10) {
                $suppressionSet[$clean] = true;
            }
        }

        // Find matches
        $matchedNumbers = [];
        foreach ($contactNumbers as $contactNum) {
            // Normalize contact number
            $clean = preg_replace('/[^0-9]/', '', $contactNum);
            if (strlen($clean) == 10) {
                $clean = '1' . $clean;
            }
            if (isset($suppressionSet[$clean])) {
                $matchedNumbers[] = $contactNum;
            }
        }

        // Remove duplicates
        $uniqueMatches = array_unique($matchedNumbers);

        Log::info('Suppression check complete', [
            'group_id' => $groupId,
            'matches_found' => count($uniqueMatches),
            'total_contacts' => count($contactNumbers),
            'suppression_list_size' => count($suppressionNumbers)
        ]);

        $matchPercent = count($contactNumbers) > 0
            ? round((count($uniqueMatches) / count($contactNumbers)) * 100, 1)
            : 0;

        return response()->json([
            'success' => true,
            'matches' => array_values($uniqueMatches),
            'match_count' => count($uniqueMatches),
            'total_contacts' => count($contactNumbers),
            'match_percent' => $matchPercent
        ]);
    }

    /**
     * Bulk delete campaigns
     */
    public function bulkDelete(Request $request)
    {
        // Debug log to see if method is being called
        Log::info('BulkDelete method called', [
            'request_method' => $request->method(),
            'request_data' => $request->all(),
            'user_id' => auth('customer')->id(),
            'url' => $request->url()
        ]);

        try {
            $customer = auth('customer')->user();
            $campaignIds = $request->input('campaign_ids', []);

            // Validate that campaign_ids is provided and is an array
            if (empty($campaignIds) || !is_array($campaignIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No campaigns selected for deletion'
                ], 400);
            }

            // Find campaigns belonging to the authenticated customer
            $campaigns = Campaign::where('customer_id', $customer->id)
                ->whereIn('id', $campaignIds)
                ->get();

            if ($campaigns->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid campaigns found for deletion'
                ], 404);
            }

            $deletedCount = 0;
            $errors = [];

            DB::beginTransaction();

            try {
                // PERFORMANCE FIX: Filter out running campaigns, collect deletable IDs
                $deletableIds = [];
                foreach ($campaigns as $campaign) {
                    // Check if campaign is running or active (optional safety check)
                    if ($campaign->status === 'running' || $campaign->status === 'active') {
                        $errors[] = "Cannot delete running campaign: {$campaign->title}";
                        continue;
                    }
                    $deletableIds[] = $campaign->id;
                }

                // PERFORMANCE FIX: Batch delete with whereIn (4n queries → 4 queries)
                if (!empty($deletableIds)) {
                    // Delete all related records in single queries
                    SmsQueue::whereIn('campaign_id', $deletableIds)->delete();
                    Message::whereIn('campaign_id', $deletableIds)->delete();
                    CampaignStaff::whereIn('campaign_id', $deletableIds)->delete();

                    // Delete campaigns themselves
                    Campaign::whereIn('id', $deletableIds)->delete();

                    $deletedCount = count($deletableIds);
                }

                DB::commit();

                if ($deletedCount > 0) {
                    return response()->json([
                        'success' => true,
                        'message' => "Successfully deleted {$deletedCount} campaign" . ($deletedCount > 1 ? 's' : ''),
                        'deleted_count' => $deletedCount,
                        'errors' => $errors
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'No campaigns could be deleted',
                        'errors' => $errors
                    ], 400);
                }

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Campaign bulk delete failed', [
                'customer_id' => $customer->id ?? null,
                'campaign_ids' => $campaignIds ?? [],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete campaigns. Please try again.'
            ], 500);
        }
    }

    public function exportCampaign($id)
    {
        set_time_limit(300);
        ini_set('memory_limit', '512M');

        try {
            $customer = auth('customer')->user();

            $campaign = Campaign::where('id', $id)
                ->where('customer_id', $customer->id)
                ->first();

            if (!$campaign) {
                return redirect()->back()->with('error', 'Campaign not found');
            }

            // Build CSV content in memory
            $csvData = [];

            // BOM for Excel UTF-8 support
            $csvContent = chr(0xEF).chr(0xBB).chr(0xBF);

            // Campaign Summary
            $csvData[] = ['========================================'];
            $csvData[] = ['CAMPAIGN EXPORT REPORT'];
            $csvData[] = ['========================================'];
            $csvData[] = ['Campaign ID', $campaign->id];
            $csvData[] = ['Campaign Title', $campaign->title];
            $csvData[] = ['Created Date', $campaign->created_at];
            $csvData[] = [''];

            // Get Statistics - Check sms_queues first, fall back to message_logs for old campaigns
            $totalSent = SmsQueue::where('campaign_id', $campaign->id)->count();
            $isOldCampaign = false;

            if ($totalSent == 0) {
                // Old campaign - use message_logs table instead
                $isOldCampaign = true;
                $totalSent = \DB::table('message_logs')
                    ->where('campaign_id', $campaign->id)
                    ->count();

                $delivered = \DB::table('message_logs')
                    ->where('campaign_id', $campaign->id)
                    ->where('status', 'succeed')
                    ->count();

                $failed = \DB::table('message_logs')
                    ->where('campaign_id', $campaign->id)
                    ->where('status', 'failed')
                    ->count();
            } else {
                // New campaign - use sms_queues
                $delivered = SmsQueue::where('campaign_id', $campaign->id)->whereIn('status', ['delivered', 'sent'])->count();
                $failed = SmsQueue::where('campaign_id', $campaign->id)->where('status', 'failed')->count();
            }

            $campaignStart = $campaign->created_at;
            $campaignEnd = $campaign->updated_at;

            $responsesCount = InboundMessage::where('customer_id', $customer->id)
                ->whereBetween('created_at', [$campaignStart, $campaignEnd])
                ->count();

            $csvData[] = ['========================================'];
            $csvData[] = ['SUMMARY STATISTICS'];
            $csvData[] = ['========================================'];
            $csvData[] = ['Total Messages', $totalSent];
            $csvData[] = ['Delivered', $delivered];
            $csvData[] = ['Failed', $failed];
            $csvData[] = ['Responses Received', $responsesCount];
            $csvData[] = [''];

            // Get short link statistics
            $shortLinksData = ShortLink::where('campaign_id', $campaign->id)->get();
            $totalLinkClicks = 0;

            if ($shortLinksData->count() > 0) {
                $csvData[] = ['========================================'];
                $csvData[] = ['SHORT LINKS SUMMARY'];
                $csvData[] = ['========================================'];

                foreach ($shortLinksData as $link) {
                    $clicksForThisLink = ShortLinkOverView::where('short_link_id', $link->id)->count();
                    $totalLinkClicks += $clicksForThisLink;

                    $shortUrl = 'https://text.blueroots.io/l/' . $link->short_code;
                    $csvData[] = ['Short Link', $shortUrl];
                    $csvData[] = ['Original URL', $link->url];
                    $csvData[] = ['Total Clicks', $clicksForThisLink];
                    $csvData[] = [''];
                }

                $csvData[] = ['TOTAL LINK CLICKS (ALL LINKS)', $totalLinkClicks];
                $csvData[] = [''];
            } else {
                $csvData[] = ['========================================'];
                $csvData[] = ['SHORT LINKS SUMMARY'];
                $csvData[] = ['========================================'];
                $csvData[] = ['No short links used in this campaign'];
                $csvData[] = [''];
            }

            // Get phone numbers that responded - normalize them
            $responseNumbers = InboundMessage::where('customer_id', $customer->id)
                ->whereBetween('created_at', [$campaignStart, $campaignEnd])
                ->pluck('from_number')
                ->map(function($number) {
                    // Remove all non-digits
                    return preg_replace('/[^0-9]/', '', $number);
                })
                ->unique()
                ->toArray();

            // Get link clicks
            $shortLinkIds = ShortLink::where('campaign_id', $campaign->id)->pluck('id')->toArray();
            $clicksByNumber = [];
            if (!empty($shortLinkIds)) {
                $clicks = ShortLinkOverView::whereIn('short_link_id', $shortLinkIds)
                    ->select('number', \DB::raw('COUNT(*) as total'))
                    ->groupBy('number')
                    ->get();
                foreach ($clicks as $click) {
                    // Normalize phone number for matching
                    $normalizedNumber = preg_replace('/[^0-9]/', '', $click->number);

                    // Fix double "1" prefix bug in click tracking (112xxx becomes 12xxx)
                    if (strlen($normalizedNumber) == 12 && substr($normalizedNumber, 0, 2) == '11') {
                        $normalizedNumber = substr($normalizedNumber, 1); // Remove first "1"
                    }

                    $clicksByNumber[$normalizedNumber] = $click->total;
                }
            }

            // Message Details Header
            $csvData[] = ['========================================'];
            $csvData[] = ['MESSAGE DETAILS'];
            $csvData[] = ['========================================'];
            $csvData[] = ['PHONE NUMBER', 'STATUS', 'RESPONDED', 'LINK CLICKS'];

            // Get all messages based on campaign type
            if ($isOldCampaign) {
                // Old campaign - get phone numbers from messages table (JSON array) and status from message_logs
                $campaignMessage = \DB::table('messages')->where('campaign_id', $campaign->id)->first();

                if ($campaignMessage && !empty($campaignMessage->numbers)) {
                    // Parse JSON phone numbers - could be object {"from":..., "to":[...]} or simple array
                    $phoneNumbersData = json_decode($campaignMessage->numbers, true);

                    $phoneNumbers = [];
                    if (is_array($phoneNumbersData)) {
                        // Check if it's the object format with 'to' array
                        if (isset($phoneNumbersData['to']) && is_array($phoneNumbersData['to'])) {
                            $phoneNumbers = $phoneNumbersData['to'];
                        } else {
                            // It's a simple array
                            $phoneNumbers = $phoneNumbersData;
                        }

                        // Get all message_logs and normalize phone numbers for matching
                        $messageLogs = \DB::table('message_logs')
                            ->where('campaign_id', $campaign->id)
                            ->get();

                        // Build lookup by normalized phone number
                        $messageLogsByNormalizedPhone = [];
                        foreach ($messageLogs as $log) {
                            $normalizedLogPhone = preg_replace('/[^0-9]/', '', $log->to);
                            // Fix double "1" prefix if exists
                            if (strlen($normalizedLogPhone) == 12 && substr($normalizedLogPhone, 0, 2) == '11') {
                                $normalizedLogPhone = substr($normalizedLogPhone, 1);
                            }
                            $messageLogsByNormalizedPhone[$normalizedLogPhone] = $log;
                        }

                        foreach ($phoneNumbers as $phone) {
                            // Normalize phone number from JSON
                            $displayPhone = $phone;
                            $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);

                            // Fix double "1" prefix bug in old data (112xxx becomes 12xxx)
                            if (strlen($normalizedPhone) == 12 && substr($normalizedPhone, 0, 2) == '11') {
                                $normalizedPhone = substr($normalizedPhone, 1);
                            }

                            // For display, format properly
                            if (strlen($normalizedPhone) == 11 && substr($normalizedPhone, 0, 1) == '1') {
                                $displayPhone = $normalizedPhone;
                            }

                            $responded = in_array($normalizedPhone, $responseNumbers) ? 'Yes' : 'No';
                            $clickCount = $clicksByNumber[$normalizedPhone] ?? 0;
                            $clickedLink = $clickCount > 0 ? 'Yes' : 'No';

                            // Get status from message_logs using normalized phone lookup
                            $status = 'pending';
                            if (isset($messageLogsByNormalizedPhone[$normalizedPhone])) {
                                $status = $messageLogsByNormalizedPhone[$normalizedPhone]->status;
                                if ($status == 'succeed') {
                                    $status = 'delivered';
                                }
                            }

                            $csvData[] = [
                                $displayPhone,
                                ucfirst($status),
                                $responded,
                                $clickedLink
                            ];
                        }
                    }
                }
            } else {
                // New campaign - use sms_queues
                $messages = SmsQueue::where('campaign_id', $campaign->id)->get();

                foreach ($messages as $message) {
                    $phone = $message->to;
                    // Normalize phone number for comparison
                    $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
                    $responded = in_array($normalizedPhone, $responseNumbers) ? 'Yes' : 'No';
                    $clickCount = $clicksByNumber[$normalizedPhone] ?? 0;
                    $clickedLink = $clickCount > 0 ? 'Yes' : 'No';

                    $csvData[] = [
                        $phone,
                        ucfirst($message->status ?? 'pending'),
                        $responded,
                        $clickedLink
                    ];
                }
            }

            // Convert array to CSV string
            $handle = fopen('php://temp', 'r+');
            foreach ($csvData as $row) {
                fputcsv($handle, $row);
            }
            rewind($handle);
            $csvContent .= stream_get_contents($handle);
            fclose($handle);

            $filename = 'campaign_' . $campaign->id . '_' . date('Y-m-d_His') . '.csv';

            return response($csvContent, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0'
            ]);

        } catch (\Exception $e) {
            \Log::error('Campaign export failed', [
                'campaign_id' => $id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }
}
