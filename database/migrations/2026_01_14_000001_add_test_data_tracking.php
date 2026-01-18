<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTestDataTracking extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Mark users as test data
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_test_data')->default(false);
            $table->index('is_test_data');
        });

        // Mark campaigns as test data with expiration
        Schema::table('campaigns', function (Blueprint $table) {
            $table->boolean('is_test_data')->default(false)->after('status');
            $table->timestamp('test_expires_at')->nullable()->after('is_test_data');
            $table->index('is_test_data');
            $table->index('test_expires_at');
        });

        // Mark contacts as test data
        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('is_test_data')->default(false)->after('customer_id');
            $table->timestamp('test_expires_at')->nullable()->after('is_test_data');
            $table->index('is_test_data');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_test_data');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['is_test_data', 'test_expires_at']);
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['is_test_data', 'test_expires_at']);
        });
    }
}
