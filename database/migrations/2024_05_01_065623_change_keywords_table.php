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
            $table->integer('contact_id')->nullable();
        });
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->integer('contact_id')->nullable();
        });
        Schema::table('responder_details', function (Blueprint $table) {
            $table->integer('style')->nullable();
        });


        Schema::table('keywords', function (Blueprint $table) {
            $table->integer('customer_number_id')->nullable()->change();
            $table->string('customer_phone')->nullable()->change();
            $table->string('group_id')->nullable()->change();
        });

        DB::statement("ALTER TABLE keywords MODIFY COLUMN type ENUM('opt_in', 'opt_out') NULL");
    }

    /**
     * Reverse the migrations.
     */

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropColumn('contact_id');
        });
        Schema::table('sms_queues', function (Blueprint $table) {
            $table->dropColumn('contact_id');
        });


        Schema::table('keywords', function (Blueprint $table) {
            $table->integer('customer_number_id')->nullable(false)->change();
            $table->string('customer_phone')->nullable(false)->change();
            $table->string('group_id')->nullable(false)->change();
        });

        Schema::table('responder_details', function (Blueprint $table) {
            $table->dropColumn('style');
        });

        DB::statement("ALTER TABLE keywords MODIFY COLUMN type ENUM('opt_in', 'opt_out') NOT NULL");
    }
};
