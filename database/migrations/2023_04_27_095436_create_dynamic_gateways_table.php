<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDynamicGatewaysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('dynamic_gateways', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('admin_id');
            $table->unsignedInteger('gateway_prefill_id')->nullable();
            $table->string('name');
            $table->string('weblink');
            $table->string('message_key');
            $table->string('to_mobile_key');
            $table->string('from_mobile_key');
            $table->string('mms_mobile_key')->nullable();
            $table->string('voice_sms_lang_key')->nullable();
            $table->string('voice_sms_voice_key')->nullable();
            $table->text('headers')->nullable();
            $table->text('inputs')->nullable();
            $table->text('others')->nullable();
            $table->string('daily_limit')->nullable();
            $table->string('monthly_limit')->nullable();
            $table->string('minute_limit')->nullable();
            $table->string('send_limit')->nullable();
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->longText('offdays')->nullable();
            $table->enum('status',['active','inactive'])->default('active');
            $table->enum('updated_from_gateway_prefill',['true','false'])->default('true');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dynamic_gateways');
    }
}
