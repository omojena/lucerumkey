<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reports>
 */
class ReportsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_id' => 1,
            'file' => $this->faker->word() . '.pdf',
            'filepath' => '/storage/reports/' . $this->faker->word() . '.pdf',
            'filesize' => $this->faker->randomFloat(2, 0.1, 10.0),
            'createdby' => 1,
            'lastupdatedby' => 1,
            'ownercompany' => 1,
            'is_deleted' => false,
        ];
    }

    /**
     * Indicate that the report is deleted.
     */
    public function deleted(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_deleted' => true,
        ]);
    }
}
