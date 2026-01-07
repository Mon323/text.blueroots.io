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
        Schema::create('d_l_t_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('customer_id');
            $table->string('dlt_template_id');
            $table->string('header_id')->nullable();
            $table->string('entity_id')->nullable();
            $table->enum('category',['transactional','service_inferred','service_explicit','promational'])->default('transactional');
            $table->enum('status',['active','inactive'])->default('active');
            $table->longText('message');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('d_l_t_templates');
    }
};
