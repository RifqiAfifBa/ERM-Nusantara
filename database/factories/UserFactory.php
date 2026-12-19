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
            'sip_number' => null,
            'str_number' => null,
            'is_password_set' => true,
            'is_active' => true,
        ];
    }

    public function doctor(string $fullName = 'dr. Fajar Ramadhan'): static
    {
        $slug = trim(
            preg_replace('/[^a-z0-9]+/', '.', strtolower($fullName)) ?? 'dokter',
            '.',
        ) ?: 'dokter';
        $username = substr($slug, 0, 35).'.'.fake()->unique()->numerify('####');

        return $this->state(fn (): array => [
            'nik' => null,
            'username' => $username,
            'full_name' => $fullName,
            'role' => User::ROLE_DOKTER,
            'sip_number' => 'SIP.3171/2026/'.fake()->numerify('####'),
            'str_number' => 'STR.3171.2026.'.fake()->numerify('####'),
            'is_password_set' => true,
            'is_active' => true,
        ]);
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

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
