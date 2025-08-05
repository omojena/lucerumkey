<?php

namespace Database\Factories;

use App\Models\AnalysisRequest;
use App\Models\Company;
use App\Models\Study;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AnalysisRequest>
 */
class AnalysisRequestFactory extends Factory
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
            'studyversion' => $this->faker->numberBetween(1, 10),
            'configuration' => $this->faker->text(200),
            'invalid' => false,
            'notes' => $this->faker->text(100),
            'ownercompany' => 1,
            'createdby' => 1,
            'lastupdatedby' => 1,
            'is_deleted' => false,
        ];
    }

    /**
     * Indicate that the analysis request is invalid.
     */
    public function invalid(): static
    {
        return $this->state(fn (array $attributes) => [
            'invalid' => true,
        ]);
    }

    /**
     * Indicate that the analysis request is deleted.
     */
    public function deleted(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_deleted' => true,
        ]);
    }
}
