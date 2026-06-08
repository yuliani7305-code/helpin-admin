<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'phone'             => '08' . fake()->numerify('#########'),
            'email_verified_at' => now(),
            'password'          => Hash::make('password'),
            'role'              => fake()->randomElement(['customer', 'worker', 'both']),
            'status'            => fake()->randomElement(['active', 'active', 'active', 'inactive', 'blocked']),
            'remember_token'    => Str::random(10),
        ];
    }

    public function customer(): static
    {
        return $this->state(['role' => 'customer']);
    }

    public function worker(): static
    {
        return $this->state(['role' => 'worker']);
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function blocked(): static
    {
        return $this->state(['status' => 'blocked']);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
