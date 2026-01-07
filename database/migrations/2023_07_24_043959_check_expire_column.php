<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CheckExpireColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('customer_plans', function (Blueprint $table) {
            $table->enum('expiry_notified',['yes','no'])->default('no');
            $table->enum('status',['pending','accepted', 'rejected'])->default('pending');
        });

        Schema::table('keywords', function (Blueprint $table) {
            $table->string('group_id')->nullable();
            $table->dropColumn('optout_message');
        });

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('customer_plans', function (Blueprint $table) {
            $table->dropColumn('expiry_notified');
            $table->dropColumn('status');
        });

        Schema::table('keywords', function (Blueprint $table) {
            $table->dropColumn('group_id');
            $table->text('optout_message')->nullable();
        });
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
    }
}
