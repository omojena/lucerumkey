<?php

namespace Tests\Feature;

use App\Models\Strain;
use App\Models\Specie;
use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\Auth;

class StrainTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;
    protected Specie $specie;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        // Create test company
        $this->company = Company::factory()->create();
        
        // Create test user
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1 // Regular user
        ]);
        
        // Create test specie
        $this->specie = Specie::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);
        
        $this->actingAs($this->user);
    }

    /**
     * @test
     */
    public function can_get_all_strains(): void
    {
        // Create test strains
        Strain::factory()->count(3)->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->get('/api/v1/strain');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'data' => [
                            '*' => [
                                'id',
                                'name',
                                'specie_id',
                                'created_at',
                                'updated_at'
                            ]
                        ],
                        'current_page',
                        'per_page',
                        'total'
                    ],
                    'message'
                ]);
    }

    /**
     * @test
     */
    public function can_create_strain(): void
    {
        $data = [
            'name' => 'Test Strain',
            'specie_id' => $this->specie->id
        ];

        $response = $this->post('/api/v1/strain', $data);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'strain',
                        'data' => [
                            'id',
                            'name',
                            'specie_id',
                            'created_at',
                            'updated_at'
                        ]
                    ],
                    'message'
                ]);

        $this->assertDatabaseHas('strains', [
            'name' => 'Test Strain',
            'specie_id' => $this->specie->id,
            'ownercompany' => $this->company->id
        ]);
    }

    /**
     * @test
     */
    public function can_create_strain_without_specie(): void
    {
        $data = [
            'name' => 'Test Strain'
        ];

        $response = $this->post('/api/v1/strain', $data);

        $response->assertStatus(201);

        $this->assertDatabaseHas('strains', [
            'name' => 'Test Strain',
            'specie_id' => null,
            'ownercompany' => $this->company->id
        ]);
    }

    /**
     * @test
     */
    public function cannot_create_strain_with_duplicate_name(): void
    {
        // Create existing strain
        Strain::factory()->create([
            'name' => 'Existing Strain',
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Existing Strain'
        ];

        $response = $this->post('/api/v1/strain', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    /**
     * @test
     */
    public function can_get_strain_by_id(): void
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false,
            'specie_id' => $this->specie->id
        ]);

        $response = $this->get('/api/v1/strain/' . $strain->id);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id',
                        'name',
                        'specie_id',
                        'created_at',
                        'updated_at'
                    ],
                    'message'
                ]);
    }

    /**
     * @test
     */
    public function returns_404_for_nonexistent_strain(): void
    {
        $response = $this->get('/api/v1/strain/999');

        $response->assertStatus(404);
    }

    /**
     * @test
     */
    public function can_update_strain(): void
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false,
            'specie_id' => $this->specie->id
        ]);

        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $this->specie->id
        ];

        $response = $this->put('/api/v1/strain/' . $strain->id, $data);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'strain',
                        'data' => [
                            'id',
                            'name',
                            'specie_id',
                            'created_at',
                            'updated_at'
                        ]
                    ],
                    'message'
                ]);

        $this->assertDatabaseHas('strains', [
            'id' => $strain->id,
            'name' => 'Updated Strain'
        ]);
    }

    /**
     * @test
     */
    public function cannot_update_strain_with_duplicate_name(): void
    {
        // Create two strains
        $strain1 = Strain::factory()->create([
            'name' => 'Strain 1',
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $strain2 = Strain::factory()->create([
            'name' => 'Strain 2',
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Strain 1' // Try to use name from strain1
        ];

        $response = $this->put('/api/v1/strain/' . $strain2->id, $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    /**
     * @test
     */
    public function can_delete_strain(): void
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->delete('/api/v1/strain/' . $strain->id);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'strain'
                    ],
                    'message'
                ]);

        $this->assertDatabaseHas('strains', [
            'id' => $strain->id,
            'is_deleted' => true
        ]);
    }

    /**
     * @test
     */
    public function returns_404_when_deleting_nonexistent_strain(): void
    {
        $response = $this->delete('/api/v1/strain/999');

        $response->assertStatus(404);
    }

    /**
     * @test
     */
    public function validation_requires_name_field(): void
    {
        $response = $this->post('/api/v1/strain', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    /**
     * @test
     */
    public function validation_requires_valid_specie_id(): void
    {
        $data = [
            'name' => 'Test Strain',
            'specie_id' => 999 // Non-existent specie
        ];

        $response = $this->post('/api/v1/strain', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['specie_id']);
    }

    /**
     * @test
     */
    public function company_filter_works_correctly(): void
    {
        // Create strain for different company
        $otherCompany = Company::factory()->create();
        $otherStrain = Strain::factory()->create([
            'ownercompany' => $otherCompany->id,
            'is_deleted' => false
        ]);

        // Create strain for current company
        $currentStrain = Strain::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->get('/api/v1/strain');

        $response->assertStatus(200);
        
        $responseData = $response->json('data.data');
        $strainIds = collect($responseData)->pluck('id')->toArray();
        
        // Should only see strain from current company
        $this->assertContains($currentStrain->id, $strainIds);
        $this->assertNotContains($otherStrain->id, $strainIds);
    }
}
