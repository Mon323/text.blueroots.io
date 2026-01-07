<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthorizationToken;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\MessageLog;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function numberDetails(Request $request)
    {
        // SECURITY: Validate API access and get authenticated user
        $authorizationToken = AuthorizationToken::where('access_token', $request->api_key)->first();
        if (!$authorizationToken) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid API key'], 401);
        }
        
        $user = Customer::where('id', $authorizationToken->customer_id)->first();
        if (!$user) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid customer'], 404);
        }

        $page_no = $request->page??0;
        $no_of_data = 20;
        $offset = ($page_no * $no_of_data) - $no_of_data;

        $request['number']='+'.str_replace('+','',$request->number);
        
        // SECURITY FIX: Only allow access to contacts belonging to authenticated customer
        $contact = Contact::select('first_name','last_name','number', 'email', 'city', 'state','zip_code', 'note', 'address', 'company','created_at', 'updated_at')
            ->where('number', $request->number)
            ->where('customer_id', $user->id)  // CRITICAL: Customer isolation
            ->first();
            
        if (!$contact) {
            return response()->json(['status' => 'failed', 'message' => 'Contact not found or access denied']);
        }
        
        // SECURITY FIX: Only access messages belonging to authenticated customer
        $message_logs = MessageLog::select('to','from','body','type','status', 'created_at', 'updated_at')
            ->where(function($query) use ($contact) {
                $query->where('to', $contact->number)->orWhere('from', $contact->number);
            })
            ->where('customer_id', $user->id)  // CRITICAL: Customer isolation
            ->orderByDesc('updated_at')
            ->offset($offset)
            ->limit($no_of_data)
            ->get();

        $data=[
            'contact'  =>$contact,
            'messages'  =>$message_logs,
            'more'=>count($message_logs)>=$no_of_data
        ];
        return response()->json(['status'=>'success', 'data'=>$data]);

    }

    public function contactList(Request $request){
        $authorizationToken= AuthorizationToken::where('access_token', $request->api_key)->first();
        if(!$authorizationToken){
            return response()->json(['response'=>'1003']);
        }
        $user=Customer::where('id', $authorizationToken->customer_id)->first();
        if(!$user){
            return response()->json(['response'=>'1001'], 404);
        }
        $page_no = $request->page??0;
        $no_of_data = 20;
        $offset = ($page_no * $no_of_data) - $no_of_data;

        $contacts = Contact::select('first_name','last_name','number', 'email', 'city', 'state','zip_code', 'note', 'address', 'company','created_at', 'updated_at')
            ->where('customer_id', $user->id)->offset($offset)->limit($no_of_data)->get();

        return response()->json(['status'=>'success', 'data'=>$contacts]);
    }
}
