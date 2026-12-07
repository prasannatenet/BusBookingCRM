<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('booking_payments') || Schema::hasColumn('booking_payments', 'amount_due_at_booking')) {
            return;
        }

        Schema::table('booking_payments', function (Blueprint $table): void {
            $table->decimal('amount_due_at_booking', 10, 2)->default(0)->after('amount');
        });

        DB::table('booking_payments')->where('amount_due_at_booking', 0)->update([
            'amount_due_at_booking' => DB::raw('amount'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('booking_payments') && Schema::hasColumn('booking_payments', 'amount_due_at_booking')) {
            Schema::table('booking_payments', function (Blueprint $table): void {
                $table->dropColumn('amount_due_at_booking');
            });
        }
    }
};
