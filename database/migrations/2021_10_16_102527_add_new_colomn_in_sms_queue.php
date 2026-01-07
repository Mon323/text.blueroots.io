<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNewColomnInSmsQueue extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->unsignedInteger('campaign_id')->nullable();
            $table->enum('status',['running','paused'])->default('running');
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
            $table->dropColumn('campaign_id');
            $table->dropColumn('status');
        });
    }
}
