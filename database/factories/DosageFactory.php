<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Compound;
use App\Models\DoseRoute;
use App\Models\LevelUnit;
use App\Models\Study;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Dosage>
 */
class DosageFactory extends Factory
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
        $study = Study::factory()->create([
            'ownercompany' => $company->id,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
        ]);
        $route = DoseRoute::factory()->create([
            'name' => $this->faker->unique()->word(),
            'ownercompany' => $company->id,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'is_deleted' => false,
        ]);
        $compound = Compound::factory()->create([
            'ownercompany' => $company->id,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'is_deleted' => false,
        ]);
        $levelUnit = LevelUnit::factory()->create([
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'is_deleted' => false,
        ]);

        return [
            'name' => $this->faker->unique()->words(2, true),
            'study_id' => $study->id,
            'route_id' => $route->id,
            'compound_id' => $compound->id,
            'level' => $this->faker->numberBetween(1, 100),
            'levelunit_id' => $levelUnit->id,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'ownercompany' => $company->id,
            'is_deleted' => false,
        ];
    }
}
