<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_records')) {
            throw new RuntimeException('The booking_records table must exist before repairing booking foreign keys.');
        }

        foreach (['booking_passengers', 'booking_payments', 'booking_cancellations'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $foreignKeys = Schema::getForeignKeys($tableName);
            $bookingForeign = collect($foreignKeys)->first(fn (array $foreign): bool => in_array('booking_id', $foreign['columns'], true));

            if ($bookingForeign === null || $bookingForeign['foreign_table'] === 'booking_records') {
                continue;
            }

            $orphans = DB::table($tableName)
                ->leftJoin('booking_records', $tableName.'.booking_id', '=', 'booking_records.id')
                ->whereNull('booking_records.id')
                ->count();

            if ($orphans > 0) {
                throw new RuntimeException("Cannot repair {$tableName}.booking_id: {$orphans} existing rows do not match a booking_records row.");
            }

            Schema::table($tableName, function (Blueprint $table) use ($bookingForeign): void {
                $table->dropForeign($bookingForeign['name']);
            });

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('booking_id')
                    ->references('id')
                    ->on('booking_records')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Keep repaired foreign keys in place on rollback to avoid restoring the broken relationship.
    }
};
