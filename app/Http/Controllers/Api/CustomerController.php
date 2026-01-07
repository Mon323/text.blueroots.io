<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthorizationToken;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function checkBalance(Request $request){
        $authorizationToken= AuthorizationToken::where('access_token', $request->api_key)->first();
        if(!$authorizationToken){
            return response()->json(['response'=>'1003']);
        }

        $customer=Customer::where('id', $authorizationToken->customer_id)->first();
        if(!$customer){
            return response()->json(['response'=>'1001'], 404);
        }


        $wallet=$customer->wallet()->first();

        $data=[
          'credit'=>$wallet->credit,
        ];

        return response()->json(['data'=>$data], 200);
    }
}
