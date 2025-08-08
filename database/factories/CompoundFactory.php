<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompoundClass;
use App\Models\CompoundSubclass;
use App\Models\User;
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
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $class = CompoundClass::factory()->create([
            'ownercompany' => $company->id,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'is_deleted' => false,
        ]);
        $subclass = CompoundSubclass::factory()->create([
            'compoundclass_id' => $class->id,
            'ownercompany' => $company->id,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
            'is_deleted' => false,
        ]);

        return [
            'name' => $this->faker->unique()->words(2, true) . ' ' . $this->faker->word,
            'description' => $this->faker->sentence,
            'compoundclass_id' => $class->id,
            'compoundsubclass_id' => $subclass->id,
            'casregistrynumber' => $this->faker->unique()->numerify('###-##-#'),
            'abusepotential' => false,
            'ownercompany' => $company->id,
            'is_deleted' => false,
            'createdby' => $user->id,
            'lastupdatedby' => $user->id,
        ];
    }
}
