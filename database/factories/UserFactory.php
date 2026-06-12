<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'               => fake()->name(),
            'username'           => fake()->unique()->userName(),
            'email'              => fake()->unique()->safeEmail(),
            'email_verified_at'  => now(),
            'password'           => static::$password ??= Hash::make('password'),
            'bio'                => fake()->optional()->sentence(),
            'avatar'             => null,
            'is_online'          => false,
            'last_seen_at'       => now()->subMinutes(rand(1, 1440)),
            'remember_token'     => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_online'    => true,
            'last_seen_at' => now(),
        ]);
    }
}
