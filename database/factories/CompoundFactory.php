<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Compound>
 */
class CompoundFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true) . ' ' . $this->faker->word,
            'description' => $this->faker->sentence,
            'compoundclass_id' => 1,
            'compoundsubclass_id' => 1,
            'casregistrynumber' => $this->faker->unique()->numerify('###-##-#'),
            'abusepotential' => false,
            'ownercompany' => 1,
            'is_deleted' => false,
            'createdby' => 1,
            'lastupdatedby' => 1,
        ];
    }
}
