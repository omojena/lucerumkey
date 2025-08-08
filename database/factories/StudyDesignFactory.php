<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StudyDesign>
 */
class StudyDesignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(3, true),
            'createdby' => 1,
            'lastupdatedby' => 1,
            'ownercompany' => null,
            'is_deleted' => false,
        ];
    }
}
