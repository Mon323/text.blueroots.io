<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class RemoveInfobipAndConfigureInfobipCustom extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::beginTransaction();

        try {
            // First, check if there are any numbers or sender IDs using the regular Infobip gateway
            $infobipGateway = DB::table('dynamic_gateways')->where('name', 'Infobip')->first();
            
            if ($infobipGateway) {
                // Check for dependencies
                $numbersUsing = DB::table('numbers')->where('dynamic_gateway_id', $infobipGateway->id)->count();
                $senderIdsUsing = DB::table('sender_ids')->where('dynamic_gateway_id', $infobipGateway->id)->count();
                
                // If there are dependencies, we need to handle them
                if ($numbersUsing > 0 || $senderIdsUsing > 0) {
                    // Find or create Infobip Custom gateway
                    $infobipCustomGateway = DB::table('dynamic_gateways')->where('name', 'Infobip Custom')->first();
                    
                    if (!$infobipCustomGateway) {
                        // Create Infobip Custom gateway if it doesn't exist
                        $infobipCustomId = DB::table('dynamic_gateways')->insertGetId([
                            'admin_id' => $infobipGateway->admin_id ?? 1,
                            'name' => 'Infobip Custom',
                            'weblink' => $infobipGateway->weblink ?? json_encode(['method' => 'POST', 'url' => 'https://api.infobip.com/sms/2/text/advanced']),
                            'message_key' => $infobipGateway->message_key ?? 'text',
                            'to_mobile_key' => $infobipGateway->to_mobile_key ?? 'to',
                            'from_mobile_key' => $infobipGateway->from_mobile_key ?? 'from',
                            'mms_mobile_key' => $infobipGateway->mms_mobile_key,
                            'voice_sms_lang_key' => $infobipGateway->voice_sms_lang_key,
                            'voice_sms_voice_key' => $infobipGateway->voice_sms_voice_key,
                            'headers' => $infobipGateway->headers ?? json_encode(['Authorization' => 'App {api_key}', 'Content-Type' => 'application/json']),
                            'inputs' => $infobipGateway->inputs,
                            'others' => $infobipGateway->others ?? json_encode([]),
                            'daily_limit' => $infobipGateway->daily_limit,
                            'monthly_limit' => $infobipGateway->monthly_limit,
                            'minute_limit' => $infobipGateway->minute_limit,
                            'send_limit' => $infobipGateway->send_limit,
                            'start_time' => $infobipGateway->start_time,
                            'end_time' => $infobipGateway->end_time,
                            'offdays' => $infobipGateway->offdays ?? json_encode([]),
                            'status' => $infobipGateway->status ?? 'active',
                            'updated_from_gateway_prefill' => 'true',
                            'prefixes' => json_encode([]), // Empty array for specific prefixes
                            'global_prefix' => true, // Set as global gateway
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $infobipCustomId = $infobipCustomGateway->id;
                        
                        // Update existing Infobip Custom to be global
                        DB::table('dynamic_gateways')
                            ->where('id', $infobipCustomId)
                            ->update([
                                'global_prefix' => true,
                                'prefixes' => json_encode([]),
                                'updated_at' => now(),
                            ]);
                    }
                    
                    // Transfer numbers to Infobip Custom
                    if ($numbersUsing > 0) {
                        DB::table('numbers')
                            ->where('dynamic_gateway_id', $infobipGateway->id)
                            ->update(['dynamic_gateway_id' => $infobipCustomId]);
                    }
                    
                    // Transfer sender IDs to Infobip Custom
                    if ($senderIdsUsing > 0) {
                        DB::table('sender_ids')
                            ->where('dynamic_gateway_id', $infobipGateway->id)
                            ->update(['dynamic_gateway_id' => $infobipCustomId]);
                    }
                }
                
                // Now delete the regular Infobip gateway
                DB::table('dynamic_gateways')->where('id', $infobipGateway->id)->delete();
            } else {
                // If no regular Infobip gateway exists, just ensure Infobip Custom is global
                $infobipCustomGateway = DB::table('dynamic_gateways')->where('name', 'Infobip Custom')->first();
                
                if ($infobipCustomGateway) {
                    DB::table('dynamic_gateways')
                        ->where('id', $infobipCustomGateway->id)
                        ->update([
                            'global_prefix' => true,
                            'prefixes' => json_encode([]),
                            'updated_at' => now(),
                        ]);
                }
            }
            
            // Remove regular Infobip from gateway prefills if it exists
            DB::table('gateway_prefills')->where('name', 'Infobip')->delete();
            
            DB::commit();
            
        } catch (\Exception $e) {
            DB::rollback();
            throw $e;
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::beginTransaction();

        try {
            // Re-add regular Infobip to gateway prefills
            DB::table('gateway_prefills')->insert([
                'name' => 'Infobip',
                'description' => 'Infobip SMS Gateway',
                'weblink' => json_encode([
                    'method' => 'POST',
                    'url' => 'https://api.infobip.com/sms/2/text/advanced'
                ]),
                'message_key' => 'text',
                'to_mobile_key' => 'to',
                'from_mobile_key' => 'from',
                'headers' => json_encode([
                    'Authorization' => 'App {api_key}',
                    'Content-Type' => 'application/json'
                ]),
                'others' => json_encode([]),
                'inputs' => json_encode(['api_key']),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // Reset Infobip Custom to not be global (optional, you might want to keep it global)
            DB::table('dynamic_gateways')
                ->where('name', 'Infobip Custom')
                ->update([
                    'global_prefix' => false,
                    'updated_at' => now(),
                ]);
                
            DB::commit();
            
        } catch (\Exception $e) {
            DB::rollback();
            throw $e;
        }
    }
}