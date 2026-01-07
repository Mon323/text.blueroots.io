<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Phone flags store learned intelligence about phone numbers from delivery reports.
     * This enables reactive validation - we learn from actual delivery attempts.
     */
    public function up(): void
    {
        Schema::create('phone_flags', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number', 20)->unique()->index();
            $table->enum('phone_type', ['MOBILE', 'LANDLINE', 'VOIP', 'INVALID'])->index();

            // Delivery statistics
            $table->unsignedInteger('total_attempts')->default(0);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->unsignedInteger('successful_deliveries')->default(0);

            // Error tracking
            $table->string('last_error_code', 50)->nullable();
            $table->text('last_error_message')->nullable();

            // Blocking status
            $table->boolean('is_blocked')->default(false)->index();
            $table->timestamp('blocked_at')->nullable();
            $table->string('blocked_reason', 255)->nullable();

            // Detection metadata
            $table->timestamp('first_detected_at')->nullable();
            $table->timestamp('last_detected_at')->nullable();

            $table->timestamps();

            // Composite index for filtering blocked numbers by type
            $table->index(['is_blocked', 'phone_type'], 'idx_blocked_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phone_flags');
    }
};
