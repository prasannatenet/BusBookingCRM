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
        Schema::create('driver_availabilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->string('availability_status')->default('unavailable');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'start_datetime', 'end_datetime'], 'driver_availability_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_availabilities');
    }
};
