<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_records')) {
            Schema::create('booking_records', function (Blueprint $table): void {
                $table->id();
                $table->string('booking_reference', 24)->unique();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('tour_id')->constrained()->restrictOnDelete();
                $table->string('customer_name');
                $table->string('customer_email');
                $table->string('customer_phone', 30);
                $table->string('alternate_phone', 30)->nullable();
                $table->foreignId('boarding_point_id')->nullable()->constrained('tour_stops')->nullOnDelete();
                $table->foreignId('dropping_point_id')->nullable()->constrained('tour_stops')->nullOnDelete();
                $table->string('booking_status')->default('awaiting_payment')->index();
                $table->string('payment_status')->default('pending')->index();
                $table->decimal('subtotal', 10, 2);
                $table->decimal('tax_amount', 10, 2)->default(0);
                $table->decimal('convenience_fee', 10, 2)->default(0);
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('total_amount', 10, 2);
                $table->decimal('amount_due_at_booking', 10, 2)->default(0);
                $table->string('currency', 3)->default('INR');
                $table->string('booking_source')->default('website');
                $table->text('notes')->nullable();
                $table->string('access_token_hash', 64)->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
                $table->index(['tour_id', 'booking_status']);
            });
        }

        if (! Schema::hasTable('seat_locks')) {
            Schema::create('seat_locks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
                $table->foreignId('tour_seat_inventory_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('session_key', 64);
                $table->timestamp('expires_at')->index();
                $table->timestamps();
                $table->unique(['tour_id', 'tour_seat_inventory_id']);
            });
        }

        if (! Schema::hasTable('booking_passengers')) {
            Schema::create('booking_passengers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained('booking_records')->cascadeOnDelete();
                $table->foreignId('tour_seat_inventory_id')->constrained()->restrictOnDelete();
                $table->string('seat_number_snapshot');
                $table->string('passenger_name');
                $table->unsignedTinyInteger('age');
                $table->string('gender', 20);
                $table->string('contact_number', 30)->nullable();
                $table->decimal('seat_price', 10, 2);
                $table->timestamps();
                $table->unique('tour_seat_inventory_id');
            });
        }

        if (! Schema::hasTable('booking_payments')) {
            Schema::create('booking_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained('booking_records')->cascadeOnDelete();
                $table->string('payment_reference')->unique();
                $table->string('gateway')->default('offline');
                $table->string('transaction_id')->nullable()->unique();
                $table->decimal('amount', 10, 2);
                $table->decimal('amount_due_at_booking', 10, 2)->default(0);
                $table->string('payment_method')->default('pay_at_counter');
                $table->string('payment_status')->default('pending')->index();
                $table->json('gateway_response')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('booking_cancellations')) {
            Schema::create('booking_cancellations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained('booking_records')->cascadeOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason');
                $table->string('cancellation_status')->default('requested')->index();
                $table->decimal('refund_amount', 10, 2)->default(0);
                $table->text('admin_notes')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // This repair only fills missing tables; leave them intact on rollback.
    }
};
