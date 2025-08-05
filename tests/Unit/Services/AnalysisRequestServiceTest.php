<?php

namespace Tests\Unit\Services;

use App\Models\AnalysisRequest;
use App\Models\User;
use App\Services\AnalysisRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AnalysisRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AnalysisRequestService $analysisRequestService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->analysisRequestService = new AnalysisRequestService();
        $this->user = User::factory()->create([
            'company_id' => 1,
        ]);

        Auth::login($this->user);
    }

    public function test_get_all_analysis_requests()
    {
        // Create test analysis requests with direct IDs
        AnalysisRequest::factory()->count(3)->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->getAllAnalysisRequests();

        $this->assertCount(3, $result);
        $this->assertEquals(3, $result->total());
    }

    public function test_get_analysis_request_by_id()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->getAnalysisRequestById($analysisRequest->id);

        $this->assertNotNull($result);
        $this->assertEquals($analysisRequest->id, $result->id);
    }

    public function test_get_analysis_request_by_id_not_found()
    {
        $result = $this->analysisRequestService->getAnalysisRequestById(999);

        $this->assertNull($result);
    }

    public function test_create_analysis_request()
    {
        $data = [
            'study_id' => 1,
            'studyversion' => 2,
            'configuration' => 'Test configuration',
            'notes' => 'Test notes'
        ];

        $result = $this->analysisRequestService->createAnalysisRequest($data, $this->user);

        $this->assertNotNull($result);
        $this->assertEquals($data['study_id'], $result->study_id);
        $this->assertEquals($data['studyversion'], $result->studyversion);
        $this->assertEquals($data['configuration'], $result->configuration);
        $this->assertEquals($data['notes'], $result->notes);
        $this->assertEquals($this->user->id, $result->createdby);
        $this->assertEquals($this->user->company_id, $result->ownercompany);
    }

    public function test_update_analysis_request()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $updateData = [
            'configuration' => 'Updated configuration',
            'notes' => 'Updated notes',
            'invalid' => true
        ];

        $result = $this->analysisRequestService->updateAnalysisRequest($analysisRequest, $updateData, $this->user);

        $this->assertEquals($updateData['configuration'], $result->configuration);
        $this->assertEquals($updateData['notes'], $result->notes);
        $this->assertEquals($updateData['invalid'], $result->invalid);
        $this->assertEquals($this->user->id, $result->lastupdatedby);
    }

    public function test_delete_analysis_request()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->deleteAnalysisRequest($analysisRequest, $this->user);

        $this->assertTrue($result);
        
        // Debug: Check the actual value
        $freshAnalysisRequest = $analysisRequest->fresh();
        $this->assertEquals(1, $freshAnalysisRequest->is_deleted, "Expected is_deleted to be 1, but got: " . var_export($freshAnalysisRequest->is_deleted, true));
    }

    public function test_get_by_study_id()
    {
        $studyId = 1;
        AnalysisRequest::factory()->count(2)->create([
            'study_id' => $studyId,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->getByStudyId($studyId);

        $this->assertCount(2, $result);
        $this->assertEquals(2, $result->total());
    }

    public function test_get_all_study_ids()
    {
        AnalysisRequest::factory()->count(3)->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        AnalysisRequest::factory()->count(2)->create([
            'study_id' => 2,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->getAllStudyIds();

        $this->assertCount(2, $result); // Should return unique study IDs
        $this->assertContains(1, $result->pluck('study_id'));
        $this->assertContains(2, $result->pluck('study_id'));
    }

    public function test_exists()
    {
        $analysisRequest = AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->exists($analysisRequest->id);

        $this->assertTrue($result);
    }

    public function test_exists_not_found()
    {
        $result = $this->analysisRequestService->exists(999);

        $this->assertFalse($result);
    }

    public function test_get_by_company()
    {
        $companyId = 1;
        AnalysisRequest::factory()->count(3)->create([
            'study_id' => 1,
            'ownercompany' => $companyId,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->analysisRequestService->getByCompany($companyId);

        $this->assertCount(3, $result);
    }

    public function test_admin_user_can_see_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 2,
            'role' => 4
        ]);

        // Create analysis requests for different companies
        AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => 1,
            'is_deleted' => false,
            'createdby' => $adminUser->id,
            'lastupdatedby' => $adminUser->id
        ]);

        AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => 2,
            'is_deleted' => false,
            'createdby' => $adminUser->id,
            'lastupdatedby' => $adminUser->id
        ]);

        Auth::login($adminUser);

        $result = $this->analysisRequestService->getAllAnalysisRequests();

        // Admin should see all analysis requests
        $this->assertCount(2, $result);
    }

    public function test_normal_user_can_only_see_own_company()
    {
        // Create normal user
        $normalUser = User::factory()->create([
            'company_id' => 1,
            'role' => 1
        ]);

        // Create analysis requests for different companies
        AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => 1,
            'is_deleted' => false,
            'createdby' => $normalUser->id,
            'lastupdatedby' => $normalUser->id
        ]);

        AnalysisRequest::factory()->create([
            'study_id' => 1,
            'ownercompany' => 2,
            'is_deleted' => false,
            'createdby' => $normalUser->id,
            'lastupdatedby' => $normalUser->id
        ]);

        Auth::login($normalUser);

        $result = $this->analysisRequestService->getAllAnalysisRequests();

        // Normal user should only see analysis requests from their company
        $this->assertCount(1, $result);
    }
} 