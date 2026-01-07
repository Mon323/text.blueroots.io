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
        Schema::create('work_flow_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('work_flow_id');
            $table->string('name');
            $table->string('message')->nullable();
            $table->string('type')->nullable();
            $table->string('time')->nullable();
            $table->string('time_type')->nullable();
            $table->string('serial')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_flow_details');
    }
};
