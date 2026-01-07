<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCoveragesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('coverages', function (Blueprint $table) {

            $table->id();
            $table->string('country_code');
            $table->string('country');
            $table->string('plain_sms')->default(0);
            $table->string('receive_sms')->default(0);
            $table->string('send_mms')->default(0);
            $table->string('receive_mms')->default(0);
            $table->string('send_voice_sms')->default(0);
            $table->string('receive_voice_sms')->default(0);
            $table->string('send_whatsapp_sms')->default(0);
            $table->string('receive_whatsapp_sms')->default(0);
            $table->enum('added_by',['admin','reseller'])->default('admin');
            $table->integer('admin_id');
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
        Schema::dropIfExists('coverages');
    }
}
