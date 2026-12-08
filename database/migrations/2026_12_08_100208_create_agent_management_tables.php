<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->where('slug', 'agent')->update(['is_active' => true, 'updated_at' => now()]);
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('state')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['name', 'state'], 'cities_name_state_unique');
        });

        Schema::create('agents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('agent_code', 32)->unique();
            $table->string('full_name');
            $table->string('profile_photo')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('mobile_number', 30);
            $table->string('alternate_mobile', 30)->nullable();
            $table->string('email')->unique();
            $table->text('address')->nullable();
            $table->foreignId('registered_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('state')->nullable();
            $table->string('pincode', 20)->nullable();
            $table->string('agency_name')->nullable();
            $table->string('agency_type')->default('individual');
            $table->text('business_address')->nullable();
            $table->string('gst_number')->nullable();
            $table->string('pan_number')->nullable();
            $table->string('business_phone', 30)->nullable();
            $table->string('business_email')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_city', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();
            $table->unique(['agent_id', 'city_id'], 'agent_city_pair_unique');
        });

        Schema::create('agent_commission_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->string('commission_type');
            $table->decimal('commission_value', 10, 2);
            $table->string('calculation_basis')->default('base_ticket_amount');
            $table->string('eligibility_rule')->default('confirmed_and_paid');
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->timestamps();
            $table->index(['agent_id', 'is_active'], 'agent_commission_active_idx');
        });

        Schema::create('agent_commissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agent_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->unique()->constrained('booking_records')->restrictOnDelete();
            $table->string('commission_type');
            $table->decimal('commission_rate_snapshot', 10, 2);
            $table->decimal('commission_basis_amount', 10, 2)->default(0);
            $table->decimal('commission_amount', 10, 2)->default(0);
            $table->string('commission_status')->default('pending')->index();
            $table->timestamp('earned_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agent_id')->constrained()->restrictOnDelete();
            $table->string('payout_reference', 40)->unique();
            $table->decimal('total_amount', 10, 2);
            $table->string('payment_method');
            $table->string('payment_reference')->nullable();
            $table->date('payment_date')->nullable();
            $table->string('payout_status')->default('pending')->index();
            $table->text('notes')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('agent_payout_commissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agent_payout_id')->constrained('agent_payouts')->cascadeOnDelete();
            $table->foreignId('agent_commission_id')->constrained('agent_commissions')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->timestamps();
            $table->unique('agent_commission_id', 'agent_payout_commission_once');
        });

        Schema::table('booking_records', function (Blueprint $table): void {
            $table->foreignId('agent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('booking_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->index(['agent_id', 'booking_city_id'], 'booking_agent_city_idx');
        });
    }

    public function down(): void
    {
        Schema::table('booking_records', function (Blueprint $table): void {
            $table->dropForeign(['agent_id']);
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['booking_city_id']);
            $table->dropIndex('booking_agent_city_idx');
            $table->dropColumn(['agent_id', 'created_by_user_id', 'booking_city_id']);
        });
        Schema::dropIfExists('agent_payout_commissions');
        Schema::dropIfExists('agent_payouts');
        Schema::dropIfExists('agent_commissions');
        Schema::dropIfExists('agent_commission_settings');
        Schema::dropIfExists('agent_city');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('cities');
    }
};
