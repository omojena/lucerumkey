<?php

namespace Tests\Feature\Controllers;

use App\Models\Specie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SpecieControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        // Create roles if they don't exist
        if (!\Spatie\Permission\Models\Role::where('name', 'admin')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        }
        if (!\Spatie\Permission\Models\Role::where('name', 'quality')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'quality']);
        }
        
        // Create a test user with admin role
        $this->user = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role (role == 4)
        ]);
        
        // Generate JWT token for the user
        $this->token = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($this->user);
        
        // Create UserToken record (required by JwtMiddleware)
        \App\Models\UserToken::create([
            'user_id' => $this->user->id,
            'token' => $this->token,
        ]);
    }

    /**
     * Helper method to make authenticated requests
     */
    protected function authenticatedRequest($method, $url, $data = [])
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->$method($url, $data);
    }

    public function test_can_get_species_list()
    {
        // Create some test species
        Specie::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', '/api/v1/specie');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'description',
                            'created_at',
                            'updated_at'
                        ]
                    ],
                    'current_page',
                    'per_page',
                    'total',
                    'last_page',
                    'from',
                    'to'
                ]);
    }

    public function test_returns_no_content_when_no_species()
    {
        $response = $this->authenticatedRequest('getJson', '/api/v1/specie');

        $response->assertStatus(204);
        // No content responses don't have JSON body
    }

    public function test_can_create_species()
    {
        $data = [
            'name' => 'Test Species',
            'description' => 'Test Description'
        ];

        $response = $this->authenticatedRequest('postJson', '/api/v1/specie', $data);

        $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'message' => 'Species created successfully',
                    'data' => [
                        'id' => 1
                    ]
                ]);

        $this->assertDatabaseHas('species', [
            'name' => 'Test Species',
            'description' => 'Test Description',
            'ownercompany' => $this->user->company_id
        ]);
    }

    public function test_validates_required_fields_on_create()
    {
        $response = $this->authenticatedRequest('postJson', '/api/v1/specie', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name', 'description']);
    }

    public function test_validates_name_uniqueness_on_create()
    {
        // Create existing species
        Specie::factory()->create([
            'name' => 'Existing Species',
            'ownercompany' => $this->user->company_id
        ]);

        $data = [
            'name' => 'Existing Species',
            'description' => 'Test Description'
        ];

        $response = $this->authenticatedRequest('postJson', '/api/v1/specie', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_can_get_specific_species()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', "/api/v1/specie/{$specie->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'id',
                        'name',
                        'description',
                        'created_at',
                        'updated_at'
                    ]
                ]);
    }

    public function test_returns_not_found_for_nonexistent_species()
    {
        $response = $this->authenticatedRequest('getJson', '/api/v1/specie/999');

        $response->assertStatus(404)
                ->assertJson([
                    'success' => false,
                    'error' => 'This model not found'
                ]);
    }

    public function test_can_update_species()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Species',
            'description' => 'Updated Description'
        ];

        $response = $this->authenticatedRequest('putJson', "/api/v1/specie/{$specie->id}", $data);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Species updated successfully'
                ]);

        $this->assertDatabaseHas('species', [
            'id' => $specie->id,
            'name' => 'Updated Species',
            'description' => 'Updated Description'
        ]);
    }

    public function test_can_delete_species()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('deleteJson', "/api/v1/specie/{$specie->id}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Species deleted successfully'
                ]);

        $this->assertDatabaseHas('species', [
            'id' => $specie->id,
            'is_deleted' => true
        ]);
    }

    public function test_unauthorized_user_cannot_access_endpoints()
    {
        $user = User::factory()->create(['company_id' => 1]);
        // No role assigned, or assign a role that doesn't have permission
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid_token', // Use an invalid token or no token
        ])->getJson('/api/v1/specie');

        $response->assertStatus(401); // JWT middleware returns 401 for invalid tokens
    }
} 