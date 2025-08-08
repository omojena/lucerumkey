<?php

namespace Database\Factories;

use App\Models\StudyDesign;
use App\Models\StudyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Study>
 */
class StudyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type_id' => StudyType::factory(),
            'design_id' => StudyDesign::factory(),
            'analysis_type_id' => [],
            'brian_sig_data_type_id' => [],
            'bio_signal_id' => [],
            'datatype_id' => null,
            'name' => $this->faker->unique()->words(3, true),
            'studyresultstate' => null,
            'uid' => $this->faker->uuid(),
            'version' => 0,
            'state' => 'Draft',
            'datacollectionf' => null,
            'locked' => false,
            'lockedby' => null,
            'lockedmoment' => null,
            'valid' => true,
            'batchfileaddress' => null,
            'ownercompany' => 1,
            'study_ecg_file' => null,
            'createdby' => 1,
            'lastupdatedby' => 1,
            'is_deleted' => false,
        ];
    }
}
