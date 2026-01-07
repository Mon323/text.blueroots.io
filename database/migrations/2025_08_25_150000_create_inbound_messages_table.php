<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInboundMessagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('inbound_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->string('from_number', 20)->index();
            $table->string('to_number', 20)->index();
            $table->text('message_text')->nullable();
            $table->text('clean_text')->nullable();
            $table->string('keyword', 100)->nullable()->index();
            $table->enum('message_type', ['SMS', 'MMS'])->default('SMS');
            $table->string('infobip_message_id', 50)->nullable()->unique();
            $table->timestamp('received_at')->index();
            $table->integer('sms_parts')->default(1);
            $table->json('media_files')->nullable(); // For MMS attachments
            $table->integer('media_count')->default(0);
            $table->decimal('price_per_message', 8, 6)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->timestamp('processed_at')->nullable();
            $table->enum('status', ['pending', 'processed', 'failed'])->default('pending');
            $table->json('webhook_data')->nullable(); // Store original webhook payload
            $table->timestamps();

            // Indexes for performance
            $table->index(['customer_id', 'received_at']);
            $table->index(['from_number', 'customer_id']);
            $table->index(['to_number', 'customer_id']);
            $table->index(['status', 'received_at']);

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
        Schema::dropIfExists('inbound_messages');
    }
}