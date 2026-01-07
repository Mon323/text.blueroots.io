<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AdWhatsappPriceSetup extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->string('whatsapp_credit')->default(0);
        });

        Schema::table('customer_plans', function (Blueprint $table) {
            $table->string('whatsapp_rate')->default(0);
        });

        Schema::table('number_requests', function (Blueprint $table) {
            $table->text('transaction_id')->nullable();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->string('whatsapp_credit')->default(0);
            $table->string('whatsapp_rate')->default(0);
            $table->enum('whatsapp_status',['yes','no'])->nullable();
        });

        DB::statement("ALTER TABLE top_up_requests CHANGE COLUMN credit_type credit_type ENUM('masking', 'non_masking', 'whatsapp') NOT NULL DEFAULT 'non_masking'");

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn('whatsapp_credit');
        });

        Schema::table('customer_plans', function (Blueprint $table) {
            $table->dropColumn('whatsapp_rate');
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('whatsapp_credit');
            $table->dropColumn('whatsapp_rate');
            $table->dropColumn('whatsapp_status');
        });

        DB::statement("ALTER TABLE top_up_requests CHANGE COLUMN credit_type credit_type ENUM('masking', 'non_masking') NOT NULL");

        Schema::table('number_requests', function (Blueprint $table) {
            $table->dropColumn('transaction_id');
        });
    }
}
