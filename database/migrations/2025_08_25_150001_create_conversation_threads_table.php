<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConversationThreadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('conversation_threads', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->string('phone_number', 20)->index();
            $table->enum('direction', ['inbound', 'outbound']);
            $table->text('message_text')->nullable();
            $table->json('media_files')->nullable();
            $table->unsignedBigInteger('message_id')->nullable(); // Links to sms_queues or inbound_messages
            $table->string('message_type', 10)->default('outbound'); // 'outbound' = sms_queues, 'inbound' = inbound_messages
            $table->boolean('is_read')->default(false);
            $table->timestamp('thread_timestamp')->index(); // For sorting conversations
            $table->timestamps();

            // Composite indexes for conversation ordering
            $table->index(['customer_id', 'phone_number', 'thread_timestamp'], 'conv_customer_phone_time_idx');
            $table->index(['customer_id', 'is_read'], 'conv_customer_read_idx');
            $table->index(['customer_id', 'thread_timestamp'], 'conv_customer_time_idx');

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
        Schema::dropIfExists('conversation_threads');
    }
}