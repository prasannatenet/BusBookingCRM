<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buses', function (Blueprint $table): void {
            $table->id();
            $table->string('bus_name');
            $table->string('registration_number')->unique();
            $table->string('operator_name');
            $table->string('bus_model')->nullable();
            $table->string('manufacturer')->nullable();
            $table->unsignedSmallInteger('manufacturing_year')->nullable();
            $table->string('bus_type');
            $table->json('categories');
            $table->text('description')->nullable();
            $table->string('main_image')->nullable();
            $table->unsignedSmallInteger('total_seats')->default(0);
            $table->unsignedSmallInteger('total_berths')->default(0);
            $table->unsignedTinyInteger('total_decks')->default(1);
            $table->unsignedTinyInteger('number_of_rows')->default(1);
            $table->unsignedTinyInteger('number_of_columns')->default(1);
            $table->string('fuel_type')->nullable();
            $table->foreignId('primary_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('secondary_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('conductor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('inactive')->index();
            $table->timestamps();
            $table->index(['bus_name', 'registration_number']);
        });

        Schema::create('bus_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->timestamps();
        });

        Schema::create('amenities', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_custom')->default(false);
            $table->timestamps();
        });

        Schema::create('amenity_bus', function (Blueprint $table): void {
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->primary(['bus_id', 'amenity_id']);
        });

        Schema::create('seat_layouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->string('layout_name');
            $table->unsignedTinyInteger('deck_number');
            $table->json('layout_data');
            $table->timestamps();
            $table->unique(['bus_id', 'deck_number']);
        });

        Schema::create('seat_layout_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->json('layout_data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_layout_templates');
        Schema::dropIfExists('seat_layouts');
        Schema::dropIfExists('amenity_bus');
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('bus_images');
        Schema::dropIfExists('buses');
    }
};
