<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddInfobipCustomToGatewayPrefills extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add Infobip Custom as a separate gateway prefill
        DB::table('gateway_prefills')->insert([
            'name' => 'Infobip Custom',
            'description' => 'Infobip Custom SMS Gateway with prefix support',
            'weblink' => json_encode([
                'method' => 'POST',
                'url' => '{infobip_url}/sms/2/text/advanced'
            ]),
            'message_key' => 'text',
            'to_mobile_key' => 'to',
            'from_mobile_key' => 'from',
            'mms_mobile_key' => null,
            'headers' => json_encode([
                'Authorization' => 'App {infobip_api_key}',
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ]),
            'others' => json_encode([]),
            'inputs' => json_encode(['infobip_url', 'infobip_api_key']),
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('gateway_prefills')->where('name', 'Infobip Custom')->delete();
    }
}