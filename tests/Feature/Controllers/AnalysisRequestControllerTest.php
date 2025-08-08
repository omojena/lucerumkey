<?php

namespace Tests\Feature\Controllers;

use App\Models\AnalysisRequest;
use App\Models\Study;
use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AnalysisRequestControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Study $study;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        // Create company to satisfy users.company_id FK
        $this->company = Company::factory()->create();

        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1,
        ]);
        $this->actingAs($this->user);

        // Create a study to satisfy exists validation
        $this->study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
        ]);
    }

    protected function bypassJwt(): void
    {
        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);
    }

    public function test_can_get_analysis_requests_list()
    {
        $this->bypassJwt();

        AnalysisRequest::factory()->count(3)->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->getJson('/api/v1/analysisrequest');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'data',
                        'links',
                        'meta' => ['current_page','per_page','total','last_page']
                    ],
                    'message',
                ])
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis requests retrieved successfully'
                ]);
    }

    public function test_returns_no_content_when_no_analysis_requests()
    {
        $this->bypassJwt();

        $response = $this->getJson('/api/v1/analysisrequest');

        $response->assertStatus(204);
    }

    public function test_can_create_analysis_request()
    {
        $this->bypassJwt();

        $data = [
            'study_id' => $this->study->id,
            'studyversion' => 2,
            'configuration' => 'Test configuration',
            'notes' => 'Test notes'
        ];

        $response = $this->postJson('/api/v1/analysisrequest', $data);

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
        $this->bypassJwt();

        $response = $this->postJson('/api/v1/analysisrequest', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['study_id']);
    }

    public function test_can_get_specific_analysis_request()
    {
        $this->bypassJwt();

        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->getJson('/api/v1/analysisrequest/'.$analysisRequest->id);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id',
                        'studyid',
                        'studyversion',
                        'configuration',
                        'invalid',
                        'notes'
                    ]
                ]);
    }

    public function test_returns_404_for_nonexistent_analysis_request()
    {
        $this->bypassJwt();

        $response = $this->getJson('/api/v1/analysisrequest/999');

        $response->assertStatus(404);
    }

    public function test_can_update_analysis_request()
    {
        $this->bypassJwt();

        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $updateData = [
            'configuration' => 'Updated configuration',
            'notes' => 'Updated notes',
            'invalid' => true
        ];

        $response = $this->putJson('/api/v1/analysisrequest/'.$analysisRequest->id, $updateData);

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
        $this->bypassJwt();

        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->deleteJson('/api/v1/analysisrequest/'.$analysisRequest->id);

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
        $this->bypassJwt();

        $studyId = $this->study->id;
        AnalysisRequest::factory()->count(2)->create([
            'study_id' => $studyId,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->getJson('/api/v1/analysisrequest_bystudy/'.$studyId);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Analysis requests retrieved successfully'
                ])
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'data',
                        'links',
                        'meta' => ['current_page','per_page','total','last_page']
                    ],
                    'message'
                ]);
    }

    public function test_can_get_all_study_ids()
    {
        $this->bypassJwt();

        AnalysisRequest::factory()->count(3)->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $response = $this->getJson('/api/v1/analysisrequest_allstudy');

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
        // Do not bypass JWT and do not act as user via token header
        $response = $this->getJson('/api/v1/analysisrequest');

        $response->assertStatus(401);
    }

    public function test_admin_user_can_see_all_companies_analysis_requests()
    {
        $this->bypassJwt();

        $adminCompany = Company::factory()->create();
        $adminUser = User::factory()->create([
            'company_id' => $adminCompany->id,
            'role' => 4
        ]);

        AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $adminCompany->id,
            'is_deleted' => false
        ]);

        $this->actingAs($adminUser);

        $response = $this->getJson('/api/v1/analysisrequest');

        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals(2, $responseData['data']['meta']['total']);
    }

    public function test_normal_user_can_only_see_own_company_analysis_requests()
    {
        $this->bypassJwt();

        $normalCompany = Company::factory()->create();
        $normalUser = User::factory()->create([
            'company_id' => $normalCompany->id,
            'role' => 1
        ]);

        AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $normalCompany->id,
            'is_deleted' => false
        ]);

        AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $this->actingAs($normalUser);

        $response = $this->getJson('/api/v1/analysisrequest');

        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals(1, $responseData['data']['meta']['total']);
    }
} 