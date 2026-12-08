<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action_type' => fake()->randomElement([
                AuditLog::ACTION_CREATE_RME,
                AuditLog::ACTION_UPDATE_RME,
                AuditLog::ACTION_RESET_PASSWORD,
            ]),
            'target_resource' => 'medical_record:'.fake()->numberBetween(1, 100),
            'ip_address' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }
}
