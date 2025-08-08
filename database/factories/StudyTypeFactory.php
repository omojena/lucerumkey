<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StudyType>
 */
class StudyTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'target_activity' => json_encode([]),
            'ownercompany' => null,
            'createdby' => 1,
            'lastupdatedby' => 1,
            'is_deleted' => false,
        ];
    }
}
