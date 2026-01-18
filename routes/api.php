<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/contact/details', ['uses' => 'Api\ContactController@numberDetails', 'as' => 'contact.details']);

Route::group(['middleware' => ['auth:sanctum']], function () {
    Route::get('/inbox/list', ['uses' => 'Api\MessageController@inbox', 'as' => 'inbox.list']);
    Route::get('/sent/list', ['uses' => 'Api\MessageController@sent', 'as' => 'sent.list']);

//    group list
    Route::get('/group/list', ['uses' => 'Api\GroupController@index', 'as' => 'group.list']);
    Route::get('/group/contact/list', ['uses' => 'Api\GroupController@groupContact', 'as' => 'group.contact.list']);

    //Check Balance
});
Route::get('/check/balance', ['uses' => 'Api\CustomerController@checkBalance', 'as' => 'check.balance']);


//    Sender Ids
Route::get('/sender-id', ['uses' => 'Api\ComposeController@getSenderIds', 'as' => 'sender.id']);
//    Customer Number
Route::get('/customer/number', ['uses' => 'Api\CustomerNumberController@index', 'as' => 'customer.number']);

//Contact List
Route::get('/contacts', ['uses' => 'Api\ContactController@contactList', 'as' => 'customer.contacts']);

//    SMS Template
Route::get('/sms/template', ['uses' => 'Api\SMSTemplateController@index', 'as' => 'sms.template']);
Route::get('/sms/template/details', ['uses' => 'Api\SMSTemplateController@details', 'as' => 'sms.template.details']);
//Campaign
Route::get('/campaign/list', ['uses' => 'Api\CampaignController@index', 'as' => 'campaign.list']);
Route::get('/campaigns', ['uses' => 'Api\CampaignController@index', 'as' => 'api.campaigns.index']); // V2.3 API route for tests
Route::any('/campaign/store', ['uses' => 'Api\CampaignController@store', 'as' => 'campaign.store']);
Route::get('/campaign/statistic/{id}', ['uses' => 'Api\CampaignController@statistic', 'as' => 'campaign.statistic']);

//    Compose
Route::any('/sent/compose', ['uses' => 'Api\ComposeController@sentCompose', 'as' => 'sent.compose']);




//For OTP Message
Route::get('/otp/message', ['uses' => 'Api\OtpController@sendOtp', 'as' => 'otp.message']);

// Move InfoBip Webhooks OUTSIDE the api middleware group to bypass rate limiting
// These routes will be available at /api/webhooks/* but without rate limiting

// E2E Test Status (public endpoint for monitoring)
Route::get('/test-status', ['uses' => 'Api\TestStatusController@status', 'as' => 'api.test.status']);
Route::get('/test-history', ['uses' => 'Api\TestStatusController@history', 'as' => 'api.test.history']);

