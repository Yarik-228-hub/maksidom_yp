<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fio' => fake()->name(),
            'login' => fake()->unique()->userName(),
            'phone' => '7900'.fake()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => Hash::make('123456'),
            'role' => 'customer',
            'is_blocked' => false,
            'remember_token' => Str::random(10),
        ];
    }
}
