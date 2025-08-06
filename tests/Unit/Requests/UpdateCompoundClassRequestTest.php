<?php

namespace Tests\Unit\Requests;

use App\Models\CompoundClass;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class UpdateCompoundClassRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected CompoundClass $compoundClass;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a company first
        $company = Company::factory()->create();
        
        $this->user = User::factory()->create([
            'company_id' => $company->id
        ]);
        
        $this->compoundClass = CompoundClass::factory()->create([
            'name' => 'Original Name',
            'ownercompany' => $company->id,
            'is_deleted' => false
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'name' => 'Updated Compound Class',
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(200);
    }

    public function test_validation_passes_without_description()
    {
        $data = [
            'name' => 'Updated Compound Class'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(200);
    }

    public function test_validation_fails_without_name()
    {
        $data = [
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_fails_with_empty_name()
    {
        $data = [
            'name' => '',
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_fails_with_name_too_long()
    {
        $data = [
            'name' => str_repeat('a', 256),
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_passes_with_same_name_for_same_compound_class()
    {
        $data = [
            'name' => 'Original Name',
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(200);
    }

    public function test_validation_fails_with_duplicate_name_from_other_compound_class()
    {
        CompoundClass::factory()->create([
            'name' => 'Another Compound Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Another Compound Class',
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_passes_with_duplicate_name_from_deleted_compound_class()
    {
        CompoundClass::factory()->create([
            'name' => 'Deleted Compound Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $data = [
            'name' => 'Deleted Compound Class',
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(200);
    }

    public function test_validation_fails_with_description_too_long()
    {
        $data = [
            'name' => 'Updated Compound Class',
            'description' => str_repeat('a', 1001)
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    }

    public function test_custom_error_messages()
    {
        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", []);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'The compound class name field is required.'
            ]);
    }

    public function test_custom_attributes()
    {
        $data = [
            'name' => str_repeat('a', 256)
        ];

        $response = $this->putJson("/api/v1/compoundclass/{$this->compoundClass->id}", $data);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'The compound class name may not be greater than 255 characters.'
            ]);
    }
} 