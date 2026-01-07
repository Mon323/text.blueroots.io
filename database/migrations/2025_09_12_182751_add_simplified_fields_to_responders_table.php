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
            $table->text('keywords')->nullable()->after('status')->comment('Comma-separated trigger keywords');
            $table->text('auto_reply')->nullable()->after('keywords')->comment('Auto reply message text');
            $table->unsignedBigInteger('contact_list_id')->nullable()->after('auto_reply')->comment('Contact group to add respondents to');
            
            $table->foreign('contact_list_id')->references('id')->on('groups')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('responders', function (Blueprint $table) {
            $table->dropForeign(['contact_list_id']);
            $table->dropColumn(['keywords', 'auto_reply', 'contact_list_id']);
        });
    }
};
