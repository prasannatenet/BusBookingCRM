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
        Schema::create('driver_trip_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->string('status');
            $table->text('notes')->nullable();
            $table->string('delay_reason')->nullable();
            $table->unsignedInteger('expected_delay_minutes')->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();
            $table->index(['tour_id', 'changed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_trip_status_logs');
    }
};
