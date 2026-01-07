<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeStatusInSmsQueue extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE sms_queues CHANGE COLUMN status status ENUM('running', 'paused', 'failed') NOT NULL DEFAULT 'running'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE sms_queues CHANGE COLUMN status status ENUM('running', 'paused') NOT NULL DEFAULT 'running'");
    }
}
