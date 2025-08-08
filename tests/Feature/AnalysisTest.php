<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\Company;
use App\Models\Study;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AnalysisTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;
    protected Study $study;
    protected AnalysisRequest $analysisRequest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);

        $this->company = Company::factory()->create();
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1 // Regular user
        ]);
        $this->actingAs($this->user);

        $this->study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
        ]);

        $this->analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
        ]);
    }

    public function test_can_get_all_analyses(): void
    {
        // Create 3 analyses with distinct analysis requests
        for ($i = 0; $i < 3; $i++) {
            $req = AnalysisRequest::factory()->create([
                'ownercompany' => $this->company->id,
                'study_id' => $this->study->id
            ]);
            Analysis::factory()->create([
                'ownercompany' => $this->company->id,
                'request_id' => $req->id,
            ]);
        }

        $response = $this->getJson('/api/v1/analysis');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'data' => [
                             '*' => ['id', 'requestid', 'notes', 'state', 'createdby', 'ownercompany', 'lastupdatedby']
                         ]
                     ]
                 ]);
    }

    public function test_can_create_analysis(): void
    {
        $data = [
            'requestid' => $this->analysisRequest->id,
            'state' => 'Draft',
            'notes' => 'Test analysis notes',
        ];

        $response = $this->postJson('/api/v1/analysis', $data);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                 ]);

        $this->assertDatabaseHas('analyses', [
            'request_id' => $this->analysisRequest->id,
            'state' => 'Draft',
            'notes' => 'Test analysis notes',
            'ownercompany' => $this->company->id,
        ]);
    }

    public function test_can_get_analysis_by_id(): void
    {
        $analysis = Analysis::factory()->create([
            'ownercompany' => $this->company->id,
            'request_id' => $this->analysisRequest->id,
        ]);

        $response = $this->getJson('/api/v1/analysis/' . $analysis->id);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ])
                 ->assertJsonPath('data.0.id', $analysis->id);
    }

    public function test_can_update_analysis(): void
    {
        $analysis = Analysis::factory()->create([
            'ownercompany' => $this->company->id,
            'request_id' => $this->analysisRequest->id,
        ]);

        $newAnalysisRequest = AnalysisRequest::factory()->create([
            'ownercompany' => $this->company->id,
            'study_id' => $this->study->id,
        ]);

        $data = [
            'requestid' => $newAnalysisRequest->id,
            'state' => 'Completed',
            'notes' => 'Updated notes',
        ];

        $response = $this->putJson('/api/v1/analysis/' . $analysis->id, $data);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ]);

        $this->assertDatabaseHas('analyses', [
            'id' => $analysis->id,
            'request_id' => $newAnalysisRequest->id,
            'state' => 'Completed',
            'notes' => 'Updated notes',
        ]);
    }

    public function test_can_soft_delete_analysis(): void
    {
        $analysis = Analysis::factory()->create([
            'ownercompany' => $this->company->id,
            'request_id' => $this->analysisRequest->id,
        ]);

        $response = $this->putJson('/api/v1/analysis_delete/' . $analysis->id);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ]);

        $this->assertDatabaseHas('analyses', [
            'id' => $analysis->id,
            'is_deleted' => true,
        ]);
    }

    public function test_validation_fails_on_create_missing_required_fields(): void
    {
        $response = $this->postJson('/api/v1/analysis', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['requestid', 'state']);
    }

    public function test_validation_fails_on_create_with_invalid_request_id(): void
    {
        $data = [
            'requestid' => 9999,
            'state' => 'Draft',
        ];

        $response = $this->postJson('/api/v1/analysis', $data);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['requestid']);
    }

    public function test_validation_fails_on_create_with_duplicate_request_id(): void
    {
        Analysis::factory()->create([
            'ownercompany' => $this->company->id,
            'request_id' => $this->analysisRequest->id,
            'is_deleted' => false,
        ]);

        $data = [
            'requestid' => $this->analysisRequest->id,
            'state' => 'Draft',
        ];

        $response = $this->postJson('/api/v1/analysis', $data);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['requestid']);
    }

    public function test_can_get_analyses_by_study_id(): void
    {
        // Create two analyses tied to the same study, each with unique request
        for ($i = 0; $i < 2; $i++) {
            $req = AnalysisRequest::factory()->create([
                'ownercompany' => $this->company->id,
                'study_id' => $this->study->id
            ]);
            Analysis::factory()->create([
                'ownercompany' => $this->company->id,
                'request_id' => $req->id,
            ]);
        }

        // Another study/company
        $otherCompany = Company::factory()->create();
        $otherStudy = Study::factory()->create(['ownercompany' => $otherCompany->id]);
        $otherReq = AnalysisRequest::factory()->create(['ownercompany' => $otherCompany->id, 'study_id' => $otherStudy->id]);
        Analysis::factory()->create([
            'ownercompany' => $otherCompany->id,
            'request_id' => $otherReq->id,
        ]);

        $response = $this->getJson('/api/v1/analysis_by_study/' . $this->study->id);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'data' => [
                             '*' => ['id', 'requestid', 'notes', 'state', 'createdby', 'ownercompany', 'lastupdatedby']
                         ]
                     ]
                 ])
                 ->assertJsonCount(2, 'data.data');
    }

    public function test_can_get_analyses_by_analysis_request_id(): void
    {
        $analysis = Analysis::factory()->create([
            'ownercompany' => $this->company->id,
            'request_id' => $this->analysisRequest->id,
        ]);

        $otherAnalysisRequest = AnalysisRequest::factory()->create([
            'ownercompany' => $this->company->id,
            'study_id' => $this->study->id,
        ]);
        Analysis::factory()->create([
            'ownercompany' => $this->company->id,
            'request_id' => $otherAnalysisRequest->id,
        ]);

        $response = $this->getJson('/api/v1/analysis_by_analysisrequest/' . $this->analysisRequest->id);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'data' => [
                             '*' => ['id', 'requestid', 'notes', 'state', 'createdby', 'ownercompany', 'lastupdatedby']
                         ]
                     ]
                 ])
                 ->assertJsonCount(1, 'data.data')
                 ->assertJsonFragment(['id' => $analysis->id]);
    }
}
