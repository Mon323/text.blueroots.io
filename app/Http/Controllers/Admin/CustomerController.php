<?php

namespace App\Http\Controllers\Admin;

use App\Events\SendMail;
use App\Http\Controllers\Controller;
use App\Models\BecameReseller;
use App\Models\BillingRequest;
use App\Models\Customer;
use App\Models\CustomerSettings;
use App\Models\DynamicGateway;
use App\Models\FromGroupNumber;
use App\Models\Invoice;
use App\Models\Keyword;
use App\Models\KeywordContact;
use App\Models\Label;
use App\Models\Number;
use App\Models\NumberRequest;
use App\Models\Plan;
use App\Models\Report;
use App\Models\SenderId;
use App\Models\TopUpRequest;
use App\Models\Transactions;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Session;

class CustomerController extends Controller
{
    public function index()
    {
        return view('admin.customers.index');
    }

    public function reseller(){

        return view('admin.customers.reseller');
    }
    public function masterReseller(){

        return view('admin.customers.master_reseller');
    }
    public function getAll(Request $request)
    {
        if(isset($request->type) && $request->type=='reseller'){
            $customers = Customer::select(['id','first_name', 'last_name','type', 'email', 'status', 'created_at'])->where('type', 'reseller');
        }elseif(isset($request->type) && $request->type=='master_reseller'){
            $customers = Customer::select(['id','first_name', 'last_name','type', 'email', 'status', 'created_at'])->where('type', 'master_reseller');
        }else{
            $customers = Customer::select(['id','first_name', 'last_name','type', 'email', 'status', 'created_at'])->where('type', 'normal');
        }

        return datatables()->of($customers)
            ->addColumn('profile', function ($q) {

                $name='<h6>'.$q->full_name.'</h6>';
                $email='<h6>'.$q->email.'</h6>';
                return '<div>'.$name.$email.'</div>';
            })
            ->addColumn('plan_details', function ($q) {
                if($q->plan && $q->plan->plan) {
                    $plan=$q->plan->plan;
                    $endDate = '';
                   if ($plan->recurring_type == 'yearly') {
                        $endDate = now()->addYear();
                    } else if ($plan->recurring_type == 'weekly') {
                        $endDate = now()->addWeek();
                    } else if ($plan->recurring_type == 'monthly') {
                        $endDate = now()->addMonth();
                    }
                    $title = '<p class="m-0 p-0">' . trans('customer.plan_name') . ': ' . $plan->title . '</p>';
                    if ($plan->recurring_type == 'custom') {
                        $customDate=json_decode($plan->custom_date);
                        $to=isset($customDate->to)?new Carbon($customDate->to):now();
                        $from=isset($customDate->from)?new Carbon($customDate->from):now()->addMonth(4);
                        $created_at = '<p class="m-0 p-0">' . trans('customer.subscription_on') . ': ' . formatDate($to) . '</p>';
                        $ended_at = '<p class="m-0 p-0">' . trans('customer.ended_at') . ': ' . formatDate($to) . '</p>';
                    }else{
                        $created_at = '<p class="m-0 p-0">' . trans('customer.subscription_on') . ': ' . formatDate($q->created_at) . '</p>';
                        $ended_at = '<p class="m-0 p-0">' . trans('customer.ended_at') . ': ' . formatDate($endDate) . '</p>';
                    }

                    $plan_details='<div>'.$title.$created_at.$ended_at.'</div>';
                }else{
                    $plan_details='';
                }
                return $plan_details;
            })
            ->addColumn('status', function (Customer $q) {
                if($q->status=='Active'){
                    $status= '<strong class="text-white bg-success px-2 py-1 rounded status-font-size"> '.ucfirst($q->status).' </strong>';
                }else{
                    $status= '<strong class="text-white bg-danger px-2 py-1 rounded status-font-size"> '.ucfirst($q->status).' </strong>';
                }
                return $status;
            })
            ->addColumn('unit', function (Customer $q) {
                $wallet= $q->wallet()->first();
                $unit='<h6>'.trans('SMS Credit').': '.$wallet->credit.'</h6>';
                return $unit;
            })
            ->addColumn('is_verified', function (Customer $q) {
                $status='';
                $verification=BecameReseller::where('customer_id', $q->id)->where('status', 'approved')->first();
                if($verification){
                    $status='<span title="Verified" class="badge badge-success mt-3"><i class="fa fa-check mr-1"></i> Verified</span>';
                }else{
                    $status='<span title="Unverified" class="badge badge-danger mt-3"><i class="fa fa-times mr-1"></i>Unverified</span>';
                }

                return $status;
            })
            ->addColumn('action', function (Customer $q) {
                $banbtn = '';
                if($q->status == 'Active'){
                    $banbtn = '
                    <button class="dropdown-item" data-message="Are you sure you want to ban this customer?"
                    data-action='.route('admin.customer.bann').'
                    data-input={"id":'.$q->id.'}
                    data-toggle="modal" data-target="#modal-confirm">Ban Customer</button>
                    ';
                }
                $btn='<div class="btn-group">
                            <button type="button" class="btn btn-success rounded" data-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div class="dropdown-menu" role="menu" style="">

                                <a class="dropdown-item" href="'.route('admin.customers.edit', [$q->id]).'">Edit</a>
                                <a class="dropdown-item addSubstract" data-id="'.$q->id.'" type="button">Add / Substract</a>
                                <a class="dropdown-item" href="'.route('admin.customer.current.plan.edit', [$q->id]).'">Edit SMS Rate</a>
                                <a class="dropdown-item" href="'.route('admin.customers.edit', [$q->id,'assign'=>'number']).'">Assign Number</a>
                                <a class="dropdown-item" href="'.route('admin.customer.assign.senderid').'">Assign SenderID</a>
                                '  . $banbtn . '
                                <button class="dropdown-item" data-message="You will be logged in as customer?"
                                        data-action='.route('admin.customer.login.ass').'
                                        data-input={"id":'.$q->id.'}
                                        data-toggle="modal" data-target="#modal-confirm">Login As</button>
                            </div>
                        </div>';
                return $btn;
            })
            ->rawColumns(['action','unit','status', 'is_verified','profile','plan_details'])
            ->toJson();
    }

    public function getCustomerInfo(Request  $request){

        $customer=Customer::where('id', $request->id)->first();
        if(!$customer){
            return response()->json(['message'=>'Invalid customer']);
        }
        $wallet=$customer->wallet;

        $data=[
            'credit'=>$wallet->credit,
        ];

        return response()->json(['data'=>$data]);
    }

    public function editCustomerPLan(Customer $customer){
        $currPLan=$customer->plan()->first();
        $data['current_plan']=$currPLan;
        return view('admin.customers.edit_plan', $data);
    }

    public function updateCustomerPLan($customer, Request $request){
        $customer=Customer::findOrFail($customer);
        $currPLan=$customer->plan()->first();

        if($request->sms_unit_price){
            $price=$request->sms_unit_price;
        }else{
            $price=0;
        }

        $currPLan->sms_unit_price=$price;
        $currPLan->save();
        cache()->forget('current_plan_'.$customer->id);

       if($customer->type=='reseller'){
            return redirect()->route('admin.reseller')->with('success', trans('admin.message.updated_customer_plan'));
        }else {
            return redirect()->route('admin.customers.index')->with('success', trans('admin.message.updated_customer_plan'));
        }
    }
    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        if (env("APP_DEMO")){
            return redirect()->back()->withErrors(['msg' => trans('admin.app_demo_message')]);
        }
        DB::beginTransaction();

        try {
        $request->validate([
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => 'required|unique:customers',
            'password' => 'required',
            'status' => 'required',
            'type' => 'required|in:normal,reseller,master_reseller',
            'payment_gateway*' => 'required|in:'.implode(',', getAllPaymentGateway()),
        ]);

        $request['email_verified_at']=now();
            if(!get_settings('reseller_status') || get_settings('reseller_status')=='disabled'){
                $request['type']='normal';
            }

        $customer=auth()->user()->customers()->create($request->all());

        $setting= new CustomerSettings();
        $setting->customer_id = $customer->id;
        $setting->name = 'email_notification';
        $setting->value = 'true';
        $setting->save();
//        For Payment Gateway
        $setting= new CustomerSettings();
        $setting->customer_id = $customer->id;
        $setting->name = 'payment_gateway';
        $setting->value = json_encode($request->payment_gateway);
        $setting->save();

        $label = new Label();
        $label->title='new';
        $label->customer_id=$customer->id;
        $label->color='red';
        $label->status='active';
        $label->save();

        $wallet= new Wallet();
        $wallet->customer_id=$customer->id;
        $wallet->credit=0;
        $wallet->status='approved';
        $wallet->save();

        //Assigning plan to customer
        $plan = Plan::first();
            if ($plan->recurring_type == 'weekly') {
                $time = \Illuminate\Support\Carbon::now()->addWeek();
            } else if ($plan->recurring_type == 'monthly') {
                $time = Carbon::now()->addMonth();
            } else if ($plan->recurring_type == 'yearly') {
                $time = Carbon::now()->addYear();
            } else if ($plan->recurring_type == 'custom') {
                $date = json_decode($plan->custom_date);
                $time = isset($date->from) ? new \DateTime($date->from) : '';
            }

            $customer->plan()->create([
                'is_current' => 'yes',
                'status' => 'accepted',
                'price' => $plan->price,
                'expire_date' => $time,
                'plan_id' => $plan->id,
                'sms_sending_limit' => $plan->sms_sending_limit,
                'max_contact' => $plan->max_contact,
                'contact_group_limit' => $plan->contact_group_limit,
                'sms_unit_price' => $plan->sms_unit_price,
                'free_sms_credit' => $plan->free_sms_credit,
                'coverage_ids' => $plan->coverage_ids,
                'api_availability' => $plan->api_availability,
                'sender_id_verification' => $plan->sender_id_verification,
                'unlimited_sms_send' => $plan->unlimited_sms_send,
                'unlimited_contact' => $plan->unlimited_contact,
                'unlimited_contact_group' => $plan->unlimited_contact_group,
                'dlt' => $plan->dlt
            ]);


            $wallet->credit=$plan->free_sms_credit;
            $wallet->save();

            $number = Number::where('is_default', 'yes')->first();
            if ($number) {
                $time = \Carbon\Carbon::now()->addMonths(1);
                if (!$customer->numbers()->where('is_default', 'yes')->first()) {
                    $customer->numbers()->create(['number_id' => $number->id, 'number' => $number->number, 'expire_date' => $time, 'cost' => $number->sell_price, 'is_default' => 'yes']);
                }
            }

        DB::commit();
        return back()->with('success', 'Customer successfully created');
        } catch (\Throwable $ex) {
            DB::rollback();
            return redirect()->back()->withErrors(['fail' => $ex->getMessage()]);
        }
    }

    public function edit(Customer $customer)
    {
        $data['customer'] = $customer;
        $data['availableNumbers'] = auth()->user()->available_numbers;
        
        // Fix: Load all active plans for normal customers (admins should see all plans)
        if($customer->type=='normal'){
            $data['activePlans'] = Plan::where('status', 'active')->where('enable_for', 'customer')->get();
        }else if($customer->type=='reseller' && $customer->added_by=='admin') {
            $data['activePlans'] = Plan::where('enable_for', 'reseller')->where('status', 'active')->where('added_by', 'admin')->get();
        }else if($customer->type=='reseller_customer'){
            $data['activePlans'] = Plan::where('admin_id', $customer->admin_id)->where('status', 'active')->where('enable_for', 'customer')->where('added_by', 'reseller')->get();
        }else{
            // Fallback: show all active customer plans
            $data['activePlans'] = Plan::where('status', 'active')->where('enable_for', 'customer')->get();
        }
        
        $data['sender_Ids'] = SenderId::where('customer_id',$customer->id)->where('status','approved')->get();
        $setting= $customer->settings->where('name', 'payment_gateway')->first();
        $data['payment_gateway']=$setting && isset($setting->value)?json_decode($setting->value):[];

        return view('admin.customers.edit', $data);
    }

    public function update(Customer $customer, Request $request)
    {
        if (env("APP_DEMO")){
            return redirect()->back()->withErrors(['msg' => trans('admin.app_demo_message')]);
        }

        $request->validate([
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => 'required|unique:customers,email,' . $customer->id,
            'status' => 'required',
            'payment_gateway*' => 'required|in:'.implode(',', getAllPaymentGateway()),
        ]);

        //Check for password availability
        if (!$request->password) unset($request['password']);

        //update the model
        $customer->update($request->all());

        //        For Payment Gateway
        $setting= $customer->settings->where('name', 'payment_gateway')->first();
        if($setting) {
            $setting=$setting;
        }else{
            $setting= new CustomerSettings();
            $setting->name= 'payment_gateway';
            $setting->customer_id= $customer->id;
        }

            $setting->value = json_encode($request->payment_gateway);
            $setting->save();
        return back()->with('success', 'Customer successfully updated');
    }

    public function assignNumber(Request $request)
    {
        $this->validate($request, [
            'id' => 'required',
            'customer_id' => 'required|exists:customers,id',
        ]);

        $customer = auth()->user()->customers()->where('id', $request->customer_id)->first();
        if (!$customer) return back()->with('fail', 'Customer not found');

        $number = Number::find($request->id);
        if (!$number) return back()->with('fail', 'Number not found');

        $isAssigned = $customer->numbers()->where('number_id', $number->id)->first();
        if ($isAssigned) return back()->with('fail', 'Number already assigned to this customer');

        $time=null;
        if($number->selling_price<=0){
            $time = Carbon::now()->addMonths(1);
        }


        $numb=$customer->numbers()->create(['number_id' => $number->id,'dynamic_gateway_id'=>$number->dynamic_gateway_id,'number' => $number->number,
            'expire_date' => $time, 'cost' => $number->sell_price,'sms_capability'=>$number->sms_capability,'mms_capability'=>$number->mms_capability,
            'voice_capability'=>$number->voice_capability,'whatsapp_capability'=>$number->whatsapp_capability]);


        return back()->with('success', 'Number successfully added to the customer');
    }

    public function removeNumber(Request $request)
    {
        $this->validate($request, [
            'id' => 'required',
            'customer_id' => 'required|exists:customers,id',
        ]);

        $customer = auth()->user()->customers()->where('id', $request->customer_id)->first();
        if (!$customer) return back()->with('fail', 'Customer not found');

        $number = Number::find($request->id);
        if (!$number) return back()->with('fail', 'Number not found');

        $isAssigned = $customer->numbers()->where('number_id', $number->id)->first();
        if (!$isAssigned) return back()->with('fail', 'Number haven\'t assigned to this customer');

        $numberRequest=NumberRequest::where('customer_id', $customer->id)->where('number_id', $isAssigned->id)->first();

        if($numberRequest){
            $numberRequest->delete();
        }
        $keyword=Keyword::where('customer_number_id',$isAssigned->id)->first();
        if($keyword){
            KeywordContact::where('keyword_id',$keyword->id)->delete();
            Keyword::where('customer_number_id',$isAssigned->id)->delete();
        }
        FromGroupNumber::where('number',$number->number)->delete();

        $isAssigned->delete();

        return back()->with('success', 'Number successfully removed from the customer');
    }

    public function changePlan(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'id' => 'required',
                'customer_id' => 'required',
            ]);

            $customer = auth()->user()->customers()->where('id', $request->customer_id)->first();
            if (!$customer) return back()->with('fail', 'Customer not found');

            $plan = Plan::find($request->id);
            if (!$plan) return back()->with('fail', 'Plan not found');

            $pre_plan = $customer->plan;
            if ($pre_plan) {
                $isAssigned = $pre_plan->plan_id == $plan->id;
                if ($isAssigned) return back()->with('fail', 'This Plan is already assigned to this customer');
            }

            if (isset($request->from)) {

                if ($request->from == 'request' && $request->billing_id && in_array($request->status, ['accepted', 'rejected'])) {
                    $billingRequest = BillingRequest::find($request->billing_id);
                    if (!$billingRequest)
                        return back()->with('fail', 'Billing request not found');

                    if($request->status=='accepted') {
                        $transactions = Transactions::where('ref_id', $billingRequest->id)->where('type', 'plan')->first();
                        if ($transactions) {
                            $transactions->status = 'paid';
                            $transactions->save();
                        }

                        if($plan && $plan->enable_for=='reseller' && $customer->type=='normal'){
                            $customer->type='reseller';
                            $customer->save();
                        }
                    }

                    $billingRequest->status = $request->status;
                    $billingRequest->save();


                    if ($billingRequest->invoice_id) {
                        $invoice = Invoice::find($billingRequest->invoice_id);
                        if ($invoice) {
                            if ($request->status == 'accepted') {
                                $invoice->payment_status = 'approved';
                            } else {
                                $invoice->payment_status = 'rejected';
                            }
                            $invoice->save();
                        }
                    }
                    DB::commit();

                    if ($request->status == 'rejected')
                        return back()->with('success', 'Status successfully cancelled for the customer');

                } else
                    return back()->with('fail', 'Invalid data for billing request');
            }

            $emailTemplate = get_email_template('plan_accepted');
            if ($request->status == 'accepted' && $emailTemplate) {
                $regTemp = str_replace('{customer_name}', $customer->first_name . ' ' . $customer->last_name, $emailTemplate->body);
                SendMail::dispatch($customer->email, $emailTemplate->subject, $regTemp);
            }

            //delete previous plan
            //TODO: suggestion: might need to change plan status in future without deleting plan
            if ($pre_plan) {
                $customer->plan()->update(['is_current' => 'no']);
            }
            if ($plan->recurring_type == 'weekly') {
                $time = \Illuminate\Support\Carbon::now()->addWeek();
            } else if ($plan->recurring_type == 'monthly') {
                $time = Carbon::now()->addMonth();
            } else if ($plan->recurring_type == 'yearly') {
                $time = Carbon::now()->addYear();
            } else if ($plan->recurring_type == 'custom') {
                $date = json_decode($plan->custom_date);
                $time = isset($date->from) ? new \DateTime($date->from) : '';
            }

            $customer->plan()->create([
                'is_current' => 'yes',
                'status' => 'accepted',
                'price' => $plan->price,
                'expire_date' => $time,
                'plan_id' => $plan->id,
                'sms_sending_limit' => $plan->sms_sending_limit,
                'max_contact' => $plan->max_contact,
                'contact_group_limit' => $plan->contact_group_limit,
                'sms_unit_price' => $plan->sms_unit_price,
                'free_sms_credit' => $plan->free_sms_credit,
                'country' => $plan->country,
                'coverage_ids' => $plan->coverage_ids,
                'api_availability' => $plan->api_availability,
                'sender_id_verification' => $plan->sender_id_verification,
                'unlimited_sms_send' => $plan->unlimited_sms_send,
                'unlimited_contact' => $plan->unlimited_contact,
                'unlimited_contact_group' => $plan->unlimited_contact_group,
                'dlt' => $plan->dlt
            ]);


            cache()->forget('current_plan_' . $customer->id);


            $wallet = $customer->wallet()->first();
            if ($customer->added_by == 'admin') {
                if ($plan->free_sms_credit > 0) {
                    $wallet->credit = $wallet->credit + $plan->free_sms_credit;
                    $wallet->save();
                    //Report
                    $report = new Report();
                    $report->customer_id = $customer->id;
                    $report->ref_id = $plan->id;
                    $report->type = 'topup';
                    $report->sub_type = 'topup';
                    $report->amount = '+' . $plan->free_sms_credit;
                    $report->save();
                }


            } else {
                $seller = Customer::where('id', $customer->admin_id)->where('type', $customer->added_by)->first();
                if (!$seller) {
                    throw new \Exception('Seller not available');
                }
                $sellerWallet = $seller->wallet()->first();

                if ($plan->free_sms_credit > 0) {
                    if ($sellerWallet->credit > $plan->free_sms_credit) {
                        $wallet->credit = $wallet->credit + $plan->free_sms_credit;
                        $wallet->save();

                        $sellerWallet->credit = $sellerWallet->credit - $plan->free_sms_credit;
                        $sellerWallet->save();
                    } else {
                        $topUpReq = new TopUpRequest();
                        $topUpReq->credit = $plan->free_sms_credit;
                        $topUpReq->credit_type = 'non_masking';
                        $topUpReq->customer_id = $customer->id;
                        $topUpReq->admin_id = $customer->admin_id;
                        $topUpReq->payment_status = 'unpaid';
                        $topUpReq->customer_type = $customer->type;
                        $topUpReq->transaction_id = $request->transaction_id;
                        $topUpReq->save();
                    }
                }
            }

            cache()->forget('wallet_' . $customer->id);

            //Transaction Report
            $transaction= new Transactions();
            $transaction->added_by=$customer->type;
            $transaction->customer_id=$customer->id;
            $transaction->type='plan';
            $transaction->amount=$plan->price;
            $transaction->status='paid';
            $transaction->ref_id=$plan->id;
            $transaction->transaction_id=Str::random(12);
            $transaction->save();

            DB::commit();
            return back()->with('success', 'Plan successfully updated for the customer');
        } catch (\Exception $ex) {
            DB::rollBack();
            return  redirect()->back()->withErrors(['failed'=>$ex->getMessage()]);
        }
    }

    public function subtract(Request $request){

        DB::beginTransaction();

        try{
            $customer = Customer::where('id', $request->customer_id)->firstOrFail();

            $current_plan=$customer->plan;

            $unit_price=$current_plan->sms_unit_price?$current_plan->sms_unit_price:0;

            $wallet = $customer->wallet;

            if(isset($request->select_type) && $request->select_type=='add'){
                if(isset($request->credit) && $request->credit > 0){
                    $wallet->credit = $wallet->credit + $request->credit;
                    $wallet->save();

                }
                cache()->forget('wallet_'.$customer->id);

                //Transaction Report
                $transaction= new Transactions();
                $transaction->added_by=$customer->type;
                $transaction->customer_id=$customer->id;
                $transaction->type='top_up';
                $transaction->amount=$request->credit * $unit_price;
                $transaction->status='paid';
                $transaction->transaction_id=Str::random(12);
                $transaction->save();


                DB::commit();
                return redirect()->back()->with('success', 'Credit Successfully Added');
            }


            if(isset($request->select_type) && $request->select_type=='subtract'){
                if(isset($request->pre_credit) && $request->pre_credit > 0 && $wallet->credit >= $request->pre_credit){
                    $wallet->credit = $wallet->credit - $request->pre_credit;
                    $wallet->save();

                    $transaction= new Transactions();
                    $transaction->added_by=$customer->type;
                    $transaction->customer_id=$customer->id;
                    $transaction->type='subtract';
                    $transaction->amount=$request->pre_credit * $unit_price;
                    $transaction->status='paid';
                    $transaction->ref_id=$wallet->id;
                    $transaction->transaction_id=Str::random(12);
                    $transaction->save();

                }
                cache()->forget('wallet_'.$customer->id);
                DB::commit();
                return redirect()->back()->with('success', 'Credit Successfully Subtracted');
            }

        }catch(\Exception $ex){
            DB::rollBack();
            return redirect()->back()->withErrors(['failed'=>$ex->getMessage()]);
        }
    }

    public function assignSenderId()
    {

        $data['availableSMSGateway']=DynamicGateway::where('status', 'active')->orderByDesc('created_at')->get();
        $data['customers'] = Customer::where('status', 'active')->get();

        return view('admin.customers.assign_senderid', $data);
    }

    public function saveAssignSenderId(Request  $request){
        $request->validate([
            'sender_id' => 'required|unique:sender_ids,sender_id',
        ]);
        $customer= Customer::where('id', $request->customer_id)->firstOrFail();

        $request['status']='approved';
        $request['is_paid']='yes';
        $request['is_dlt']='no';
        $request['dynamic_gateway_id']=$request->dynamic_gateway_id;
        
        // Set default expire date if not provided (like Sam's setup)
        if (!$request->expire_date) {
            $request['expire_date'] = now()->addYear();
        }

        $customer->sender_ids()->create($request->only('sender_id', 'dynamic_gateway_id','expire_date', 'from', 'status','is_paid','is_dlt'));

        return redirect()->back()->with('success', 'SenderID Successfully Assigned - Customer can now create SMS campaigns');
    }

    public function loginAs(Request $request){
        if(!$request->id) abort(404);
        $customer= Customer::where('id', $request->id)->firstOrFail();
        if($customer->status === 'Inactive'){
         return back()->with('fail', 'Customer has been ban');
        }
        session(['customer_session_'.$request->id => $request->id]);
        auth('customer')->loginUsingId($request->id);
        return redirect()->route('customer.dashboard')->with('success',trans('You are now logged as customer'));
    }
    public function bann(Request $request){
        if(!$request->id) abort(404);
        $customer= Customer::where('id', $request->id)->firstOrFail();
        $customer->status = 'inactive';
        $customer->update();
        return redirect()->back()->with('success',trans('Customer Successfully Ban'));
    }


}
