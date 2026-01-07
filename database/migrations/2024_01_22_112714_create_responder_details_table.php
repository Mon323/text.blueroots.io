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
        Schema::create('responder_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('customer_id');
            $table->unsignedInteger('responder_id');
            $table->unsignedInteger('parent_id')->nullable();
            $table->unsignedInteger('group')->nullable();
            $table->enum('triggered_by_reply', ['yes','no'])->default('yes');
            $table->enum('triggered_by_click', ['yes','no'])->default('no');
            $table->string('triggered_by_click_value')->nullable();
            $table->string('keyword')->nullable();
            $table->text('template')->nullable();
            $table->text('keyword_groups')->nullable();
            $table->string('node')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('responder_details');
    }
};
