<?php

namespace Database\Factories;

use App\Models\Bus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bus>
 */
class BusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bus_name' => fake()->words(2, true),
            'registration_number' => fake()->unique()->bothify('??##??####'),
            'operator_name' => fake()->company(),
            'bus_model' => fake()->word(),
            'manufacturer' => fake()->company(),
            'manufacturing_year' => fake()->numberBetween(2015, now()->year),
            'bus_type' => 'seater',
            'categories' => ['ac'],
            'total_seats' => 40,
            'total_berths' => 0,
            'total_decks' => 1,
            'number_of_rows' => 10,
            'number_of_columns' => 4,
            'fuel_type' => 'diesel',
            'status' => 'inactive',
        ];
    }
}
