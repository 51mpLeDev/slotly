<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+79'.fake()->unique()->numerify('#########'),
            'business_name' => null,
            'role' => UserRole::Client,
            'phone_verified_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'business_name' => fake()->company(),
        ]);
    }

    public function client(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Client,
            'business_name' => null,
        ]);
    }
}
