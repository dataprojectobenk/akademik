<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'niy' => fake()->unique()->numerify('NIY-####'),
            'nama_lengkap' => fake()->name(),
            'no_hp' => fake()->phoneNumber(),
            'jabatan' => 'pengajar',
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Tandai user belum memiliki kredensial login (untuk input data master tahap awal).
     */
    public function withoutCredentials(): static
    {
        return $this->state(fn (array $attributes) => [
            'username' => null,
            'password' => null,
        ]);
    }
}
