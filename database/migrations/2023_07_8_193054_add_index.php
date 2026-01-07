<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndex extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::table('contacts', function (Blueprint $table) {
            $table->index('number');
        });
        Schema::table('message_logs', function (Blueprint $table) {
            $table->index('queue_id');
            $table->index('message_id');
            $table->index('from');
            $table->index('to');
            $table->index('type');
            $table->index('status');
        });
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->index('delivered_at');
            $table->index('schedule_completed');
            $table->index('schedule_datetime');
            $table->index('dynamic_gateway_id');
            $table->index('status');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('message_log_id');
            $table->index('type');
        });
        Schema::table('reports', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('ref_id');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex(['number']);
        });
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropIndex(['queue_id']);
            $table->dropIndex(['message_id']);
            $table->dropIndex(['from']);
            $table->dropIndex(['to']);
            $table->dropIndex(['type']);
            $table->dropIndex(['status']);
        });
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropIndex(['delivered_at']);
            $table->dropIndex(['schedule_completed']);
            $table->dropIndex(['schedule_datetime']);
            $table->dropIndex(['dynamic_gateway_id']);
            $table->dropIndex(['status']);
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['message_log_id']);
            $table->dropIndex(['type']);
        });
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['ref_id']);
            $table->dropIndex(['type']);
        });
    }
}
