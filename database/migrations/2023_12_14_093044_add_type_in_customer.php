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
        Schema::table('customers', function (Blueprint $table) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE customers CHANGE COLUMN type type ENUM('normal', 'master_reseller', 'master_reseller_customer', 'reseller','reseller_customer','staff')  NULL");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE customers CHANGE COLUMN type type ENUM('normal', 'master_reseller', 'master_reseller_customer', 'reseller','reseller_customer')  NULL");
        });
    }
};
