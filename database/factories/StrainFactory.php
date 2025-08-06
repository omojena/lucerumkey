<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Strain>
 */
class StrainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word . ' ' . $this->faker->word,
            'specie_id' => null,
            'createdby' => 1,
            'lastupdatedby' => 1,
            'ownercompany' => 1,
            'is_deleted' => false,
        ];
    }
}
