<?php

namespace Tests\Unit\Requests;

use App\Models\Compound;
use App\Models\CompoundClass;
use App\Models\CompoundSubclass;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateCompoundRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected CompoundClass $compoundClass;
    protected CompoundSubclass $compoundSubclass;
    protected Compound $compound;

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
        
        // Create a test compound
        $this->compound = Compound::create([
            'name' => 'Original Compound',
            'description' => 'Original Description',
            'compoundclass_id' => $this->compoundClass->id,
            'compoundsubclass_id' => $this->compoundSubclass->id,
            'casregistrynumber' => '123-45-6',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_valid_compound_data_passes_validation()
    {
        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id,
            'compound_subclass_id' => $this->compoundSubclass->id,
            'molecular_weight' => 100.5,
            'molecular_formula' => 'C6H12O6',
            'cas_number' => '456-78-9'
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(200);
    }

    public function test_name_is_required()
    {
        $data = [
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_must_be_string()
    {
        $data = [
            'name' => 123,
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_must_be_at_least_3_characters()
    {
        $data = [
            'name' => 'ab',
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_must_be_unique_per_company_excluding_current()
    {
        // Create another compound
        $anotherCompound = Compound::create([
            'name' => 'Another Compound',
            'description' => 'Another Description',
            'compoundclass_id' => $this->compoundClass->id,
            'compoundsubclass_id' => $this->compoundSubclass->id,
            'casregistrynumber' => '789-01-2',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Another Compound', // Try to use the same name as another compound
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_name_can_be_same_as_current_compound()
    {
        $data = [
            'name' => 'Original Compound', // Same name as current compound
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(200); // Should pass validation
    }

    public function test_description_is_required()
    {
        $data = [
            'name' => 'Updated Compound',
            'compound_class_id' => $this->compoundClass->id
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['description']);
    }

    public function test_compound_class_id_is_required()
    {
        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description'
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['compound_class_id']);
    }

    public function test_compound_class_id_must_exist()
    {
        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => 99999
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['compound_class_id']);
    }

    public function test_compound_subclass_id_must_exist_if_provided()
    {
        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id,
            'compound_subclass_id' => 99999
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['compound_subclass_id']);
    }

    public function test_molecular_weight_must_be_numeric()
    {
        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id,
            'molecular_weight' => 'not a number'
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['molecular_weight']);
    }

    public function test_cas_number_must_be_unique_per_company_excluding_current()
    {
        // Create another compound
        $anotherCompound = Compound::create([
            'name' => 'Another Compound',
            'description' => 'Another Description',
            'compoundclass_id' => $this->compoundClass->id,
            'compoundsubclass_id' => $this->compoundSubclass->id,
            'casregistrynumber' => '789-01-2',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id,
            'cas_number' => '789-01-2' // Try to use the same CAS number as another compound
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['cas_number']);
    }

    public function test_cas_number_can_be_same_as_current_compound()
    {
        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => $this->compoundClass->id,
            'cas_number' => '123-45-6' // Same CAS number as current compound
        ];

        $response = $this->putJson("/api/v1/compound/{$this->compound->id}", $data);

        $response->assertStatus(200); // Should pass validation
    }
} 