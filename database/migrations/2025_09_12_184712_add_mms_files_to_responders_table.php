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
        Schema::table('responders', function (Blueprint $table) {
            $table->json('mms_files')->nullable()->after('contact_list_id')->comment('JSON array of MMS file URLs for auto reply');
            $table->enum('message_type', ['sms', 'mms'])->default('sms')->after('mms_files')->comment('Type of message: SMS or MMS');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('responders', function (Blueprint $table) {
            $table->dropColumn(['mms_files', 'message_type']);
        });
    }
};
