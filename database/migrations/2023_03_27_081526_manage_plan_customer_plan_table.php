<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ManagePlanCustomerPlanTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //Drop Previous Column
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('masking');
            $table->dropColumn('non_masking');
            $table->dropColumn('masking_rate');
            $table->dropColumn('non_masking_rate');
            $table->dropColumn('module');
            $table->dropColumn('non_masking_credit');
            $table->dropColumn('whatsapp_credit');
            $table->dropColumn('whatsapp_rate');
            $table->dropColumn('whatsapp_status');
            $table->dropColumn('masking_credit');
            $table->dropColumn('credit_amount');
        });

        Schema::table('customer_plans', function (Blueprint $table) {
            $table->dropColumn('masking_rate');
            $table->dropColumn('non_masking_rate');
            $table->dropColumn('whatsapp_rate');
            $table->dropColumn('module');
        });

        DB::statement("ALTER TABLE plans CHANGE COLUMN plan_type plan_type ENUM('reseller','normal', 'master_reseller', 'reseller_customer') NOT NULL DEFAULT 'normal'");
//End

        //Add New Column In Plan
        Schema::table('plans', function (Blueprint $table) {
            $table->string('coverage_ids');
            $table->string('short_description')->nullable();
            $table->integer('max_contact')->default(0);
            $table->string('sms_unit_price')->default(0);
            $table->string('free_sms_credit')->default(0);
            $table->integer('sms_sending_limit')->default(0);
            $table->integer('contact_group_limit')->default(0);
            $table->enum('enable_for',['reseller','customer'])->default('customer');
            $table->enum('set_as_popular',['yes','no'])->default('no');
            $table->enum('api_availability',['yes','no'])->default('no');
            $table->enum('unlimited_sms_send',['yes','no'])->default('no');
            $table->enum('unlimited_contact',['yes','no'])->default('no');
            $table->enum('unlimited_contact_group',['yes','no'])->default('no');
            $table->enum('sender_id_verification',['yes','no'])->default('no');
        });

        Schema::table('customer_plans', function (Blueprint $table) {
            $table->string('coverage_ids');
            $table->integer('max_contact')->default(0);
            $table->string('sms_unit_price')->default(0);
            $table->string('free_sms_credit')->default(0);
            $table->integer('sms_sending_limit')->default(0);
            $table->integer('contact_group_limit')->default(0);
            $table->enum('unlimited_sms_send',['yes','no'])->default('no');
            $table->enum('unlimited_contact',['yes','no'])->default('no');
            $table->enum('unlimited_contact_group',['yes','no'])->default('no');

            $table->enum('api_availability',['yes','no'])->default('no');
            $table->enum('sender_id_verification',['yes','no'])->default('no');
        });
        //End

//        Manage Customer Wallet
        Schema::table('wallets', function (Blueprint $table) {
            //Drop Previous
            $table->dropColumn('masking_credit');
            $table->dropColumn('non_masking_credit');
            $table->dropColumn('whatsapp_credit');

            //Add New Column
            $table->integer('credit')->default(0);
        });


//        Manage Top-Up Request
        Schema::table('top_up_requests', function (Blueprint $table) {
            //Drop Previous
            $table->dropColumn('credit_type');
        });


//        Added Column In FromGroup
        Schema::table('from_groups', function (Blueprint $table) {
            //Drop Previous
            $table->enum('type',['sender_id','mms','whatsapp','voice','number'])->default('number');
        });

        Schema::table('numbers', function (Blueprint $table) {
            $table->enum('sms_capability',['yes','no'])->default('yes');
            $table->enum('mms_capability',['yes','no'])->default('no');
            $table->enum('voice_capability',['yes','no'])->default('no');
            $table->enum('whatsapp_capability',['yes','no'])->default('no');
            $table->integer('dynamic_gateway_id');
            $table->dropColumn('from');
        });

        Schema::table('customer_numbers', function (Blueprint $table) {
            $table->enum('sms_capability',['yes','no'])->default('yes');
            $table->enum('mms_capability',['yes','no'])->default('no');
            $table->enum('voice_capability',['yes','no'])->default('no');
            $table->enum('whatsapp_capability',['yes','no'])->default('no');
            $table->integer('dynamic_gateway_id');
        });

        Schema::table('sender_ids', function (Blueprint $table) {
            $table->dropColumn('from');
            $table->integer('dynamic_gateway_id');
        });

        Schema::table('whats_app_numbers', function (Blueprint $table) {
            $table->dropColumn('from');
            $table->integer('dynamic_gateway_id');
        });

        Schema::table('customer_whats_app_numbers', function (Blueprint $table) {
            $table->integer('dynamic_gateway_id');
        });

        Schema::table('sms_queues', function (Blueprint $table) {
            $table->integer('dynamic_gateway_id');
            $table->dropColumn('from_type');;
        });

        Schema::table('sms_queues', function (Blueprint $table) {
            $table->string('from_type')->nullable();
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->string('from_type')->nullable();
        });


        Schema::table('messages', function (Blueprint $table) {
            $table->string('sender_type')->nullable();
            $table->text('voice_obj')->nullable();
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->enum('is_dynamic',['yes','no'])->default('no');
        });


    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
//        Reverse Previous Column
        Schema::table('plans', function (Blueprint $table) {
            $table->enum('masking',['yes','no'])->default('no');
            $table->enum('non_masking',['yes','no'])->default('yes');
            $table->enum('whatsapp_status',['yes','no'])->default('yes');
            $table->string('masking_rate')->default('0');
            $table->string('non_masking_rate')->default('0');
            $table->longText('module')->nullable();
            $table->integer('non_masking_credit')->default(0);
            $table->integer('masking_credit')->default(0);
            $table->integer('whatsapp_credit')->default(0);
            $table->integer('whatsapp_rate')->default(0);
            $table->string('credit_amount')->default(0);
        });

        Schema::table('customer_plans', function (Blueprint $table) {
            $table->string('masking_rate')->default('0');
            $table->string('non_masking_rate')->default('0');
            $table->string('whatsapp_rate')->default('0');
            $table->longText('module')->nullable();
        });

        DB::statement("ALTER TABLE plans CHANGE COLUMN plan_type plan_type ENUM('reseller','normal', 'master_reseller', 'reseller_customer', 'master_reseller_customer') NOT NULL DEFAULT 'normal'");
//End

//        Drop New Column
        Schema::table('plans', function (Blueprint $table) {

            $table->dropColumn('max_contact');
            $table->dropColumn('coverage_ids');
            $table->dropColumn('enable_for');
            $table->dropColumn('set_as_popular');
            $table->dropColumn('sms_unit_price');
            $table->dropColumn('free_sms_credit');
            $table->dropColumn('api_availability');
            $table->dropColumn('sms_sending_limit');
            $table->dropColumn('short_description');
            $table->dropColumn('contact_group_limit');
            $table->dropColumn('sender_id_verification');
            $table->dropColumn('unlimited_sms_send');
            $table->dropColumn('unlimited_contact');
            $table->dropColumn('unlimited_contact_group');
        });

        Schema::table('customer_plans', function (Blueprint $table) {
            $table->dropColumn('coverage_ids');
            $table->dropColumn('max_contact');
            $table->dropColumn('receive_mms');
            $table->dropColumn('sms_unit_price');
            $table->dropColumn('free_sms_credit');
            $table->dropColumn('api_availability');
            $table->dropColumn('sms_sending_limit');
            $table->dropColumn('contact_group_limit');
            $table->dropColumn('sender_id_verification');
            $table->dropColumn('unlimited_sms_send');
            $table->dropColumn('unlimited_contact');
            $table->dropColumn('unlimited_contact_group');
        });
    //End

        //        Manage Customer Wallet
        Schema::table('wallets', function (Blueprint $table) {
            //Drop Previous
            $table->integer('masking_credit')->default(0);
            $table->integer('non_masking_credit')->default(0);
            $table->integer('whatsapp_credit')->default(0);

            //Add New Column
            $table->dropColumn('credit');
        });

        //        Manage Top-Up Request
        Schema::table('top_up_requests', function (Blueprint $table) {
            //Drop Previous
            $table->enum('credit_type',['masking','non_masking','whatsapp'])->default('masking');
        });

//        Added Column In FromGroup
        Schema::table('from_groups', function (Blueprint $table) {
            //Drop Previous
            $table->dropColumn('type');
        });

        Schema::table('numbers', function (Blueprint $table) {
            $table->dropColumn('sms_capability');
            $table->dropColumn('mms_capability');
            $table->dropColumn('voice_capability');
            $table->dropColumn('whatsapp_capability');
            $table->dropColumn('dynamic_gateway_id');
            $table->string('from');
        });

        Schema::table('customer_numbers', function (Blueprint $table) {
            $table->dropColumn('sms_capability');
            $table->dropColumn('mms_capability');
            $table->dropColumn('voice_capability');
            $table->dropColumn('whatsapp_capability');
            $table->dropColumn('dynamic_gateway_id');
        });

        Schema::table('sender_ids', function (Blueprint $table) {
            $table->dropColumn('dynamic_gateway_id');
            $table->string('from');
        });

        Schema::table('whats_app_numbers', function (Blueprint $table) {
            $table->dropColumn('dynamic_gateway_id');
            $table->string('from');
        });

        Schema::table('customer_whats_app_numbers', function (Blueprint $table) {
            $table->integer('dynamic_gateway_id');
        });

        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropColumn('dynamic_gateway_id');
            $table->dropColumn('from_type');
        });

        Schema::table('sms_queues', function (Blueprint $table) {
            $table->enum('from_type',['sender_id','number','whatsapp']);
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropColumn('from_type');
        });
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('sender_type');
            $table->dropColumn('voice_obj');
        });
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('is_dynamic');
        });

    }
}
