<?php

namespace Tests\Feature\Controllers;

use App\Models\Compound;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CompoundControllerTest extends TestCase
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
        
        // Create required compound classes and subclasses for testing
        \App\Models\CompoundClass::create([
            'id' => 1,
            'name' => 'Test Class',
            'uid' => 'test-class-uid',
            'description' => 'Test Class Description',
            'ownercompany' => 1,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false
        ]);
        
        \App\Models\CompoundSubclass::create([
            'id' => 1,
            'name' => 'Test Subclass',
            'uid' => 'test-subclass-uid',
            'description' => 'Test Subclass Description',
            'compoundclass_id' => 1,
            'ownercompany' => 1,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false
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

    public function test_can_get_compounds_list()
    {
        // Create some test compounds
        Compound::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', '/api/v1/compound');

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

    public function test_returns_no_content_when_no_compounds()
    {
        $response = $this->authenticatedRequest('getJson', '/api/v1/compound');

        $response->assertStatus(204);
        // No content responses don't have JSON body
    }

    public function test_can_create_compound()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'compound_class_id' => 1,
            'compound_subclass_id' => 1,
            'cas_number' => '123-45-6',
            'abusepotential' => false
        ];

        $response = $this->authenticatedRequest('postJson', '/api/v1/compound', $data);

        $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'message' => 'Compound created successfully',
                    'data' => [
                        'id' => 1
                    ]
                ]);

        $this->assertDatabaseHas('compounds', [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'ownercompany' => $this->user->company_id
        ]);
    }

    public function test_validates_required_fields_on_create()
    {
        $response = $this->authenticatedRequest('postJson', '/api/v1/compound', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name', 'description', 'compound_class_id']);
    }

    public function test_validates_name_uniqueness_on_create()
    {
        // Create an existing compound
        Compound::factory()->create([
            'name' => 'Existing Compound',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Existing Compound',
            'description' => 'Test Description',
            'compound_class_id' => 1,
            'compound_subclass_id' => 1,
            'cas_number' => '123-45-6',
            'abusepotential' => false
        ];

        $response = $this->authenticatedRequest('postJson', '/api/v1/compound', $data);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_can_get_specific_compound()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', "/api/v1/compound/{$compound->id}");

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

    public function test_returns_not_found_for_nonexistent_compound()
    {
        $response = $this->authenticatedRequest('getJson', '/api/v1/compound/999');

        $response->assertStatus(404)
                ->assertJson([
                    'success' => false,
                    'error' => 'This model not found'
                ]);
    }

    public function test_can_update_compound()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => 1,
            'compound_subclass_id' => 1,
            'cas_number' => '456-78-9',
            'abusepotential' => true
        ];

        $response = $this->authenticatedRequest('putJson', "/api/v1/compound/{$compound->id}", $data);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Compound updated successfully'
                ]);
    }

    public function test_can_delete_compound()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('deleteJson', "/api/v1/compound/{$compound->id}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Compound deleted successfully'
                ]);
    }

    public function test_unauthorized_user_cannot_access_endpoints()
    {
        $user = User::factory()->create(['company_id' => 1]);
        // No role assigned, or assign a role that doesn't have permission
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid_token', // Use an invalid token or no token
        ])->getJson('/api/v1/compound');

        $response->assertStatus(401); // JWT middleware returns 401 for invalid tokens
    }
} 