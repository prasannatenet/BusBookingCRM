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
        Schema::table('booking_payments', function (Blueprint $table): void {
            $table->foreignId('payment_gateway_id')->nullable()->after('booking_id')->constrained('payment_gateways')->nullOnDelete();
            $table->string('gateway_order_id')->nullable()->unique()->after('transaction_id');
            $table->string('gateway_payment_id')->nullable()->unique()->after('gateway_order_id');
            $table->string('currency', 3)->default('INR')->after('amount');
            $table->text('failure_reason')->nullable()->after('payment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_gateway_id');
            $table->dropUnique(['gateway_order_id']);
            $table->dropUnique(['gateway_payment_id']);
            $table->dropColumn(['gateway_order_id', 'gateway_payment_id', 'currency', 'failure_reason']);
        });
    }
};
