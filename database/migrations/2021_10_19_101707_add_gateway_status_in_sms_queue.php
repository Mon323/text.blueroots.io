<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGatewayStatusInSmsQueue extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->string('sms_gateway_status')->nullable();
            $table->string('sms_gateway_message_id')->nullable();
            $table->string('sms_gateway_campaign_id')->nullable();
            $table->longText('sms_gateway_value')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropColumn('sms_gateway_status');
            $table->dropColumn('sms_gateway_message_id');
            $table->dropColumn('sms_gateway_campaign_id');
            $table->dropColumn('sms_gateway_value');
        });
    }
}
