<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Analysis>
 */
class AnalysisFactory extends Factory
{
    protected $model = Analysis::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $user = User::factory()->create();
        $companyId = $user->company_id ?? Company::factory()->create()->id;

        $analysisRequest = AnalysisRequest::factory()->create([
            'ownercompany'  => $companyId,
            'createdby'     => $user->id,
            'lastupdatedby' => $user->id,
        ]);

        return [
            'request_id'    => $analysisRequest->id,
            'state'         => $this->faker->randomElement(['Draft', 'In Progress', 'Completed', 'Invalid']),
            'notes'         => $this->faker->sentence(),
            'createdby'     => $user->id,
            'ownercompany'  => $companyId,
            'lastupdatedby' => $user->id,
            'is_deleted'    => false,
        ];
    }
}
