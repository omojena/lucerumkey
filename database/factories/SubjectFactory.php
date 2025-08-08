<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Group;
use App\Models\Specie;
use App\Models\Strain;
use App\Models\Study;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subject>
 */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uid' => $this->faker->unique()->bothify('SUBJ###'),
            'study_id' => Study::factory(),
            'species_id' => Specie::factory(),
            'strain_id' => Strain::factory(),
            'geneticmodtype' => 1,
            'group_id' => Group::factory(),
            'sex' => $this->faker->randomElement(['M','F','O']),
            'age' => $this->faker->numberBetween(1, 100),
            'ageunit' => 'Y',
            'dob' => null,
            'acclimationlength' => null,
            'acclimationlengthUnit' => 'W',
            'clinicalstatus' => null,
            'active' => true,
            'createdby' => 1,
            'lastupdatedby' => 1,
            'ownercompany' => 1,
            'is_deleted' => false,
        ];
    }
}
