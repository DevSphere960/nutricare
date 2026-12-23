<?php

namespace Database\Factories;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->restaurant(),
            'name' => fake()->unique()->company(),
            'description' => ['tr' => 'Ev yemekleri ve ızgara.', 'en' => 'Home cooking and grills.'],
            'cuisine' => 'Turkish',
            'city' => 'İstanbul',
            'status' => 'active',
            'data_declaration_accepted_at' => now(),
        ];
    }

    public function undeclared(): static
    {
        return $this->state(fn () => ['data_declaration_accepted_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => 'suspended']);
    }
}
