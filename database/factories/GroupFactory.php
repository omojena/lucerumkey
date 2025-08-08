<?php

namespace Database\Factories;

use App\Models\Study;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Group>
 */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'index' => $this->faker->numberBetween(1, 10),
            'study_id' => Study::factory(),
            'createdby' => 1,
            'lastupdatedby' => 1,
            'ownercompany' => 1,
            'is_deleted' => false,
        ];
    }
}
