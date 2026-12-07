<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class BusAmenitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(AmenityManagementSeeder::class);
    }
}
