<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('message_logs', function (Blueprint $table) {
            $table->integer('staff_id')->nullable();
        });
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->integer('staff_id')->nullable();
        });
        Schema::table('campaigns', function (Blueprint $table) {
            $table->integer('staff_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropColumn('staff_id');
        });
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropColumn('staff_id');
        });
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('staff_id');
        });
    }
};
