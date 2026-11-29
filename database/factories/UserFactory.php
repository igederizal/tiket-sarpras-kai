<?php

namespace Database\Factories;

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nipp' => fake()->unique()->numerify('9#####'),
            'nama_lengkap' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => fake()->numerify('08##########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'tka',
            'spesialisasi_tka' => fake()->randomElement(['Mekanik', 'Elektrik', 'Sinyal', 'Jalan Rel']),
            'unit_kerja_id' => UnitKerja::factory(),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'spesialisasi_tka' => null,
        ]);
    }

    public function management(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'management',
            'spesialisasi_tka' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
