<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DoseRoute>
 */
class DoseRouteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        return [
            'name' => $this->faker->unique()->word(),
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'ownercompany' => $company->id,
            'is_deleted' => false,
        ];
    }
}
