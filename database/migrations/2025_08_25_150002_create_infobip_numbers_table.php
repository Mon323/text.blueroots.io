<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInfobipNumbersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('infobip_numbers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->string('infobip_number_id', 50)->unique();
            $table->string('phone_number', 20)->unique();
            $table->string('country_code', 2)->index();
            $table->enum('number_type', ['mobile', 'landline', 'toll_free'])->default('mobile');
            $table->json('capabilities')->nullable(); // SMS, MMS, Voice, etc.
            $table->decimal('monthly_cost', 10, 4)->nullable();
            $table->decimal('setup_cost', 10, 4)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->timestamp('purchase_date')->nullable();
            $table->enum('status', ['active', 'pending', 'suspended', 'released'])->default('pending');
            $table->string('inbound_webhook_url', 255)->nullable();
            $table->json('configuration')->nullable(); // Store Infobip-specific settings
            $table->timestamp('last_sync_at')->nullable(); // Last sync with Infobip API
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['customer_id', 'status']);
            $table->index(['country_code', 'status']);
            $table->index(['status', 'purchase_date']);

            // Foreign key constraint
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('infobip_numbers');
    }
}