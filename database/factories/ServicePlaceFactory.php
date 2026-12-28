<?php

namespace Database\Factories;

use App\Enums\ServicePlaceType;
use App\Models\ServicePlace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePlace>
 */
class ServicePlaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(ServicePlaceType::cases()),
            'name_ar' => fake()->company(),
            'name_en' => fake()->company(),
            'address' => fake()->streetAddress(),
            'latitude' => fake()->latitude(29.9, 30.2),
            'longitude' => fake()->longitude(31.1, 31.5),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
