<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPrefixSupportToDynamicGateways extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('dynamic_gateways', function (Blueprint $table) {
            $table->json('prefixes')->nullable()->after('others');
            $table->boolean('global_prefix')->default(false)->after('prefixes');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('dynamic_gateways', function (Blueprint $table) {
            $table->dropColumn(['prefixes', 'global_prefix']);
        });
    }
}