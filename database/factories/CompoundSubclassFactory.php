<?php

namespace Database\Factories;

use App\Models\CompoundClass;
use App\Models\CompoundSubclass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompoundSubclass>
 */
class CompoundSubclassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'description' => $this->faker->optional()->sentence(),
            'compoundclass_id' => CompoundClass::factory(),
            'uid' => Hash::make($this->faker->unique()->words(2, true)),
            'createdby' => User::factory(),
            'lastupdatedby' => User::factory(),
            'ownercompany' => 1,
            'is_deleted' => false,
        ];
    }
}
