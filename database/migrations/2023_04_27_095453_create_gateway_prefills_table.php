<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGatewayPrefillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('gateway_prefills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->longText('description')->nullable();
            $table->string('weblink');
            $table->string('message_key');
            $table->string('to_mobile_key');
            $table->string('from_mobile_key');
            $table->string('mms_mobile_key')->nullable();
            $table->string('headers')->nullable();
            $table->string('others')->nullable();
            $table->text('inputs')->nullable();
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
        Schema::dropIfExists('gateway_prefills');
    }
}
