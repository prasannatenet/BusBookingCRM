<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('booking_records as bookings')
            ->where('bookings.booking_status', 'confirmed')
            ->where('bookings.payment_status', 'paid')
            ->whereRaw("COALESCE((SELECT SUM(payments.amount) FROM booking_payments AS payments WHERE payments.booking_id = bookings.id AND payments.payment_status = 'paid'), 0) < bookings.total_amount")
            ->update(['bookings.payment_status' => 'partial']);
    }

    public function down(): void
    {
        // Historical payment status corrections are intentionally retained on rollback.
    }
};
