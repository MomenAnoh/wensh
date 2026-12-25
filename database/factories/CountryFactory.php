<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_ar' => fake()->unique()->country(),
            'name_en' => fake()->unique()->country(),
            'phone_code' => '+'.fake()->unique()->numberBetween(100, 9999),
            'logo' => null,
            'is_active' => true,
        ];
    }

    public function egypt(): static
    {
        return $this->state(fn (): array => [
            'name_ar' => 'مصر',
            'name_en' => 'Egypt',
            'phone_code' => '+20',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
