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
        Schema::table('sender_ids', function (Blueprint $table) {
            $table->enum('is_dlt',['yes','no'])->default('no');
            $table->string('entity_id');
            $table->longText('description')->nullable();
            $table->longText('attach_documents')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sender_ids', function (Blueprint $table) {
            $table->dropColumn('is_dlt');
            $table->dropColumn('entity_id');
            $table->dropColumn('description');
            $table->dropColumn('attach_documents');
        });
    }
};
