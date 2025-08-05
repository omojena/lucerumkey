<?php

namespace Tests\Feature\Controllers;

use App\Models\AnalysisRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AnalysisRequestControllerTest extends TestCase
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
        
        $this->user = User::factory()->create(['company_id' => 1]);
        $this->user->assignRole('quality'); // Assign quality role for middleware access
        
        // Generate JWT token for the user
        $this->token = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($this->user);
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

    public function test_can_get_analysis_requests_list()
    {
        // Create some test analysis requests
        AnalysisRequest::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', '/api/v1/analysisrequest');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data',
                    'message',
                    'current_page',
                    'per_page',
                    'total',
                    'last_page',
                    'from',
                    'to'
                ])
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis requests retrieved successfully'
                ]);
    }

    public function test_returns_no_content_when_no_analysis_requests()
    {
        $response = $this->authenticatedRequest('getJson', '/api/v1/analysisrequest');

        $response->assertStatus(204)
                ->assertJson([
                    'success' => false,
                    'message' => 'No analysis requests available'
                ]);
    }

    public function test_can_create_analysis_request()
    {
        $data = [
            'study_id' => 1,
            'studyversion' => 2,
            'configuration' => 'Test configuration',
            'notes' => 'Test notes'
        ];

        $response = $this->authenticatedRequest('postJson', '/api/v1/analysisrequest', $data);

        $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis request created successfully'
                ])
                ->assertJsonStructure([
                    'success',
                    'data' => ['id'],
                    'message'
                ]);
    }

    public function test_validates_required_fields_on_create()
    {
        $response = $this->authenticatedRequest('postJson', '/api/v1/analysisrequest', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['study_id']);
    }

    public function test_can_get_specific_analysis_request()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', "/api/v1/analysisrequest/{$analysisRequest->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'id',
                        'study_id',
                        'studyversion',
                        'configuration',
                        'invalid',
                        'notes'
                    ]
                ]);
    }

    public function test_returns_404_for_nonexistent_analysis_request()
    {
        $response = $this->authenticatedRequest('getJson', '/api/v1/analysisrequest/999');

        $response->assertStatus(404)
                ->assertJson([
                    'success' => false,
                    'message' => 'Analysis request not found'
                ]);
    }

    public function test_can_update_analysis_request()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $updateData = [
            'configuration' => 'Updated configuration',
            'notes' => 'Updated notes',
            'invalid' => true
        ];

        $response = $this->authenticatedRequest('putJson', "/api/v1/analysisrequest/{$analysisRequest->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis request updated successfully'
                ])
                ->assertJsonStructure([
                    'success',
                    'data' => ['id'],
                    'message'
                ]);
    }

    public function test_can_delete_analysis_request()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('deleteJson', "/api/v1/analysisrequest/{$analysisRequest->id}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis request deleted successfully'
                ])
                ->assertJsonStructure([
                    'success',
                    'data' => ['id'],
                    'message'
                ]);
    }

    public function test_can_get_analysis_requests_by_study_id()
    {
        $studyId = 1;
        AnalysisRequest::factory()->count(2)->create([
            'study_id' => $studyId,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', "/api/v1/analysisrequest_bystudy/{$studyId}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis requests retrieved successfully'
                ])
                ->assertJsonStructure([
                    'success',
                    'data',
                    'message',
                    'current_page',
                    'per_page',
                    'total',
                    'last_page',
                    'from',
                    'to'
                ]);
    }

    public function test_can_get_all_study_ids()
    {
        AnalysisRequest::factory()->count(3)->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        AnalysisRequest::factory()->count(2)->create([
            'study_id' => 2,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $response = $this->authenticatedRequest('getJson', '/api/v1/analysisrequest_allstudy');

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Study IDs with analysis requests retrieved successfully'
                ])
                ->assertJsonStructure([
                    'success',
                    'data',
                    'message'
                ]);
    }

    public function test_unauthorized_access_returns_401()
    {
        $response = $this->getJson('/api/v1/analysisrequest');

        $response->assertStatus(401);
    }

    public function test_admin_user_can_see_all_companies_analysis_requests()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 2,
            'role' => 4
        ]);
        $adminUser->assignRole('quality'); // Assign quality role for middleware access
        $adminToken = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($adminUser);

        // Create analysis requests for different companies
        AnalysisRequest::factory()->create([
            'ownercompany' => 1,
            'is_deleted' => false
        ]);

        AnalysisRequest::factory()->create([
            'ownercompany' => 2,
            'is_deleted' => false
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->getJson('/api/v1/analysisrequest');

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $this->assertEquals(2, $responseData['total']); // Admin should see all analysis requests
    }

    public function test_normal_user_can_only_see_own_company_analysis_requests()
    {
        // Create normal user
        $normalUser = User::factory()->create([
            'company_id' => 1,
            'role' => 1
        ]);
        $normalUser->assignRole('quality'); // Assign quality role for middleware access
        $normalToken = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($normalUser);

        // Create analysis requests for different companies
        AnalysisRequest::factory()->create([
            'ownercompany' => 1,
            'is_deleted' => false
        ]);

        AnalysisRequest::factory()->create([
            'ownercompany' => 2,
            'is_deleted' => false
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $normalToken,
        ])->getJson('/api/v1/analysisrequest');

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $this->assertEquals(1, $responseData['total']); // Normal user should only see analysis requests from their company
    }
} 