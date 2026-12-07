<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\AmenityCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AmenityManagementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (config('amenities.default_categories') as $sortOrder => $name) {
            AmenityCategory::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'status' => 'active',
                    'sort_order' => $sortOrder,
                ],
            );
        }

        foreach (config('amenities.default_amenities') as $sortOrder => $attributes) {
            $category = AmenityCategory::query()
                ->where('slug', Str::slug($attributes['category']))
                ->firstOrFail();
            $amenity = Amenity::query()->firstOrCreate(
                ['name' => $attributes['name']],
                [
                    'category_id' => $category->id,
                    'slug' => Str::slug($attributes['name']),
                    'icon' => $attributes['icon'],
                    'status' => 'active',
                    'sort_order' => $sortOrder,
                    'is_custom' => false,
                ],
            );

            if (! $amenity->modules()->where('module_key', 'bus')->exists()) {
                $amenity->modules()->create(['module_key' => 'bus']);
            }
        }
    }
}
