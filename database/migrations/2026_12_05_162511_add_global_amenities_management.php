<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('amenity_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('status')->default('active')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('amenities', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->constrained('amenity_categories')->nullOnDelete();
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->default('active');
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['category_id', 'status']);
        });

        Schema::create('amenity_module', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->string('module_key', 80);
            $table->timestamps();
            $table->unique(['amenity_id', 'module_key']);
            $table->index(['module_key', 'amenity_id']);
        });

        Schema::create('amenity_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->morphs('amenitable');
            $table->timestamps();
            $table->unique(['amenity_id', 'amenitable_type', 'amenitable_id'], 'amenity_assignment_unique');
        });

        $generalCategoryId = DB::table('amenity_categories')->insertGetId([
            'name' => 'General',
            'slug' => 'general',
            'description' => 'General amenities',
            'status' => 'active',
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (DB::table('amenities')->orderBy('id')->get(['id', 'name']) as $amenity) {
            $baseSlug = Str::slug($amenity->name) ?: 'amenity-'.$amenity->id;
            $slug = $baseSlug;
            $suffix = 1;

            while (DB::table('amenities')->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            DB::table('amenities')
                ->where('id', $amenity->id)
                ->update([
                    'category_id' => $generalCategoryId,
                    'slug' => $slug,
                    'status' => 'active',
                ]);

            DB::table('amenity_module')->insert([
                'amenity_id' => $amenity->id,
                'module_key' => 'bus',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('amenity_bus')) {
            foreach (DB::table('amenity_bus')->get(['bus_id', 'amenity_id']) as $assignment) {
                DB::table('amenity_assignments')->insert([
                    'amenity_id' => $assignment->amenity_id,
                    'amenitable_type' => 'bus',
                    'amenitable_id' => $assignment->bus_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('amenity_assignments') && Schema::hasTable('amenity_bus')) {
            foreach (DB::table('amenity_assignments')->where('amenitable_type', 'bus')->get(['amenitable_id', 'amenity_id']) as $assignment) {
                DB::table('amenity_bus')->insertOrIgnore([
                    'bus_id' => $assignment->amenitable_id,
                    'amenity_id' => $assignment->amenity_id,
                ]);
            }
        }

        Schema::dropIfExists('amenity_assignments');
        Schema::dropIfExists('amenity_module');

        Schema::table('amenities', function (Blueprint $table): void {
            $table->dropIndex(['category_id', 'status']);
            $table->dropUnique(['slug']);
            $table->dropForeign(['category_id']);
            $table->dropColumn(['category_id', 'slug', 'description', 'icon', 'image', 'status', 'sort_order']);
        });

        Schema::dropIfExists('amenity_categories');
    }
};
