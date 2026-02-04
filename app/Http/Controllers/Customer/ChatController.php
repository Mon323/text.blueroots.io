<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AssignStaffContact;
use App\Models\Campaign;
use App\Models\CampaignStaff;
use App\Models\Contact;
use App\Models\Coverage;
use App\Models\Customer;
use App\Models\Exception;
use App\Models\FlagContact;
use App\Models\Label;
use App\Models\Message;
use App\Models\MessageLog;
use App\Models\Number;
use App\Models\SenderId;
use App\Models\TrashContact;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\WorkFlow;
use App\Models\WorkFlowChat;
use App\Models\WorkFlowDetail;
use App\Jobs\SendWorkflowSMS;
use App\Services\CustomerQueueRouter;
class ChatController extends Controller
{
    public function index()
    {
        $customer = auth('customer')->user()->type=='staff'?auth('customer')->user()->oener:auth('customer')->user();
        $data['groups'] = $customer->groups()->withCount('contacts')->get();
        $data['from_groups']=$customer->from_groups;
        $usersFormGroups = [];
        $usersFormNumbers = [];
        $from_groups=$customer->from_groups()->where('type', 'number')->get();
        foreach ($from_groups as $group) {
            $usersFormGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_numbers=$customer->numbers()->where('expire_date','>', now())->where('sms_capability', 'yes')->get();
        foreach ($all_numbers as $key=>$number) {
            $usersFormNumbers[] = ['number' => $number->number, 'type' => 'from'];
        }

        $usersFormSenderIdGroups = [];
        $usersFormSenders = [];
        $from_groups=$customer->from_groups()->where('type', 'sender_id')->get();
        foreach ($from_groups as $group) {
            $usersFormSenderIdGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_senders=$customer->numbers()->where('expire_date','>', now())->where('sms_capability', 'yes')->get();
        foreach ($all_senders as $key=>$number) {
            $usersFormSenders[] = ['number' => $number->sender_id,'id'=>$number->id, 'type' => 'from'];
        }

        $data['users_from_groups']=$usersFormGroups;
        $data['users_from_number']=$usersFormNumbers;

        $data['senderid_from_groups']=$usersFormSenderIdGroups;
        $data['from_sender_ids']=$usersFormSenders;

        $data['numbers'] = $customer->numbers()->get();
        $data['chat_responses'] = $customer->chat_responses()->where('status', 'active')->get();
        $data['labels'] = auth('customer')->user()->labels()->where('status', 'active')->get();

        $data['staffs'] = Customer::where('admin_id', auth('customer')->user()->id)->where('type', 'staff')->get();
        
        // Fix: Load campaigns with proper filtering to show in dropdown
        $data['campaigns'] = $customer->campaings()
            ->where('is_dynamic', 'no')
            ->whereIn('status', ['running', 'completed', 'paused']) 
            ->with('campaign_staffs')
            ->orderByDesc('created_at')
            ->get();
            
        $access_staff_view= $customer->settings()->where('name','view_staff_message')->first();
        if($access_staff_view && isset($access_staff_view->value)){
            $data['access_staff_view']=$access_staff_view->value;
        } else {
            $data['access_staff_view'] = 'yes'; // Default value
        }

        $data['work_flows'] = WorkFlow::where('customer_id',$customer->id)->get();

        return view('customer.conversation.index', $data);
    }

    public function beta()
    {
        $customer = auth('customer')->user()->type=='staff'?auth('customer')->user()->oener:auth('customer')->user();
        $data['groups'] = $customer->groups()->withCount('contacts')->get();
        $data['from_groups']=$customer->from_groups;
        $usersFormGroups = [];
        $usersFormNumbers = [];
        $from_groups=$customer->from_groups()->where('type', 'number')->get();
        foreach ($from_groups as $group) {
            $usersFormGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_numbers=$customer->numbers()->where('expire_date','>', now())->where('sms_capability', 'yes')->get();
        foreach ($all_numbers as $key=>$number) {
            $usersFormNumbers[] = ['number' => $number->number, 'type' => 'from'];
        }

        $usersFormSenderIdGroups = [];
        $usersFormSenders = [];
        $from_groups=$customer->from_groups()->where('type', 'sender_id')->get();
        foreach ($from_groups as $group) {
            $usersFormSenderIdGroups[] = ['number' => $group->name, 'id' => $group->id, 'type' => 'group'];
        }
        $all_senders=$customer->numbers()->where('expire_date','>', now())->where('sms_capability', 'yes')->get();
        foreach ($all_senders as $key=>$number) {
            $usersFormSenders[] = ['number' => $number->sender_id,'id'=>$number->id, 'type' => 'from'];
        }

        $data['users_from_groups']=$usersFormGroups;
        $data['users_from_number']=$usersFormNumbers;

        $data['senderid_from_groups']=$usersFormSenderIdGroups;
        $data['from_sender_ids']=$usersFormSenders;

        $data['numbers'] = $customer->numbers()->get();
        $data['chat_responses'] = $customer->chat_responses()->where('status', 'active')->get();
        $data['labels'] = auth('customer')->user()->labels()->where('status', 'active')->get();

        $data['staffs'] = Customer::where('admin_id', auth('customer')->user()->id)->where('type', 'staff')->get();

        // Fix: Load campaigns with proper filtering to show in dropdown
        $data['campaigns'] = $customer->campaings()
            ->where('is_dynamic', 'no')
            ->whereIn('status', ['running', 'completed', 'paused'])
            ->with('campaign_staffs')
            ->orderByDesc('created_at')
            ->get();

        $access_staff_view= $customer->settings()->where('name','view_staff_message')->first();
        if($access_staff_view && isset($access_staff_view->value)){
            $data['access_staff_view']=$access_staff_view->value;
        } else {
            $data['access_staff_view'] = 'yes'; // Default value
        }

        $data['work_flows'] = WorkFlow::where('customer_id',$customer->id)->get();

        return view('customer.conversation.beta', $data);
    }

    public function getCampaignStaffs(Request $request){

        $pre_assigned=AssignStaffContact::where('customer_id', auth('customer')->id())
        ->where('contact_id', $request->contact_id)
        ->groupBy('staff_id')
        ->with('staff')
        ->get(['staff_id','contact_id','id']);

        $staffs=Customer::where('type', 'staff')->where('admin_id',auth('customer')->id())->get()->toArray();

        $pre_staffs=[];
        foreach ($pre_assigned as $pre_assign){
            $pre_staffs[]=[
                'name'=>$pre_assign->staff->fullname,
                'email'=>$pre_assign->staff->email,
                'id'=>$pre_assign->id
            ];
        }
        return response()->json(['status'=>'success','staffs'=>$staffs,'pre_staffs'=>$pre_staffs]);
    }

    public function deleteContactStaff(Request $request){
        $a_staff= AssignStaffContact::where('id', $request->id)->first();

        if(!$a_staff){
            return response()->json(['status'=>'failed', 'message'=>'Invalid staff']);
        }
        $a_staff->delete();
        return response()->json(['status'=>'success', 'message'=>'Staff Successfully Removed From Contact']);
    }

    public function assignStaffInContact(Request $request)
    {
//        $ex_staff_contact = AssignStaffContact::where('contact_id', $request->contact_id)->where('staff_id', $request->staff_id)->first();
        $ex_staff_contact = AssignStaffContact::where('contact_id', $request->contact_id)->where('campaign_id', $request->campaign_id)->delete();



        $contact=Contact::where('id', $request->contact_id)->first();
        if(!$contact){
            return response()->json(['status' => 'failed', 'message' => 'Invalid Contact']);
        }

        $new_staff_contact = new AssignStaffContact();
        $new_staff_contact->customer_id = auth('customer')->user()->id;
        $new_staff_contact->staff_id = $request->staff_id;
        $new_staff_contact->contact_id = $request->contact_id;
        $new_staff_contact->campaign_id = $request->campaign_id;
        $new_staff_contact->message_log_id = $request->message_log_id;
        $new_staff_contact->number = $contact->full_number;
        $new_staff_contact->save();

        return response()->json(['status' => 'success', 'message' => 'Staff successfully assigned']);
    }

    public function trashContact(Request $request){
        $pre_trash_contact=TrashContact::where('contact_id', $request->contact_id)->where('customer_id', auth('customer')->user()->id)->first();

        if(!$pre_trash_contact){
            $new_trash= new TrashContact();
            $new_trash->contact_id=$request->contact_id;
            $new_trash->customer_id=auth('customer')->user()->id;
            $new_trash->save();
        }

        return response()->json(['status'=>'success', 'message'=>'Conversation moved to trash']);
    }
    public function removeTrashContact(Request $request){
        $pre_trash_contact=TrashContact::where('contact_id', $request->contact_id)->where('customer_id', auth('customer')->user()->id)->first();

        if(!$pre_trash_contact){
            return response()->json(['status'=>'success', 'message'=>'Something went wrong try again after sometimes']);
        }

        $pre_trash_contact->delete();

        return response()->json(['status'=>'success', 'message'=>'Conversation moved to inbox']);
    }

    public function messageCount(Request $request){
        $customer=auth('customer')->user();
        $numbersWithPlusArray = [];
        $trashContacts=TrashContact::where('customer_id', auth('customer')->user()->id)->pluck('contact_id');
        $contacts=auth('customer')->user()->contacts()->whereIn('id', $trashContacts)->get();
        foreach($contacts as $contact){
            $numbersWithPlusArray[]=$contact->contact_dial_code.$contact->number;
        }


        if($request->message_type && $request->message_type=='trash') {
            if(!$numbersWithPlusArray) {
                return response()->json(['status' => 'success', 'total_message' => 0, 'total_unread_message' => 0]);
            }

            $total_message = $customer->message_logs()->whereIn('from', $numbersWithPlusArray)->select('from','to',DB::raw('MAX(updated_at) as created_at'))
                ->where('type', 'inbox')->groupBy('from')->count();
            $total_unread_message = $customer->message_logs()->where('type', 'inbox')->where('is_read', 'no')->where('to', $numbersWithPlusArray)->count();
        }else{
            $total_message = $customer->message_logs()->select('id','type','from','to',DB::raw('MAX(updated_at) as created_at'))
                ->where('type', 'inbox')->whereNotIn('from', $numbersWithPlusArray)->groupBy('from')->get();

            $total_message=count($total_message);

            $total_unread_message = $customer->message_logs()->where('type', 'inbox')->where('is_read', 'no')->count();
        }

        return response()->json(['status'=>'success', 'total_message'=>$total_message, 'total_unread_message'=>$total_unread_message]);
    }

    public function flaggedContact(Request $request){
        $preContact=FlagContact::where('customer_id', auth('customer')->user()->id)->where('contact_id', $request->contact_id)->first();

        if($preContact){
            $preContact->delete();
            return response()->json(['status'=>'failed', 'message'=>'Contact Successfully Removed From Flag']);
        }

        $flagged= new FlagContact();
        $flagged->customer_id=auth('customer')->user()->id;
        $flagged->contact_id=$request->contact_id;
        $flagged->save();

        return response()->json(['status'=>'success', 'message'=>'Successfully added in flag list']);

    }



//    public function get_numbers(Request $request)
//    {
//        $page_no = $request->page;
//        if (!$page_no) abort(404);
//
//        $no_of_data = 10;
//        $offset = ($page_no * $no_of_data) - $no_of_data;
//
//        $search = $request->search;
//        $allNumbers = auth()->user()->message_logs()->select('from AS to', 'body', DB::raw('MAX(updated_at) as created_at'))->where('type', 'inbox')->groupBy('from');
//        if ($request->type == 'old') {
//            $allNumbers = $allNumbers->orderBy('created_at', 'asc');
//        } else {
//            $allNumbers = $allNumbers->orderByDesc('created_at');
//        }
//        if ($search) {
//            $contacts = Contact::where('number', 'like', '%' . $search . '%')->orWhere('first_name', 'like', '%' . $search . '%')->orWhere('last_name', 'like', '%' . $search . '%')->pluck('number');
//            $allNumbers = $allNumbers->whereIn('from', $contacts)->where('type', 'inbox');
//        }
//
//        if ($request->date) {
//            $dates = explode('-', $request->date);
//            $fromDate = isset($dates) && isset($dates["0"]) ? str_replace(' ', '', $dates["0"]) : now();
//            $toDate = isset($dates) && isset($dates["1"]) ? str_replace(' ', '', $dates["1"]) : now();
//            $fromDate = new \DateTime($fromDate);
//            $toDate = new \DateTime($toDate);
//            if ($fromDate != $toDate) {
//                $allNumbers = $allNumbers->whereBetween('updated_at', [$fromDate, $toDate]);
//            }
//        }
//        if ($request->label_id) {
//
//            $label = Label::where('id', $request->label_id)->first();
//            if (!$label) {
//                return response()->json(['status' => 'failed', 'message' => 'Invalid Label']);
//            }
//            $contacts = auth('customer')->user()->contacts()->where('label_id', $label->id)->pluck('number')->unique();
//            $allNumbers = $allNumbers->whereIn('from', $contacts);
//        }
//        $allNumbers = $allNumbers->limit($no_of_data)->offset($offset)->get();
//
//        if ($request->type == 'old') {
//            $from_numbers = $allNumbers->sortBy('created_at')->pluck('to')->unique();
//        } else {
//            $from_numbers = $allNumbers->sortByDesc('created_at')->pluck('to')->unique();
//        }
//
//
//        $createdAt = [];
//        foreach ($allNumbers as $number) {
//            $diffInMinutes = now()->diffInMinutes($number->created_at);
//            $createdAt[$number->to] = $diffInMinutes > 60 ? $number->created_at->format('M,d,y h:i A') : $diffInMinutes . " min";
//        }
//        $allChats = auth('customer')->user()->message_logs()->whereIn('to', $from_numbers)
//            ->orWhereIn('from', $from_numbers)
//            ->orderBy('updated_at')
//            ->get(['body', 'to', 'from', 'created_at', 'updated_at']);
//
//        $find_chat = [];
//        foreach ($allChats as $key => $chat) {
//            $find_chat[getPhoneNumberWithoutDialCode($chat->to)] = Str::limit($chat->body,50);
//        }
//        foreach ($allChats as $key => $chat) {
//            $find_chat[getPhoneNumberWithoutDialCode($chat->from)] = Str::limit($chat->body,50);
//        }
////        Created At For New Message
//        $find_created_at=[];
//        foreach ($allChats as $key => $chat) {
//            $find_created_at[$chat->from] = $chat->created_at->format('y-m-d h:i:s');
//        }
//
//        $numbersWithPlusArray = [];
//        $numbersWithoutPlusArray = [];
//        foreach ($from_numbers as $number) {
//            $numbersWithPlusArray[] = '+' . str_replace('+', '', $number);
//            $numbersWithoutPlusArray[] = getPhoneNumberWithoutDialCode($number);
//        }
//        $findContacts = auth('customer')->user()->contacts()->whereIn('number', $numbersWithPlusArray)->orWhereIn('number', $numbersWithoutPlusArray)->orderBy('id', 'desc')->get(['id','number','first_name','last_name','contact_dial_code']);
//        $findContact = [];
//        foreach ($findContacts as $contact) {
//            $findContact["".getPhoneNumberWithoutDialCode($contact->number).""] = [
//                'label' => '',
//                'number' => getPhoneNumberWithDialCode($contact->number,$contact->contact_dial_code),
//                'color' => '',
//                'full_name' => $contact->full_name ?? '',
//                'id' => $contact->id ?? ''
//            ];
//        }
//        $unreadsCount=MessageLog::select('from',DB::raw('count(*) as total'))->whereIn('from', $from_numbers)->where('is_read', 'no')->groupBy('from')->pluck('total','from')->toArray();
//        $data = [];
//
//        foreach ($numbersWithoutPlusArray as $key => $from_number) {
//            $data[$key]['full_name'] = isset($findContact[$from_number]) && isset($findContact[$from_number]['full_name']) ? $findContact[$from_number]['full_name'] : '';
//            $data[$key]['id'] = isset($findContact[$from_number]) && isset($findContact[$from_number]['id']) ? $findContact[$from_number]['id'] : '';
//            $data[$key]['number'] =  isset($findContact[$from_number]) && isset($findContact[$from_number]['number']) ? $findContact[$from_number]['number'] : '';
//            $data[$key]['created_at'] = isset($createdAt) && isset($createdAt[$from_number]) ? $createdAt[$from_number] : '';
//            $data[$key]['label'] = isset($findContact[$from_number]) && isset($findContact[$from_number]['label']) ? $findContact[$from_number]['label'] : '';
//            $data[$key]['color'] = isset($findContact[$from_number]) && isset($findContact[$from_number]['color']) ? $findContact[$from_number]['color'] : '';
//            $data[$key]['body'] = isset($find_chat[$from_number]) ? $find_chat[$from_number] : '';
//            $data[$key]['unread']= $unreadsCount[$from_number] ?? 0;
//            $data[$key]['createdAt'] = isset($find_created_at[$from_number])?$find_created_at[$from_number] : '';
//        }
//
//       // $data=collect($data)->sortByDesc('createdAt')->values();
//        $labels = collect([]);
//
//        if ($from_numbers->isNotEmpty()) {
//            return response()->json(['status' => 'success', 'data' => ['numbers' => $data, 'labels' => $labels, 'page' => $page_no + 1]]);
//        } else {
//            return response()->json(['status' => 'success', 'data' => ['numbers' => [], 'page' => 'end']]);
//        }
//    }
//


    public function get_numbers(Request $request)
    {
        $page_no = $request->page;
        if (!$page_no) abort(404);

        $no_of_data = 10;
        $offset = ($page_no * $no_of_data) - $no_of_data;

        $customer=auth('customer')->user();

        if($customer->type=='staff'){
            $customer=Customer::where('id', $customer->admin_id)->first();
        }

        $access_staff_view= auth('customer')->user()->settings()->where('name','view_staff_message')->first();
        if($access_staff_view && isset($access_staff_view->value)){
            $access_staff_view=$access_staff_view->value;
        }

        $search = $request->search;
        
        // Check if filtering by campaign - this changes the query structure
        if($request->campaign_id && $request->campaign_id !='all') {
            // For campaign filtering, show recipients (phone numbers we sent TO)
            $allNumbers = $customer->message_logs()
                ->select('to AS to', 'staff_id', 'body', DB::raw('MAX(updated_at) as created_at'))
                ->where('campaign_id', $request->campaign_id)
                ->where('type', 'sent')
                ->groupBy('to')
                ->orderByDesc('created_at');
        } else {
            // Default behavior: show inbox conversations (phone numbers that sent TO us)
            if($access_staff_view && $access_staff_view=='no'){
                $allNumbers = $customer->message_logs()->whereDoesntHave('assigned_contacts')->select('from AS to','staff_id', 'body', DB::raw('MAX(updated_at) as created_at'))->orderBy('is_read','desc')->where('type', 'inbox')->groupBy('from');
            }else{
                $allNumbers = $customer->message_logs()->select('from AS to','staff_id', 'body', DB::raw('MAX(updated_at) as created_at'))->orderBy('is_read','desc')->where('type', 'inbox')->groupBy('from');
            }
        }

        // Apply ordering only for non-campaign queries (campaign queries already have ordering)
        if(!($request->campaign_id && $request->campaign_id !='all')) {
            if ($request->order_by_oldest && $request->order_by_oldest== 'true') {
                $allNumbers = $allNumbers->orderBy('created_at', 'asc');
            } else {
                $allNumbers = $allNumbers->orderByDesc('created_at');
            }
        }

        // V2.3: Filter Unread Only
        if($request->unread_only && $request->unread_only=='true'){
            $allNumbers = $allNumbers->where('is_read', 'no');
        }

        // Filter for responses only (conversations with inbound messages)
        if($request->conversation_filter && $request->conversation_filter == 'responses') {
            // Get phone numbers that have sent us messages (check inbound_messages table)
            $numbersWithResponses = \DB::table('inbound_messages')
                ->where('customer_id', $customer->id)
                ->distinct()
                ->pluck('from_number')
                ->toArray();

            // Filter to only show conversations where we have responses
            if($request->campaign_id && $request->campaign_id != 'all') {
                // For campaign view: filter recipients who responded
                $allNumbers = $allNumbers->whereIn('to', $numbersWithResponses);
            } else {
                // For inbox view: already showing inbound, so no additional filter needed
                // But we can ensure we only show numbers we've also sent to
                $numbersWeSentTo = $customer->message_logs()
                    ->where('type', 'sent')
                    ->distinct()
                    ->pluck('to')
                    ->toArray();
                $allNumbers = $allNumbers->whereIn('from', $numbersWeSentTo);
            }
        }

        if ($search) {
            // SECURITY FIX: Scope contact search to current customer only
            $contacts = Contact::where('customer_id', $customer->id)
                ->where(function($q) use ($search) {
                    $q->where('number', 'like', '%' . $search . '%')
                      ->orWhere('first_name', 'like', '%' . $search . '%')
                      ->orWhere('last_name', 'like', '%' . $search . '%');
                })
                ->pluck('number');
            $allNumbers = $allNumbers->whereIn('from', $contacts)->where('type', 'inbox');
        }

        if ($request->date) {
            $dates = explode('-', $request->date);
            $fromDate = isset($dates) && isset($dates["0"]) ? str_replace(' ', '', $dates["0"]) : now();
            $toDate = isset($dates) && isset($dates["1"]) ? str_replace(' ', '', $dates["1"]) : now();
            $fromDate = new \DateTime($fromDate);
            $toDate = new \DateTime($toDate);
            if ($fromDate != $toDate) {
                $allNumbers = $allNumbers->whereBetween('updated_at', [$fromDate, $toDate]);
            }
        }
        if ($request->label_id) {

            $label = Label::where('id', $request->label_id)->first();
            if (!$label) {
                return response()->json(['status' => 'failed', 'message' => 'Invalid Label']);
            }
            $contacts = auth('customer')->user()->contacts()->where('label_id', $label->id)->pluck('number')->unique();
            $allNumbers = $allNumbers->whereIn('from', $contacts);
        }

        // Create a separate query for counting total conversations
        // This needs to match the same logic as above but count distinct participants
        if($request->campaign_id && $request->campaign_id !='all') {
            // Count distinct recipients for campaign filtering
            $countQuery = $customer->message_logs()
                ->where('campaign_id', $request->campaign_id)
                ->where('type', 'sent');

            if($request->unread_only && $request->unread_only=='true'){
                $countQuery = $countQuery->where('is_read', 'no');
            }

            if ($search) {
                // SECURITY FIX: Scope contact search to current customer only
                $contacts = Contact::where('customer_id', $customer->id)
                    ->where(function($q) use ($search) {
                        $q->where('number', 'like', '%' . $search . '%')
                          ->orWhere('first_name', 'like', '%' . $search . '%')
                          ->orWhere('last_name', 'like', '%' . $search . '%');
                    })
                    ->pluck('number');
                $countQuery = $countQuery->whereIn('to', $contacts);
            }

            if ($request->date) {
                $dates = explode('-', $request->date);
                $fromDate = isset($dates) && isset($dates["0"]) ? str_replace(' ', '', $dates["0"]) : now();
                $toDate = isset($dates) && isset($dates["1"]) ? str_replace(' ', '', $dates["1"]) : now();
                $fromDate = new \DateTime($fromDate);
                $toDate = new \DateTime($toDate);
                if ($fromDate != $toDate) {
                    $countQuery = $countQuery->whereBetween('updated_at', [$fromDate, $toDate]);
                }
            }

            if ($request->label_id) {
                $label = Label::where('id', $request->label_id)->first();
                if ($label) {
                    $contacts = auth('customer')->user()->contacts()->where('label_id', $label->id)->pluck('number')->unique();
                    $countQuery = $countQuery->whereIn('to', $contacts);
                }
            }

            $totalConversations = $countQuery->distinct('to')->count('to');
        } else {
            // Count distinct senders for inbox conversations
            if($access_staff_view && $access_staff_view=='no'){
                $countQuery = $customer->message_logs()->whereDoesntHave('assigned_contacts')->where('type', 'inbox');
            } else {
                $countQuery = $customer->message_logs()->where('type', 'inbox');
            }

            if($request->unread_only && $request->unread_only=='true'){
                $countQuery = $countQuery->where('is_read', 'no');
            }

            if ($search) {
                $contacts = Contact::where('number', 'like', '%' . $search . '%')->orWhere('first_name', 'like', '%' . $search . '%')->orWhere('last_name', 'like', '%' . $search . '%')->pluck('number');
                $countQuery = $countQuery->whereIn('from', $contacts);
            }

            if ($request->date) {
                $dates = explode('-', $request->date);
                $fromDate = isset($dates) && isset($dates["0"]) ? str_replace(' ', '', $dates["0"]) : now();
                $toDate = isset($dates) && isset($dates["1"]) ? str_replace(' ', '', $dates["1"]) : now();
                $fromDate = new \DateTime($fromDate);
                $toDate = new \DateTime($toDate);
                if ($fromDate != $toDate) {
                    $countQuery = $countQuery->whereBetween('updated_at', [$fromDate, $toDate]);
                }
            }

            if ($request->label_id) {
                $label = Label::where('id', $request->label_id)->first();
                if ($label) {
                    $contacts = auth('customer')->user()->contacts()->where('label_id', $label->id)->pluck('number')->unique();
                    $countQuery = $countQuery->whereIn('from', $contacts);
                }
            }

            $totalConversations = $countQuery->distinct('from')->count('from');
        }

        $allNumbers = $allNumbers->limit($no_of_data)->offset($offset)->get();


        // V2.3: Filter OrderBy Old
        if ($request->order_by_oldest && $request->order_by_oldest == 'true') {
            $from_numbers = $allNumbers->sortBy('created_at')->pluck('to')->unique();
        } else {
            $from_numbers = $allNumbers->sortByDesc('created_at')->pluck('to')->unique();
        }

        // V2.3: Manage Staff Section Chat Data
        if(auth('customer')->user()->type=='staff') {
            $assign_staff_contacts=AssignStaffContact::where('staff_id', auth('customer')->user()->id)->pluck('contact_id');
            $from_numbers=$customer->contacts()->whereIn('id', $assign_staff_contacts)->get();
            $staff_contacts=[];
            foreach ($from_numbers as $from_number){
                $staff_contacts[]=$from_number->contact_dial_code.$from_number->number;
            }
            $from_numbers=collect($staff_contacts);
        }

        $createdAt = [];
        foreach ($allNumbers as $number) {
            $diffInMinutes = now()->diffInMinutes($number->created_at);
            $createdAt[$number->to] = $diffInMinutes > 60 ? $number->created_at->format('M,d,y h:i A') : $diffInMinutes . " min";
        }

        //TODO::Query For Filter ChatBox
        if($request->staff_id && is_numeric($request->staff_id)) {
            $assign_staff_contacts=AssignStaffContact::where('staff_id', $request->staff_id)->pluck('contact_id');
            $from_numbers=$customer->contacts()->whereIn('id', $assign_staff_contacts)->get();
            $staff_contacts=[];
            foreach ($from_numbers as $from_number){
                $staff_contacts[]=$from_number->contact_dial_code.$from_number->number;
            }
            $from_numbers=collect($staff_contacts);
        }

        $allChats = $customer->message_logs()->whereIn('to', $from_numbers)
            ->orWhereIn('from', $from_numbers)
            ->orderBy('is_read','desc')
            ->orderBy('updated_at')
            ->get(['body', 'to', 'from', 'created_at', 'updated_at', 'campaign_id', 'id']);

        $find_chat = [];
        $find_campaign = [];
        $find_message_id = [];
        foreach ($allChats as $key => $chat) {
            $find_chat[getPhoneNumberWithoutDialCode($chat->to)] = Str::limit($chat->body,50);
            $find_campaign[getPhoneNumberWithoutDialCode($chat->to)] = $chat->campaign_id;
            $find_message_id[getPhoneNumberWithoutDialCode($chat->to)] = $chat->id;
        }
        foreach ($allChats as $key => $chat) {
            $find_chat[getPhoneNumberWithoutDialCode($chat->from)] = Str::limit($chat->body,50);
            $find_campaign[getPhoneNumberWithoutDialCode($chat->from)] = $chat->campaign_id;
            $find_message_id[getPhoneNumberWithoutDialCode($chat->from)] = $chat->id;
        }
        //        Created At For New Message
        $find_created_at=[];
        foreach ($allChats as $key => $chat) {
            $find_created_at[getPhoneNumberWithoutDialCode($chat->from)] = $chat->created_at->format('y-m-d h:i:s');
        }

        //Generate Trash Contact
        $trashContacts=TrashContact::where('customer_id', auth('customer')->user()->id)->with('contact')->get();
        $generateTrashContacts=[];
        foreach ($trashContacts as $trashContact){
            $generateTrashContacts[]=$trashContact->contact->contact_dial_code.$trashContact->contact->number;
        }

        $generateUnreadMessage=[];

        // PERFORMANCE FIX: Pre-fetch all unread counts in a single query (N+1 fix)
        // This replaces 100+ individual queries with one grouped query
        $unreadCounts = $customer->message_logs()
            ->whereIn('to', $from_numbers)
            ->where('is_read', 'no')
            ->selectRaw('`to`, COUNT(*) as count')
            ->groupBy('to')
            ->pluck('count', 'to');

        $numbersWithPlusArray = [];
        $numbersWithoutPlusArray = [];
        if($request->trash_contacts && $request->trash_contacts=='trash') {
            foreach ($from_numbers as $number) {
                $totUnread = $unreadCounts[$number] ?? 0;
                if (in_array($number, $generateTrashContacts)) {
                    // Fix: Include BOTH 10-digit and 11-digit variations
                    $normalizedNumber = getPhoneNumberWithoutDialCode($number);

                    // Always add the normalized number as-is
                    $numbersWithPlusArray[] = '+' . str_replace('+', '', $normalizedNumber);
                    $numbersWithoutPlusArray[] = $normalizedNumber;

                    // If it's 11-digit (starts with 1), also add 10-digit version
                    if (strlen($normalizedNumber) == 11 && substr($normalizedNumber, 0, 1) == '1') {
                        $tenDigit = substr($normalizedNumber, 1); // Remove leading 1
                        $numbersWithPlusArray[] = '+' . $tenDigit;
                        $numbersWithoutPlusArray[] = $tenDigit;
                    }
                    // If it's 10-digit, also add 11-digit version
                    elseif (strlen($normalizedNumber) == 10) {
                        $elevenDigit = '1' . $normalizedNumber;
                        $numbersWithPlusArray[] = '+' . $elevenDigit;
                        $numbersWithoutPlusArray[] = $elevenDigit;
                    }

                    $generateUnreadMessage[$normalizedNumber]=$totUnread;
                }
            }
        }else{
            foreach ($from_numbers as $number) {
                $totUnread = $unreadCounts[$number] ?? 0;
                if(!in_array($number, $generateTrashContacts)) {
                    // Fix: Include BOTH 10-digit and 11-digit variations
                    $normalizedNumber = getPhoneNumberWithoutDialCode($number);

                    // Always add the normalized number as-is
                    $numbersWithPlusArray[] = '+' . str_replace('+', '', $normalizedNumber);
                    $numbersWithoutPlusArray[] = $normalizedNumber;

                    // If it's 11-digit (starts with 1), also add 10-digit version
                    if (strlen($normalizedNumber) == 11 && substr($normalizedNumber, 0, 1) == '1') {
                        $tenDigit = substr($normalizedNumber, 1); // Remove leading 1
                        $numbersWithPlusArray[] = '+' . $tenDigit;
                        $numbersWithoutPlusArray[] = $tenDigit;
                    }
                    // If it's 10-digit, also add 11-digit version
                    elseif (strlen($normalizedNumber) == 10) {
                        $elevenDigit = '1' . $normalizedNumber;
                        $numbersWithPlusArray[] = '+' . $elevenDigit;
                        $numbersWithoutPlusArray[] = $elevenDigit;
                    }

                    $generateUnreadMessage[$normalizedNumber]=$totUnread;
                }
            }
        }

        // Remove duplicates from search arrays
        $numbersWithPlusArray = array_unique($numbersWithPlusArray);
        $numbersWithoutPlusArray = array_unique($numbersWithoutPlusArray);

        $findContact = [];
        $contactIds=[];

        // Get unique phone numbers from the campaign (normalize to 10-digit)
        $phoneNumbers = collect($numbersWithoutPlusArray)->map(function($number) {
            return getPhoneNumberWithoutDialCode($number);
        })->unique()->values();

        // Now enhance the chat lookup with all phone number variations
        $allPhoneVariations = [];
        foreach ($phoneNumbers as $baseNumber) {
            $allPhoneVariations[] = $baseNumber;        // 2149575957
            $allPhoneVariations[] = '1' . $baseNumber;  // 12149575957
            $allPhoneVariations[] = '+' . $baseNumber;  // +2149575957
            $allPhoneVariations[] = '+1' . $baseNumber; // +12149575957
        }

        // Re-query messages with all variations to ensure we find the latest messages
        $enhancedChats = $customer->message_logs()
            ->where(function($query) use ($allPhoneVariations) {
                $query->whereIn('to', $allPhoneVariations)
                      ->orWhereIn('from', $allPhoneVariations);
            })
            ->orderBy('updated_at', 'desc')
            ->get(['body', 'to', 'from', 'created_at', 'updated_at', 'campaign_id', 'id']);

        // Group messages by normalized phone number and keep the latest one
        $groupedChats = [];
        foreach ($enhancedChats as $chat) {
            $toKey = getPhoneNumberWithoutDialCode($chat->to);
            $fromKey = getPhoneNumberWithoutDialCode($chat->from);

            // Store for both 'to' and 'from' directions
            if (!isset($groupedChats[$toKey]) || $chat->updated_at > $groupedChats[$toKey]->updated_at) {
                $groupedChats[$toKey] = $chat;
            }
            if (!isset($groupedChats[$fromKey]) || $chat->updated_at > $groupedChats[$fromKey]->updated_at) {
                $groupedChats[$fromKey] = $chat;
            }
        }

        // Update the chat arrays with the latest messages
        foreach ($groupedChats as $phoneKey => $chat) {
            $find_chat[$phoneKey] = Str::limit($chat->body, 50);
            $find_campaign[$phoneKey] = $chat->campaign_id;
            $find_message_id[$phoneKey] = $chat->id;
            $find_created_at[$phoneKey] = $chat->created_at->format('y-m-d h:i:s');
        }

        // PERFORMANCE FIX: Pre-fetch all contacts in one query (N+1 fix for nested loops)
        // Build all possible number variations for lookup
        $allNumberVariations = [];
        foreach ($phoneNumbers as $baseNumber) {
            $allNumberVariations[] = $baseNumber;
            $allNumberVariations[] = '1' . $baseNumber;
            $allNumberVariations[] = '+' . $baseNumber;
            $allNumberVariations[] = '+1' . $baseNumber;
        }
        $allNumberVariations = array_unique($allNumberVariations);

        // Fetch ALL contacts in a single query
        $allContacts = auth('customer')->user()->contacts()
            ->whereIn('number', $allNumberVariations)
            ->orderBy('id', 'desc')
            ->get(['id','number','first_name','last_name','contact_dial_code']);

        // Build hash map for O(1) lookup: number => contact
        $contactsByNumber = [];
        foreach ($allContacts as $contact) {
            // Store contacts with names with higher priority
            $hasName = (trim($contact->first_name ?? '') !== '' && trim($contact->first_name ?? '') !== ' ') ||
                       (trim($contact->last_name ?? '') !== '' && trim($contact->last_name ?? '') !== ' ');

            if (!isset($contactsByNumber[$contact->number]) || ($hasName && !$contactsByNumber[$contact->number]['has_name'])) {
                $contactsByNumber[$contact->number] = [
                    'contact' => $contact,
                    'has_name' => $hasName
                ];
            }
        }

        foreach ($phoneNumbers as $baseNumber) {
            $phoneKey = $baseNumber;

            // Try multiple number variations to find contacts with names
            $variations = [
                $baseNumber,        // 2149575957
                '1' . $baseNumber,  // 12149575957
                '+' . $baseNumber,  // +2149575957
                '+1' . $baseNumber  // +12149575957
            ];

            $bestContact = null;

            // O(1) lookup from hash map instead of O(n) database query
            foreach ($variations as $numberVariation) {
                if (isset($contactsByNumber[$numberVariation]) && $contactsByNumber[$numberVariation]['has_name']) {
                    $bestContact = $contactsByNumber[$numberVariation]['contact'];
                    break; // Found a good one, stop searching
                }
            }

            // If we found a contact with names, use it
            if ($bestContact) {
                $findContact[$phoneKey] = [
                    'label' => '',
                    'number' => getPhoneNumberWithDialCode($bestContact->number, $bestContact->contact_dial_code),
                    'color' => '',
                    'full_name' => $bestContact->full_name ?? '',
                    'id' => $bestContact->id ?? ''
                ];
                $contactIds[] = $bestContact->id;
            } else {
                // Fallback to any contact for this number (O(1) hash map lookup)
                foreach ($variations as $numberVariation) {
                    if (isset($contactsByNumber[$numberVariation])) {
                        $fallbackContact = $contactsByNumber[$numberVariation]['contact'];
                        $findContact[$phoneKey] = [
                            'label' => '',
                            'number' => getPhoneNumberWithDialCode($fallbackContact->number, $fallbackContact->contact_dial_code),
                            'color' => '',
                            'full_name' => $fallbackContact->full_name ?? '',
                            'id' => $fallbackContact->id ?? ''
                        ];
                        $contactIds[] = $fallbackContact->id;
                        break;
                    }
                }
            }
        }

        $unreadsCount=MessageLog::select('from',DB::raw('count(*) as total'))->whereIn('from', $from_numbers)->where('is_read', 'no')->groupBy('from')->pluck('total','from')->toArray();
        $data = [];

        //TODO::Serialize Flagged Contact
        $flagContacts=FlagContact::whereIn('contact_id', $contactIds)->get();
        $generatedFlagArray=[];
        foreach ($flagContacts as $flagContact){
            $generatedFlagArray[$flagContact->contact_id]=$flagContact;
        }

        //Get All Staffs
        $getStaffName=[];
        $assignedStaffs=AssignStaffContact::with(['contact','staff'])->where('customer_id', $customer->id)->get();
        foreach ($assignedStaffs as $assignedStaff){
            $gen_number=$assignedStaff->contact->number;
            $getStaffName[$gen_number]=$assignedStaff->staff->fullname;
        }

        $unreadc=[];
        foreach($unreadsCount as $key=>$uc){
            $unreadc[getPhoneNumberWithoutDialCode($key)]=$uc;
        }

        // Use the deduplicated phone numbers instead of the full array with duplicates
        $key = 0;
        foreach ($phoneNumbers as $from_number) {
            // FIX: Use the correct lookup key for findContact array
            $lookup_key = getPhoneNumberWithoutDialCode($from_number);

            $data[$key]['full_name'] = isset($findContact[$lookup_key]) && isset($findContact[$lookup_key]['full_name']) ? $findContact[$lookup_key]['full_name'] : '';
            $data[$key]['id'] = isset($findContact[$lookup_key]) && isset($findContact[$lookup_key]['id']) ? $findContact[$lookup_key]['id'] : '';
            $data[$key]['number'] = isset($findContact[$lookup_key]) && isset($findContact[$lookup_key]['number']) ? $findContact[$lookup_key]['number'] : '';
            $data[$key]['created_at'] = isset($createdAt) && isset($createdAt[$from_number]) ? $createdAt[$from_number] : '';
            $data[$key]['label'] = isset($findContact[$lookup_key]) && isset($findContact[$lookup_key]['label']) ? $findContact[$lookup_key]['label'] : '';
            $data[$key]['color'] = isset($findContact[$lookup_key]) && isset($findContact[$lookup_key]['color']) ? $findContact[$lookup_key]['color'] : '';
            $data[$key]['body'] = isset($find_chat[$lookup_key]) ? $find_chat[$lookup_key] : '';
            $data[$key]['campaign_id'] = isset($find_campaign[$lookup_key]) ? $find_campaign[$lookup_key] : '';
            $data[$key]['message_id'] = isset($find_message_id[$lookup_key]) ? $find_message_id[$lookup_key] : '';
            $data[$key]['unread'] = $unreadc[$lookup_key] ?? 0;
            $data[$key]['createdAt'] = isset($find_created_at[$lookup_key]) ? $find_created_at[$lookup_key] : '';
            // $data[$key]['flagged'] = $generatedFlagArray && isset($findContact[$lookup_key]) && isset($generatedFlagArray[$findContact[$lookup_key]]) && isset($generatedFlagArray[$findContact[$lookup_key]['id']]) ? true : false;
            $data[$key]['flagged'] = $generatedFlagArray && isset($findContact[$lookup_key])  && isset($generatedFlagArray[$findContact[$lookup_key]['id']]) ? true : false;
            $data[$key]['total_unread'] = isset($generateUnreadMessage[$lookup_key])?$generateUnreadMessage[$lookup_key]:0;
            $data[$key]['assigned_staff_name'] = isset($getStaffName[$from_number])?substr($getStaffName[$from_number], 0, 2):'';

            $key++;
        }

        // $data=collect($data)->sortByDesc('createdAt')->values();
        $labels = collect([]);


        if ($from_numbers->isNotEmpty()) {
            return response()->json(['status' => 'success', 'data' => ['numbers' => $data,'access_staff_view'=>$access_staff_view, 'labels' => $labels, 'page' => $page_no + 1, 'total_conversations' => $totalConversations]]);
        } else {
            return response()->json(['status' => 'success', 'data' => ['numbers' => [], 'page' => 'end', 'total_conversations' => $totalConversations]]);
        }
    }

    public function getNewChat(Request $request){
        try {
            // MEMORY OPTIMIZATION FIX: Use ->count() instead of ->get()
            // This prevents loading 10,000+ records into memory (O(n) → O(1))
            $timeD = new Carbon($request->time);

            // Count directly in database instead of loading all records
            $totalNew = MessageLog::where('customer_id', auth('customer')->user()->id)
                ->where('type', 'inbox')
                ->where('is_read', 'no')
                ->count(); // Changed from ->get() to ->count()

            // Count messages created after the specified time
            $newAfterTime = MessageLog::where('customer_id', auth('customer')->user()->id)
                ->where('type', 'inbox')
                ->where('is_read', 'no')
                ->where('created_at', '>', $timeD)
                ->count();

            return response()->json(['status' => 'success', 'data' => $totalNew, 'new_after_time' => $newAfterTime]);
        } catch (\Exception $ex) {
            return response()->json(['status' => 'failed', 'message'=>$ex->getMessage()]);
        }
    }
    public function label_update(Request $request)
    {
        $request->validate([
            'number' => 'required',
            'label' => 'required'
        ]);
        $phone_number  = getPhoneNumberWithoutDialCode($request->number);
        $contact = Contact::where('number',$phone_number)->first();
        if (!$contact) {
            return response()->json(['status' => 'failed']);
        }
        $label = auth('customer')->user()->labels()->where('id', $request->label)->where('status', 'active')->first();
        if (!$label) {
            return response()->json(['status' => 'failed', 'message' => 'This is not a valid label']);
        }
        $contact->label_id = $label->id;
        $contact->update();
        return response()->json(['status' => 'success', 'message' => 'Label successfully updated']);
    }


    public function get_data(Request $request)
    {
        $customer=auth('customer')->user();

        $no_of_data = 20;

        // Build comprehensive phone number variations for search
        $requestNumber = $request->number;
        $baseNumber = getPhoneNumberWithoutDialCode($requestNumber);

        // For Jefferson's case: 8176662444 should match +18176662444, +118176662444, 118176662444, etc.
        $phoneVariations = [
            $baseNumber,                    // 8176662444
            '1' . $baseNumber,             // 18176662444
            '11' . $baseNumber,            // 118176662444 (malformed double-1 format)
            '+' . $baseNumber,             // +8176662444
            '+1' . $baseNumber,            // +18176662444
            '+11' . $baseNumber,           // +118176662444 (extra format found in DB)
            $requestNumber,                // Original format from request
            str_replace('+', '', $requestNumber), // Remove any + signs
            "+" . str_replace('+', '', $requestNumber), // Add + if not present
            "+1" . str_replace('+', '', $requestNumber), // Add +1 if not present
            "+11" . str_replace('+', '', $requestNumber), // Add +11 format
            "11" . str_replace('+', '', $requestNumber) // Add 11 prefix without plus
        ];

        // Remove duplicates
        $phoneVariations = array_unique($phoneVariations);

        if($customer->type=='staff') {
            $staffCampaign=AssignStaffContact::where('staff_id', $customer->id)->pluck('campaign_id');
            $chats = MessageLog::whereIn('campaign_id', $staffCampaign)->where(function ($q) use ($phoneVariations) {
                $q->whereIn('to', $phoneVariations)
                  ->orWhereIn('from', $phoneVariations);
            })->orderByDesc('created_at')->limit($no_of_data)->get(['id', 'is_read', 'body', 'to', 'from', 'type', 'created_at', 'updated_at', 'status', 'message_files'])->toArray();
        }else{
            $chats = auth('customer')->user()->message_logs()->where(function ($q) use ($phoneVariations) {
                $q->whereIn('to', $phoneVariations)
                  ->orWhereIn('from', $phoneVariations);
            })->orderByDesc('created_at')->limit($no_of_data)->get(['id', 'is_read', 'body', 'to', 'from', 'type', 'created_at', 'updated_at', 'status', 'message_files'])->toArray();
        }

        // Normalize outbound message timestamps - these are in server timezone, convert to UTC
        foreach ($chats as &$chat) {
            if (isset($chat['created_at'])) {
                // Parse as server timezone, then convert to UTC ISO
                $chat['created_at'] = \Carbon\Carbon::parse($chat['created_at'], config('app.timezone'))->utc()->toISOString();
            }
            if (isset($chat['updated_at'])) {
                // Parse as server timezone, then convert to UTC ISO
                $chat['updated_at'] = \Carbon\Carbon::parse($chat['updated_at'], config('app.timezone'))->utc()->toISOString();
            }
        }
        unset($chat); // IMPORTANT: Unset reference to avoid PHP foreach reference bug

        // ENHANCEMENT: Add inbound messages to chat conversation
        $inboundMessages = DB::table('inbound_messages')->where('customer_id', $customer->id)->where(function ($q) use ($phoneVariations) {
            $q->whereIn('from_number', $phoneVariations);
        })->orderByDesc('created_at')->limit($no_of_data)->get([
            'id', 'from_number', 'to_number', 'message_text', 'message_type', 'media_files', 'received_at', 'created_at', 'updated_at', 'status'
        ])->toArray();

        // Transform inbound messages to match outbound message structure
        foreach ($inboundMessages as $inbound) {
            // Use received_at if available (from webhook, likely UTC), otherwise created_at (server timezone)
            $timestamp = $inbound->received_at ?: $inbound->created_at;

            // If using received_at, it's already UTC from webhook
            if ($inbound->received_at) {
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp, 'UTC');
            } else {
                // If using created_at, it's in server timezone, convert to UTC
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp, config('app.timezone'))->utc();
            }

            $transformedMessage = [
                'id' => 'inbound_' . $inbound->id, // Prefix to avoid ID conflicts
                'is_read' => 'yes', // Default to read for now
                'body' => $inbound->message_text,
                'to' => $inbound->to_number,
                'from' => $inbound->from_number,
                'type' => 'received', // Distinguish from 'sent' outbound messages
                'created_at' => $carbonTimestamp->toISOString(),
                'updated_at' => $carbonTimestamp->toISOString(),
                'status' => 'succeed', // Default to succeed for inbound
                'message_files' => $inbound->media_files ?: '[]'
            ];
            $chats[] = $transformedMessage;
        }

        $messageLogIds=[];
        foreach ($chats as $chat){
            if($chat['is_read']=='no'){
                $messageLogIds[]=$chat['id'];
            }
        }
        if($messageLogIds){
            auth('customer')->user()->message_logs()->whereIn('id',$messageLogIds)->update(['is_read'=>'yes']);
        }

        // Process message_files JSON strings into arrays for JavaScript consumption
        foreach ($chats as &$chat) {
            if (!empty($chat['message_files'])) {
                $files = json_decode($chat['message_files'], true);
                $chat['message_files'] = $files;

                // SERVER-SIDE: Add image HTML directly to body for immediate display
                if ($files && is_array($files) && count($files) > 0) {
                    $imageHtml = '';

                    // Handle nested array structure from inbound messages: [[{file1}, {file2}]]
                    foreach ($files as $fileItem) {
                        if (is_string($fileItem)) {
                            // Simple string URL
                            $imageHtml .= '<div style="margin: 10px 0;"><img src="' . $fileItem . '" style="max-width: 200px; border-radius: 8px;" onclick="window.open(\'' . $fileItem . '\', \'_blank\')"></div>';
                        } elseif (is_array($fileItem)) {
                            // Check if this is a nested array (inbound format) or direct file object
                            if (isset($fileItem['url']) || isset($fileItem['public_url'])) {
                                // Direct file object: {url: "...", public_url: "..."}
                                $url = $fileItem['url'] ?? $fileItem['public_url'];
                                $imageHtml .= '<div style="margin: 10px 0;"><img src="' . $url . '" style="max-width: 200px; border-radius: 8px;" onclick="window.open(\'' . $url . '\', \'_blank\')"></div>';
                            } else {
                                // Nested array format: [{file1}, {file2}] - iterate deeper
                                foreach ($fileItem as $nestedFile) {
                                    if (is_array($nestedFile) && (isset($nestedFile['url']) || isset($nestedFile['public_url']))) {
                                        $url = $nestedFile['url'] ?? $nestedFile['public_url'];
                                        $imageHtml .= '<div style="margin: 10px 0;"><img src="' . $url . '" style="max-width: 200px; border-radius: 8px;" onclick="window.open(\'' . $url . '\', \'_blank\')"></div>';
                                    }
                                }
                            }
                        }
                    }
                    // Apply line break formatting to text content before combining with HTML
                    $textWithLineBreaks = nl2br($chat['body']);
                    $chat['body'] = $imageHtml . $textWithLineBreaks;
                } else {
                    // Handle case where message_files exists but is empty array (SMS with no media)
                    $chat['message_files'] = null;
                    $chat['body'] = nl2br($chat['body']);
                }
            } else {
                $chat['message_files'] = null;
                // Apply line break formatting to plain text messages (no media files)
                $chat['body'] = nl2br($chat['body']);
            }
        }
        unset($chat); // IMPORTANT: Unset reference to avoid PHP foreach reference bug

        $contact_id = auth('customer')->user()->contacts()->select('id','first_name','last_name','label_id','address')->where('number',  getPhoneNumberWithoutDialCode($request->number))->orWhere('number', str_replace('+', '', $request->number))->orWhere('number', "+" . str_replace('+', '', $request->number))->orWhere('number', "+1" . str_replace('+', '', $request->number))->orderBy('id', 'desc')->first();

        if ($contact_id) {
            $address = isset($contact_id->address) ? $contact_id->address : '';
            $exception_cache=cache('exception_'.auth('customer')->id());
            $isException='';
            if($exception_cache){
                $exceptions=json_decode($exception_cache);
                if($exceptions && in_array($contact_id->id,$exceptions)){
                    $isException='true';
                }
            }else{
                $exception_contacts=Exception::where('customer_id',auth('customer')->id())->pluck('contact_id')->toArray();

                if($exception_contacts){
                    cache()->remember('exception_'.auth('customer')->id(), 10800, function () use ($exception_contacts) {
                        return json_encode($exception_contacts);
                    });
                }
            }

            $work_flow = WorkFlowChat::where('number', $request->number)
            ->pluck('work_flow_id')
            ->toArray();

            $label = auth('customer')->user()->labels()->select('id','color')->where('id', $contact_id->label_id)->where('status', 'active')->first();

            return response()->json(['status' => 'success', 'data' => ['address' => $address, 'number' => $isException, 'id' => $contact_id->id, 'color' => $label->color ?? '', 'label' => $label->id ?? '', 'name' => $contact_id->full_name, 'messages' => $chats,'work_flow'=>$work_flow??'', 'page' => count($chats) < $no_of_data ? 'end' : 2]]);
        }

        return response()->json(['status' => 'success', 'data' => ['id' => null, 'label' => null, 'messages' => $chats, 'page' => count($chats) < $no_of_data ? 'end' : 2]]);
    }

    public function get_chats(Request $request)
    {

        $chats_no = $request->chats;
        if (!$chats_no) abort(404);

        $no_of_data = 20;
        $offset = ($chats_no * $no_of_data) - $no_of_data;

        $chats = auth('customer')->user()->message_logs()->where(function ($q) use ($request) {
            $q->where('to', $request->number)->orWhere('to', str_replace('+', '', $request->number))->orWhere('to', "+" . str_replace('+', '', $request->number))->orWhere('to', "+1" . str_replace('+', '', $request->number));
        })->orWhere(function ($q) use ($request) {
            $q->where('from', $request->number)->orWhere('from', str_replace('+', '', $request->number))->orWhere('from', "+" . str_replace('+', '', $request->number))->orWhere('from', "+1" . str_replace('+', '', $request->number));
        })->orderByDesc('created_at')->offset($offset)->limit($no_of_data)->get(['body', 'to', 'from', 'type', 'created_at', 'updated_at', 'message_files'])->toArray();

        // Normalize outbound message timestamps - these are in server timezone, convert to UTC
        foreach ($chats as &$chat) {
            if (isset($chat['created_at'])) {
                // Parse as server timezone, then convert to UTC ISO
                $chat['created_at'] = \Carbon\Carbon::parse($chat['created_at'], config('app.timezone'))->utc()->toISOString();
            }
            if (isset($chat['updated_at'])) {
                // Parse as server timezone, then convert to UTC ISO
                $chat['updated_at'] = \Carbon\Carbon::parse($chat['updated_at'], config('app.timezone'))->utc()->toISOString();
            }
        }

        // ENHANCEMENT: Add inbound messages for pagination
        $inboundMessages = DB::table('inbound_messages')->where('customer_id', auth('customer')->user()->id)->where(function ($q) use ($request) {
            $q->where('from_number', $request->number)
              ->orWhere('from_number', str_replace('+', '', $request->number))
              ->orWhere('from_number', "+" . str_replace('+', '', $request->number))
              ->orWhere('from_number', "+1" . str_replace('+', '', $request->number));
        })->orderByDesc('created_at')->offset($offset)->limit($no_of_data)->get([
            'from_number', 'to_number', 'message_text', 'message_type', 'media_files', 'received_at', 'created_at', 'updated_at'
        ])->toArray();

        // Transform inbound messages to match outbound message structure
        foreach ($inboundMessages as $inbound) {
            // Use received_at if available (from webhook, likely UTC), otherwise created_at (server timezone)
            $timestamp = $inbound->received_at ?: $inbound->created_at;

            // If using received_at, it's already UTC from webhook
            if ($inbound->received_at) {
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp, 'UTC');
            } else {
                // If using created_at, it's in server timezone, convert to UTC
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp, config('app.timezone'))->utc();
            }

            $transformedMessage = [
                'body' => $inbound->message_text,
                'to' => $inbound->to_number,
                'from' => $inbound->from_number,
                'type' => 'received',
                'created_at' => $carbonTimestamp->toISOString(),
                'updated_at' => $carbonTimestamp->toISOString(),
                'message_files' => $inbound->media_files ?: '[]'
            ];
            $chats[] = $transformedMessage;
        }

        // Process message_files JSON strings into arrays for JavaScript consumption
        foreach ($chats as &$chat) {
            if (!empty($chat['message_files'])) {
                $files = json_decode($chat['message_files'], true);
                $chat['message_files'] = $files;

                // SERVER-SIDE: Add image HTML directly to body for immediate display
                if ($files && is_array($files) && count($files) > 0) {
                    $imageHtml = '';

                    // Handle nested array structure from inbound messages: [[{file1}, {file2}]]
                    foreach ($files as $fileItem) {
                        if (is_string($fileItem)) {
                            // Simple string URL
                            $imageHtml .= '<div style="margin: 10px 0;"><img src="' . $fileItem . '" style="max-width: 200px; border-radius: 8px;" onclick="window.open(\'' . $fileItem . '\', \'_blank\')"></div>';
                        } elseif (is_array($fileItem)) {
                            // Check if this is a nested array (inbound format) or direct file object
                            if (isset($fileItem['url']) || isset($fileItem['public_url'])) {
                                // Direct file object: {url: "...", public_url: "..."}
                                $url = $fileItem['url'] ?? $fileItem['public_url'];
                                $imageHtml .= '<div style="margin: 10px 0;"><img src="' . $url . '" style="max-width: 200px; border-radius: 8px;" onclick="window.open(\'' . $url . '\', \'_blank\')"></div>';
                            } else {
                                // Nested array format: [{file1}, {file2}] - iterate deeper
                                foreach ($fileItem as $nestedFile) {
                                    if (is_array($nestedFile) && (isset($nestedFile['url']) || isset($nestedFile['public_url']))) {
                                        $url = $nestedFile['url'] ?? $nestedFile['public_url'];
                                        $imageHtml .= '<div style="margin: 10px 0;"><img src="' . $url . '" style="max-width: 200px; border-radius: 8px;" onclick="window.open(\'' . $url . '\', \'_blank\')"></div>';
                                    }
                                }
                            }
                        }
                    }
                    // Apply line break formatting to text content before combining with HTML
                    $textWithLineBreaks = nl2br($chat['body']);
                    $chat['body'] = $imageHtml . $textWithLineBreaks;
                } else {
                    // Handle case where message_files exists but is empty array (SMS with no media)
                    $chat['message_files'] = null;
                    $chat['body'] = nl2br($chat['body']);
                }
            } else {
                $chat['message_files'] = null;
                // Apply line break formatting to plain text messages (no media files)
                $chat['body'] = nl2br($chat['body']);
            }
        }

        // Timestamps are already normalized to ISO format in each processing loop above

        if ($chats) {
            return response()->json(['status' => 'success', 'data' => ['messages' => $chats, 'page' => count($chats) < $no_of_data ? 'end' : $chats_no + 1]]);
        } else {
            return response()->json(['status' => 'success', 'data' => ['messages' => [], 'page' => 'end']]);
        }
    }

    public function exception(Request $request)
    {
        $label = auth('customer')->user()->labels()->where('title', 'new')->first();
        if (!$label) {
            $label = new Label();
            $label->title = 'new';
            $label->status = 'active';
            $label->customer_id = auth('customer')->user()->id;
            $label->color = 'red';
            $label->save();
        }

        $phone_number  = getPhoneNumberWithoutDialCode($request->number);
        $contact = auth('customer')->user()->contacts()->where('number', $phone_number)->firstOrFail();

        if (!$contact) {
            $contact = new Contact();
            $contact->customer_id = auth('customer')->user()->id;
            $contact->number = $request->number;
            $contact->label_id = $label->id;
            $contact->save();
        }

        if ($request->type == 'add') {
            $exception = new Exception();
            $exception->contact_id = $contact->id;
            $exception->number = $request->number;
            $exception->customer_id = auth('customer')->user()->id;
            $exception->save();
            $exception_contacts=Exception::where('customer_id',auth('customer')->id())->pluck('contact_id')->toArray();
            if($exception_contacts){
                cache()->remember('exception_'.auth('customer')->id(), 10800, function () use ($exception_contacts) {
                    return json_encode($exception_contacts);
                });
            }
            return response()->json(['status' => 'success', 'type' => $request->type]);
        } elseif ($request->type == 'delete') {
            $exception = Exception::where('number', $request->number)->orWhere('number', str_replace('+', '', $request->number))->where('customer_id', auth('customer')->user()->id)->first();
            if ($exception) {
                $exception->delete();
                $exception_contacts=Exception::where('customer_id',auth('customer')->id())->pluck('contact_id')->toArray();
                if($exception_contacts){
                    cache()->remember('exception_'.auth('customer')->id(), 10800, function () use ($exception_contacts) {
                        return json_encode($exception_contacts);
                    });
                }
            }
            return response()->json(['status' => 'success', 'type' => $request->type]);
        } elseif ($request->type == 'block') {
            $exception = Exception::where('number', $request->number)->where('customer_id', auth('customer')->user()->id)->where('type', 'block')->first();
            if (!$exception) {
                $exception = new Exception();
            }
            $exception->contact_id = $contact->id;
            $exception->number = $request->number;
            $exception->type = 'block';
            $exception->customer_id = auth('customer')->user()->id;
            $exception->save();

            if ($request->ajax()) {
                return response()->json(['status' => 'success', 'type' => $request->type]);
            }
            return redirect()->back()->with(['msg' => 'Contact has been blocked']);
        }

    }

    public function addNewContact(Request $request)
    {
        $label = auth('customer')->user()->labels()->where('id', $request->label)->where('status', 'active')->first();
        if (!$label) {
            return response()->json(['status' => 'failed', 'message' => 'This is not a valid label']);
        }
        $preContact = Contact::where_number($request->number)->first();
        if ($preContact) {
            $preContact->label_id = $label->id;
            $preContact->save();
            return response()->json(['status' => 'success', 'message' => 'Contact Successfully added']);
        }
        $contact = new Contact();
        $contact->customer_id = auth('customer')->user()->id;
        $contact->number = "+" . str_replace('+', '', $request->number);
        $contact->label_id = $label->id;
        $contact->save();
        return response()->json(['status' => 'success', 'message' => 'Contact Successfully added']);
    }

    public function sendContactInfo(Request $request)
    {
        if (!$request->number || !$request->url) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid Request']);
        }
        $customer = auth('customer')->user();
        $contact = $customer->contacts()->select('first_name', 'last_name', 'number', 'email', 'label_id', 'city', 'state', 'zip_code', 'note', 'address', 'company')
            ->where_number($request->number)->first();
        if (!$contact) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid number']);
        }
        // Get messages for this contact, handling different phone number formats
        $contactNumbers = [
            $contact->number,
            str_replace('+', '', $contact->number),
            '+' . str_replace('+', '', $contact->number)
        ];
        if (strlen(str_replace('+', '', $contact->number)) == 10) {
            $contactNumbers[] = '1' . str_replace('+', '', $contact->number);
            $contactNumbers[] = '+1' . str_replace('+', '', $contact->number);
        }
        $contactNumbers = array_unique($contactNumbers);
        
        $message_logs = MessageLog::select('to', 'from', 'body', 'type', 'status', 'created_at', 'updated_at', 'message_files')
            ->where(function($query) use ($contactNumbers) {
                foreach ($contactNumbers as $number) {
                    $query->orWhere('to', $number)->orWhere('from', $number);
                }
            })
            ->orderByDesc('updated_at')
            ->get();

        $contactData = [
            'first_name' => $contact->first_name,
            'last_name' => $contact->last_name,
            'number' => $contact->number,
            'email' => $contact->email,
            'city' => $contact->city,
            'state' => $contact->state,
            'zip_code' => $contact->zip_code,
            'address' => $contact->address,
            'note' => $contact->note,
            'company' => $contact->company,
            'label' => null
        ];
        if (isset($contact->label)) {
            $contactData['label'] = [
                'title' => $contact->label->title,
                'color' => $contact->label->color,
            ];
        }
        $messageData = [];
        foreach ($message_logs as $key => $message_log) {
            $messageData[$key]['from'] = $message_log->from;
            $messageData[$key]['to'] = $message_log->to;
            $messageData[$key]['body'] = $message_log->body;
            $messageData[$key]['type'] = $message_log->type;
            $messageData[$key]['status'] = $message_log->status;
            $messageData[$key]['created_at'] = $message_log->created_at->toDateTimeString();
            $messageData[$key]['updated_at'] = $message_log->updated_at->toDateTimeString();
            $messageData[$key]['message_files'] = $message_log->message_files ? json_decode($message_log->message_files, true) : null;
        }

        $data = [
            'contact' => $contactData,
            'messages' => $messageData,
        ];

        $client = new \GuzzleHttp\Client(['verify' => false]);
        if ($request->url_method == 'post') {
            $client->post($request->url, [
                'form_params' => $data
            ]);
        } else {
            $client->get($request->url, [
                'query' => $data
            ]);
        }
        return response()->json(['status' => 'success']);
    }

    public function findUser(Request $request)
    {
        $page_no = $request->page;
        if (!$page_no) abort(404);

        $no_of_data = 20;
        $offset = ($page_no * $no_of_data) - $no_of_data;

        $contacts = auth('customer')->user()->contacts()->limit($no_of_data)->offset($offset)->select(['first_name', 'last_name', 'id', 'number']);
        if ($request->name) {
            $nameArray = explode(' ', $request->name);
            foreach ($nameArray as $item) {
                $contacts->where(function ($q) use ($item) {
                    $q->orWhere(DB::raw('CONCAT(`first_name`," ",`last_name`)'), 'like', '%' . $item . '%')
                        ->orWhere('number', 'like', '%' . $item . '%');
                });
            }
        }

        $allContacts = [];
        foreach ($contacts->get() as $contact) {
            $allContacts[] = [
                'name' => $contact->fullname ? ucwords($contact->fullname) : $contact->number,
                'number' => $contact->number,
                'id' => $contact->id,
            ];
        }

        return response()->json(['data' => $allContacts, 'status' => 'success']);

    }

    public function deleteFullConversation(Request $request)
    {
        $phone_number  = getPhoneNumberWithoutDialCode($request->number);
        $contact = auth('customer')->user()->contacts()->where('number', $phone_number)->firstOrFail();
        $full_number = trim($contact->contact_dial_code) . trim($contact->number);
        auth('customer')->user()->message_logs()->where('from', $full_number)->orWhere('to', $full_number)->delete();

        return back()->with('success', trans('Conversation successfully deleted'));
    }
    public function pop_up_message_send(Request $request){

        $request->validate([
            'send_type' => 'required',
            'from_number' => 'required|array',
            'to_numbers' => 'required',
            'message_body' => 'required',
            'from_selected_type' => 'required',
        ]);
        DB::beginTransaction();
        try{
            $current_plan = auth('customer')->user()->plan;
            if (!$current_plan)
                return response()->json(['status'=>'failed', 'message'=>'Customer doesn\'t have any plan right now']);
                $coverages=Coverage::whereIn('id', json_decode($current_plan->coverage_ids))->get();
             $coverage_rate = [];
             if ($coverages) {
                 foreach ($coverages as $coverage) {
                     if ($request->from_selected_type == 'sms') {
                         $coverage_rate[$coverage->country_code] = $coverage->plain_sms;
                     }
                 }
             }
             $to_numbers = [];
             $totalTo = [];
             $totalSmsAmount = 0;
             $to_numbers = explode(",",$request->to_numbers);
             foreach ($to_numbers as $item) {

                $country_code = getCountryDialCode($item);
                if(isset($coverage_rate[str_replace('+','',$country_code)])){
                    $totalTo[] = $item;
                    $totalSmsAmount=$totalSmsAmount + $coverage_rate[str_replace('+','',$country_code)];
                }
            }
            $totalTo = array_unique($totalTo);

            if (count($totalTo) <= 0) {
                return response()->json(['status'=>'failed', 'message'=>'Select at last one number']);
            }

            $allFromNumber=[];
            if ($request->send_type=='number') {
                foreach ($request->from_number as $item) {
                    $number = (array)json_decode($item);
                    if (isset($number['type'])) {
                        if ($number['type'] == 'from') {
                            $allFromNumber[] = $number['number'];
                        }
                    }
                }

                $allNumbers = Number::whereIn('number', $allFromNumber)->get();

                $find_gateway_id=[];
                foreach ($allNumbers as $from_gateway) {
                    $find_gateway_id[$from_gateway->number]=$from_gateway->dynamic_gateway_id;
                }

            }else if($request->send_type=='sender_id') {
                $allFromSenderIds=[];
                foreach ($request->from_number as $item) {
                    $number = (array)json_decode($item);
                    if (isset($number['type'])) {
                        if ($number['type'] == 'from') {
                            $allFromSenderIds[] = $number['id'];
                        }
                    }
                }

                $senderIds=SenderId::whereIn('id', $allFromSenderIds)->get();
                foreach($senderIds as $senderid){
                    $allFromNumber[]=$senderid->sender_id;
                }
                $allNumbers = $allFromNumber;
                $find_gateway_id=[];
                foreach ($senderIds as $from_gateway) {
                    $find_gateway_id[$from_gateway->sender_id]=$from_gateway->dynamic_gateway_id;
                }
            }
            $allFromNumber = array_values(array_unique($allFromNumber));
            $wallet = auth('customer')->user()->wallet()->first();
            $totalCount=1;
            $requestCharacters=$request->message_body;
            $characters=mb_strlen($requestCharacters, "UTF-8");
            if (strlen($requestCharacters) != strlen(utf8_decode($requestCharacters))) {
                if($characters && $characters > 70){
                    $grandTotal=ceil($characters / 70);
                    if($grandTotal > 1)
                        $totalCount= $grandTotal;
                }
            }else {
                if($characters && $characters > 160){
                    $grandTotal=ceil($characters / 160);
                    if($grandTotal > 1)
                        $totalCount= $grandTotal;
                }
            }

            $totalToNumbers= ($totalSmsAmount * $totalCount);
            $totalSmsCredit=$totalToNumbers;
            if($wallet->credit < $totalSmsCredit){
                return response()->json(['status'=>'failed','message'=>'Insufficient Balance']);
            }

            if ($current_plan) {
                $wallet->credit = $wallet->credit - $totalSmsCredit;
                $wallet->save();
            }
            $from = $allFromNumber;
            $to = $totalTo;
            $totalToNumbersCount = 0;
            $generatedToNumbers = [];
            for ($i = 0; $i < count($to); $i += count($from)) {
                for ($j = 0; $j < count($from); $j++) {
                    if (isset($to[$i + $j])) {
                        $generatedToNumbers[$from[$j]][] = trim($to[$i + $j]);
                        $totalToNumbersCount++;
                    }
                }
            }
            $customer = auth('customer')->user();
            $sms_queue = [];
            foreach ($generatedToNumbers as $key => $toNumbers) {

                $dynamic_gateway_id = isset($find_gateway_id[$key]) ? $find_gateway_id[$key] : '';
                if ($dynamic_gateway_id) {
                    $newMessage = new Message();
                    $newMessage->customer_id = $customer->id;
                    $newMessage->body = json_encode($request->message_body);
                    $newMessage->numbers = json_encode(['from' => $key, 'to' => $toNumbers]);
                    $newMessage->sender_type = $request->from_selected_type;
                    $newMessage->schedule_datetime = now()->format('Y-m-d H:i:s');
                    $newMessage->type = 'sent';
                    $newMessage->read = 'no';
                    $newMessage->save();

                    // Pre-calculate common values to avoid repeated function calls
                    $current_time = now();
                    $contacts_to_create = [];

                    foreach($toNumbers as $to_number){

                        $sms_queue[] = [
                            'message_id' => $newMessage->id,
                            'from' => $key,
                            'to' => $to_number,
                            'from_type' => $request->from_selected_type,
                            'body' => $request->message_body,
                            'dynamic_gateway_id' => $dynamic_gateway_id,
                            'created_at' => $current_time,
                            'updated_at' => $current_time,
                            'type' => 'sent',
                        ];

                        // Collect contact data for batch creation
                        $clean_number = getPhoneNumberWithoutDialCode($to_number);
                        $dial_code = getCountryDialCode($to_number);

                        $contacts_to_create[] = [
                            'number' => $clean_number,
                            'customer_id' => $customer->id,
                            'contact_dial_code' => $dial_code,
                            'created_at' => $current_time,
                            'updated_at' => $current_time,
                        ];
                    }

                    // Batch create contacts (much faster than individual firstOrCreate calls)
                    if (!empty($contacts_to_create)) {
                        Contact::insertOrIgnore($contacts_to_create);
                    }
                }
            }

            // FIXED: Only create in sms_queues, not message_logs
            // message_logs entries will be created by SendSms job after successful sending
            $createdMessages = auth('customer')->user()->sms_queues()->createMany($sms_queue);

            // CRITICAL FIX: Actually dispatch the jobs to Redis queue for processing
            foreach ($createdMessages as $queueMessage) {
                $queueType = CustomerQueueRouter::inferQueueType($queueMessage->message_files ?? null);
                CustomerQueueRouter::registerQueue($customer->id, $queueType);
                \App\Jobs\SendSms::dispatch($queueMessage, 'bulk')
                    ->onQueue(CustomerQueueRouter::getQueue($customer->id, $queueType));
            }

            DB::commit();
            return response()->json(['status'=>'success','message'=> 'Message sent successfully']);
        }catch(\Exception $ex){
            DB::rollBack();
            return response()->json(['status'=>'failed', 'message'=>$ex->getMessage()]);
         }

    }

    public function addWorkFlow(Request $request)
    {
        DB::beginTransaction();

        try {

            $customer = auth('customer')->user();
            $sms_queues = $customer->sms_queues()->where('message_id',$request->messlogID)->first();

            if ($sms_queues->from) {
                $formValue = $sms_queues->from;

                if (preg_match('/^\+?\d{1,4}[\s\-]?\(?\d{1,3}\)?[\s\-]?\d{3}[\s\-]?\d{4}$/', $formValue)) {
                    $from_type = 'phone_number';
                }
                elseif (preg_match('/^[A-Za-z0-9]{3,11}$/', $formValue)) {
                    $from_type = 'sender_id';
                } else {
                    return response()->json(['message' => 'Invalid phone number or sender ID format.'], 400);
                }
            } else {
                return response()->json(['message' => 'The "from" field is required.'], 400);
            }

            $old_work_flow = WorkFlowChat::where('work_flow_id', $request->workFlowID)->where('number',$request->number)->first();
            if($old_work_flow){
                return response()->json([
                    'status' => 'error',
                    'message' => 'This Contact is under this WorkFlow',
                ]);
            }
            $work_flow = new WorkFlowChat();
            $work_flow->customer_id = $customer->id;
            $work_flow->work_flow_id = $request->workFlowID;
            $work_flow->contact_id = $request->contactID;
            $work_flow->number = $request->number;
            $work_flow->from = $sms_queues->from;
            $work_flow->save();

            $this->re_run_flow([$work_flow->number],$work_flow->from,$work_flow->contact_id,$work_flow->work_flow_id,$from_type);
            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $work_flow
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    function re_run_flow($number,$from,$contact_id,$work_flow_id,$type)
    {
        $workFlowDetail = WorkFlowDetail::where('work_flow_id', $work_flow_id)
        ->orderBy('serial', 'asc')
        ->get();
        $customer = auth('customer')->user();

        if ($workFlowDetail) {
            $delaySeconds = 0;
            foreach ($workFlowDetail as $item) {
                if ($item->type == 'delay') {
                    if ($item->time_type == 'min') {
                        $delaySeconds += $item->time * 60;
                    } elseif ($item->time_type == 'hour') {
                        $delaySeconds += $item->time * 60 * 60;
                    } elseif ($item->time_type == 'day') {
                        $delaySeconds += $item->time * 60 * 60 * 24;
                    }
                }
                if ($item->type == 'sms') {
                    $smsData = [
                        'name' => $item->name,
                        'message' => $item->message,
                        'serial' => $item->serial,
                    ];

                    $schedule_datetime = now()->addSeconds($delaySeconds)->format('Y-m-d H:i:s');
                    $all_data = [
                        'smsData' => $smsData,
                        'to' => $number,
                        'from' => $from,
                        'customer_id' => $customer->id,
                        'type' => $type,
                        'schedule_datetime' => $schedule_datetime,
                    ];

                SendWorkflowSMS::dispatch($all_data);
                // SendWorkflowSMS::dispatch($smsData,$number,$from,$contact_id,$customer,$type)->delay(now()->addSeconds($delaySeconds));
                }
            }

            return response()->json(['status' => 'Workflow run scheduled successfully.']);
        }

        return response()->json(['status' => 'Workflow not found.']);
    }

    /**
     * Check if contact is in opt-out group
     */
    public function checkOptOutStatus(Request $request)
    {
        $customer = auth('customer')->user();
        $phoneNumber = $request->phone_number;

        if (!$phoneNumber) {
            return response()->json(['is_opted_out' => false]);
        }

        // Find the opt-out group for this customer
        $optOutGroup = $customer->groups()->where('name', 'LIKE', '%opt%out%')->first();

        if (!$optOutGroup) {
            return response()->json(['is_opted_out' => false]);
        }

        // Find the contact
        $contact = Contact::where('customer_id', $customer->id)
            ->where('number', $phoneNumber)
            ->first();

        if (!$contact) {
            return response()->json(['is_opted_out' => false]);
        }

        // Check if in opt-out group
        $exists = DB::table('contact_groups')
            ->where('contact_id', $contact->id)
            ->where('group_id', $optOutGroup->id)
            ->exists();

        return response()->json([
            'is_opted_out' => $exists,
            'group_name' => $exists ? $optOutGroup->name : null
        ]);
    }

    /**
     * Add contact to opt-out group
     */
    public function optOutContact(Request $request)
    {
        $customer = auth('customer')->user();
        $phoneNumber = $request->phone_number;

        if (!$phoneNumber) {
            return response()->json(['success' => false, 'message' => 'Phone number is required'], 400);
        }

        // Find the opt-out group for this customer
        $optOutGroup = $customer->groups()->where('name', 'LIKE', '%opt%out%')->first();

        if (!$optOutGroup) {
            return response()->json(['success' => false, 'message' => 'Opt-out group not found. Please create an "Opt Out" group first.'], 404);
        }

        // Find or create the contact
        $contact = Contact::where('customer_id', $customer->id)
            ->where('number', $phoneNumber)
            ->first();

        if (!$contact) {
            return response()->json(['success' => false, 'message' => 'Contact not found'], 404);
        }

        // Check if already in opt-out group
        $exists = DB::table('contact_groups')
            ->where('contact_id', $contact->id)
            ->where('group_id', $optOutGroup->id)
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Contact is already in the opt-out group'], 409);
        }

        // Add contact to opt-out group
        DB::table('contact_groups')->insert([
            'contact_id' => $contact->id,
            'group_id' => $optOutGroup->id,
            'customer_id' => $customer->id,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Contact added to opt-out group successfully',
            'group_name' => $optOutGroup->name
        ]);
    }
}
