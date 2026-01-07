<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNoticesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('admin_id');
            $table->string('title');
            $table->text('description');
            $table->longText('attached_data')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->enum('for', ['reseller', 'master_reseller', 'normal', 'reseller_customer', 'master_reseller_customer','all']);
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
        Schema::dropIfExists('notices');
    }
}
