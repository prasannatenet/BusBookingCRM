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
        Schema::create('driver_assignment_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->foreignId('old_driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('new_driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_reason')->nullable();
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
        Schema::dropIfExists('driver_assignment_histories');
    }
};
