<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nik' => null,
            'username' => fake()->unique()->userName(),
            'password_hash' => static::$password ??= 'password',
            'full_name' => fake()->name(),
            'role' => User::ROLE_ADMIN,
            'is_password_set' => true,
        ];
    }

    public function patient(): static
    {
        return $this->state(fn (): array => [
            'nik' => fake()->unique()->numerify('3273###########'),
            'username' => null,
            'role' => User::ROLE_PASIEN,
            'is_password_set' => true,
        ]);
    }

    public function unactivated(): static
    {
        return $this->state(fn (): array => [
            'password_hash' => null,
            'is_password_set' => false,
        ]);
    }
}
