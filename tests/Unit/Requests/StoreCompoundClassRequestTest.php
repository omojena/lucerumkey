<?php

namespace Tests\Unit\Requests;

use App\Models\CompoundClass;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StoreCompoundClassRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a company first
        $company = Company::factory()->create();
        
        $this->user = User::factory()->create([
            'company_id' => $company->id
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'name' => 'Test Compound Class',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(201);
    }

    public function test_validation_passes_without_description()
    {
        $data = [
            'name' => 'Test Compound Class'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(201);
    }

    public function test_validation_fails_without_name()
    {
        $data = [
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_fails_with_empty_name()
    {
        $data = [
            'name' => '',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_fails_with_name_too_long()
    {
        $data = [
            'name' => str_repeat('a', 256),
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_fails_with_duplicate_name()
    {
        CompoundClass::factory()->create([
            'name' => 'Test Compound Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Test Compound Class',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_validation_passes_with_duplicate_name_but_deleted_compound_class()
    {
        CompoundClass::factory()->create([
            'name' => 'Test Compound Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $data = [
            'name' => 'Test Compound Class',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(201);
    }

    public function test_validation_fails_with_description_too_long()
    {
        $data = [
            'name' => 'Test Compound Class',
            'description' => str_repeat('a', 1001)
        ];

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    }

    public function test_custom_error_messages()
    {
        $response = $this->postJson('/api/v1/compoundclass', []);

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

        $response = $this->postJson('/api/v1/compoundclass', $data);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'The compound class name may not be greater than 255 characters.'
            ]);
    }
} 