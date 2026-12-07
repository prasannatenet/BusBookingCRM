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
        Schema::create('payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('driver');
            $table->text('description')->nullable();
            $table->json('credentials')->nullable();
            $table->json('configuration')->nullable();
            $table->string('environment', 10)->default('test');
            $table->json('supported_currencies');
            $table->json('supported_payment_methods');
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('test_result')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
