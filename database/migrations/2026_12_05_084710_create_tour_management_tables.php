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
        Schema::create('tours', function (Blueprint $table): void {
            $table->id();
            $table->string('tour_code')->unique();
            $table->string('tour_name');
            $table->text('description')->nullable();
            $table->string('category');
            $table->string('journey_type');
            $table->foreignId('bus_id')->constrained('buses')->restrictOnDelete();
            $table->foreignId('route_id')->nullable();
            $table->foreignId('primary_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('secondary_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('conductor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('journey_date');
            $table->date('departure_date');
            $table->time('departure_time');
            $table->date('arrival_date');
            $table->time('arrival_time');
            $table->time('reporting_time')->nullable();
            $table->time('boarding_start_time')->nullable();
            $table->time('boarding_closing_time')->nullable();
            $table->string('source')->nullable();
            $table->string('destination')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
            $table->unsignedSmallInteger('total_seats')->default(0);
            $table->unsignedSmallInteger('total_berths')->default(0);
            $table->decimal('base_price', 10, 2)->default(0);
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['journey_date', 'status']);
            $table->index(['bus_id', 'departure_date', 'arrival_date']);
        });

        Schema::create('tour_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_stop_id')->nullable();
            $table->string('stop_name');
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('stop_sequence');
            $table->timestamp('expected_arrival_at')->nullable();
            $table->timestamp('expected_departure_at')->nullable();
            $table->boolean('pickup_enabled')->default(true);
            $table->boolean('drop_enabled')->default(true);
            $table->text('boarding_instructions')->nullable();
            $table->string('boarding_contact_number', 30)->nullable();
            $table->timestamps();
            $table->unique(['tour_id', 'stop_sequence']);
        });

        Schema::create('tour_pricing_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('boarding_stop_id')->nullable()->constrained('tour_stops')->nullOnDelete();
            $table->foreignId('dropping_stop_id')->nullable()->constrained('tour_stops')->nullOnDelete();
            $table->string('seat_type')->nullable();
            $table->string('pricing_category')->nullable();
            $table->string('seat_number')->nullable();
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->index(['tour_id', 'boarding_stop_id', 'dropping_stop_id'], 'tour_pricing_lookup');
        });

        Schema::create('tour_seat_inventories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bus_id')->constrained()->restrictOnDelete();
            $table->foreignId('bus_seat_id')->nullable();
            $table->string('seat_number');
            $table->string('seat_type');
            $table->unsignedTinyInteger('deck_number')->default(1);
            $table->json('layout_snapshot');
            $table->string('pricing_category')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('gender_restriction')->default('any');
            $table->string('availability_status')->default('available')->index();
            $table->timestamps();
            $table->unique(['tour_id', 'seat_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tour_seat_inventories');
        Schema::dropIfExists('tour_pricing_rules');
        Schema::dropIfExists('tour_stops');
        Schema::dropIfExists('tours');
    }
};
