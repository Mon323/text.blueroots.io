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
        Schema::create('verify_admins', function (Blueprint $table) {
            $table->id();
            $table->string('admin_id');
            $table->string('email');
            $table->string('otp')->nullable();
            $table->enum('status',['pending','verified'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verify_admins');
    }
};
