<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBecameResellersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('became_resellers', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('customer_id');
            $table->string('address');
            $table->string('country');
            $table->string('city');
            $table->string('zip_code');
            $table->longText('documents');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('reason')->nullable();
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
        Schema::dropIfExists('became_resellers');
    }
}
