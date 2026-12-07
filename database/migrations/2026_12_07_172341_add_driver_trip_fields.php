<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->string('driver_instructions')->nullable();
            $table->string('driver_trip_status')->nullable()->index();
            $table->timestamp('actual_started_at')->nullable();
            $table->timestamp('actual_completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->dropColumn(['driver_instructions', 'driver_trip_status', 'actual_started_at', 'actual_completed_at']);
        });
    }
};
