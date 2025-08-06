<?php

namespace Tests\Unit\Requests;

use App\Models\CompoundClass;
use App\Models\CompoundSubclass;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCompoundRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected CompoundClass $compoundClass;
    protected CompoundSubclass $compoundSubclass;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        // Create a company first
        $this->company = Company::factory()->create();
        
        // Create compound class and subclass
        $this->compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id
        ]);
        
        $this->compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id
        ]);
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => $this->company->id
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_valid_compound_data_passes_validation()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id,
            'compound_subclass_id' => $this->compoundSubclass->id,
            'molecular_weight' => 100.5,
            'molecular_formula' => 'C6H12O6',
            'cas_number' => '123-45-6'
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(201);
    }

    public function test_name_is_required()
    {
        $data = [
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_must_be_string()
    {
        $data = [
            'name' => 123,
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_must_be_at_least_3_characters()
    {
        $data = [
            'name' => 'ab',
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_must_be_unique_per_company()
    {
        // Create existing compound
        \App\Models\Compound::create([
            'name' => 'Existing Compound',
            'description' => 'Test Description',
            'compoundclass_id' => $this->compoundClass->id,
            'compoundsubclass_id' => $this->compoundSubclass->id,
            'casregistrynumber' => '123-45-6',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Existing Compound',
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_description_is_required()
    {
        $data = [
            'name' => 'Test Compound',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['description']);
    }

    public function test_compound_class_id_is_required()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['compound_class_id']);
    }

    public function test_compound_class_id_must_exist()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'compound_class_id' => 99999
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['compound_class_id']);
    }

    public function test_compound_subclass_id_must_exist_if_provided()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id,
            'compound_subclass_id' => 99999
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['compound_subclass_id']);
    }

    public function test_molecular_weight_must_be_numeric()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id,
            'molecular_weight' => 'not a number'
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['molecular_weight']);
    }

    public function test_cas_number_must_be_unique_per_company()
    {
        // Create existing compound
        \App\Models\Compound::create([
            'name' => 'Existing Compound',
            'description' => 'Test Description',
            'compoundclass_id' => $this->compoundClass->id,
            'compoundsubclass_id' => $this->compoundSubclass->id,
            'casregistrynumber' => '123-45-6',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'New Compound',
            'description' => 'Test Description',
            'compound_class_id' => $this->compoundClass->id,
            'cas_number' => '123-45-6'
        ];

        $response = $this->postJson('/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['cas_number']);
    }
} 