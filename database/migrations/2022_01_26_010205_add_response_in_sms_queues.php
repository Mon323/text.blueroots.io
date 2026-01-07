<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddResponseInSmsQueues extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->string('response_code')->nullable();
            $table->string('response_id')->nullable();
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
            $table->dropColumn('response_code');
            $table->dropColumn('response_id');
        });
    }
}
