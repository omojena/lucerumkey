<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Study;
use App\Models\ExperimentalCondition;
use App\Models\User;
use App\Models\Compound;
use App\Models\Dosage;
use App\Models\TimePoint;
use App\Models\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ExperimentalConditionTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $user;
    protected Study $study;
    protected Compound $compound;
    protected Dosage $dosage;
    protected TimePoint $timePoint;
    protected Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->company = Company::create([
            'companyname' => 'Test Company',
            'countryoforigin' => 'Test Country',
            'registeringcode' => 'TEST001',
            'createdby' => 1,
            'lastupdatedby' => 1,
            'is_deleted' => false,
        ]);
        
        $this->user = User::create([
            'name' => 'Test User',
            'username' => 'testuser',
            'firstname' => 'Test',
            'lastname' => 'User',
            'uid' => 'TEST001',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'company_id' => $this->company->id,
            'role' => 4, // Admin role for full permissions
        ]);
        
        // Create StudyDesign first since it's required
        $studyDesign = \App\Models\StudyDesign::create([
            'name' => 'Test Design',
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->study = Study::create([
            'name' => 'Test Study',
            'design_id' => $studyDesign->id,
            'ownercompany' => $this->company->id,
            'locked' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->compound = Compound::create([
            'name' => 'Test Compound',
            'abusepotential' => false,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->dosage = Dosage::create([
            'name' => 'Test Dosage',
            'level' => '10',
            'study_id' => $this->study->id,
            'compound_id' => $this->compound->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->timePoint = TimePoint::create([
            'name' => 'Test Time Point',
            'study_id' => $this->study->id,
            'index' => 1,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->group = Group::create([
            'name' => 'Test Group',
            'study_id' => $this->study->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->actingAs($this->user);
        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);
        
        // Debug: Print user and company information
        \Log::info('Test Setup - User ID: ' . $this->user->id . ', Company ID: ' . $this->user->company_id . ', Role: ' . $this->user->role);
        \Log::info('Test Setup - Company ID: ' . $this->company->id);
    }

    /**
     * @test
     */
    public function GetAll(): void
    {
        // Create a test experimental condition
        ExperimentalCondition::create([
            'dosage_id' => $this->dosage->id,
            'study_id' => $this->study->id,
            'timepoint_id' => $this->timePoint->id,
            'group_id' => $this->group->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/experimental');

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function CreatedExperimental(): void
    {
        $data = [
            'dosageid' => $this->dosage->id,
            'studyid' => $this->study->id,
            'timepointid' => $this->timePoint->id,
            'groupid' => $this->group->id,
        ];
        
        $response = $this->post('/api/v1/experimental', $data);

        $response->assertStatus(201);
    }

    /**
     * @test
     */
    public function GetExperimentalById(): void
    {
        $experimentalCondition = ExperimentalCondition::create([
            'dosage_id' => $this->dosage->id,
            'study_id' => $this->study->id,
            'timepoint_id' => $this->timePoint->id,
            'group_id' => $this->group->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/experimental/'.$experimentalCondition->id);

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function UpdateExperimental(): void
    {
        $experimentalCondition = ExperimentalCondition::create([
            'dosage_id' => $this->dosage->id,
            'study_id' => $this->study->id,
            'timepoint_id' => $this->timePoint->id,
            'group_id' => $this->group->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $data = [
            'dosageid' => $this->dosage->id,
            'studyid' => $this->study->id,
            'timepointid' => $this->timePoint->id,
            'groupid' => $this->group->id,
        ];
        
        $response = $this->put('/api/v1/experimental/'.$experimentalCondition->id, $data);

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function DeletedExperimental(): void
    {
        $experimentalCondition = ExperimentalCondition::create([
            'dosage_id' => $this->dosage->id,
            'study_id' => $this->study->id,
            'timepoint_id' => $this->timePoint->id,
            'group_id' => $this->group->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->put('/api/v1/experimental_delete/'.$experimentalCondition->id);

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function TestControllerDirectly(): void
    {
        // Create a test experimental condition
        $experimentalCondition = ExperimentalCondition::create([
            'dosage_id' => $this->dosage->id,
            'study_id' => $this->study->id,
            'timepoint_id' => $this->timePoint->id,
            'group_id' => $this->group->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        // Test direct access to the model
        $this->assertNotNull($experimentalCondition->id);
        $this->assertEquals($this->study->id, $experimentalCondition->study_id);
        
        // Test the relationship
        $this->assertNotNull($experimentalCondition->Study);
        $this->assertEquals($this->study->id, $experimentalCondition->Study->id);
    }

    /**
     * @test
     */
    public function TestServiceDirectly(): void
    {
        // Test the service directly
        $service = new \App\Services\ExperimentalConditionService();
        
        // Test creating an experimental condition
        $data = [
            'dosageid' => $this->dosage->id,
            'studyid' => $this->study->id,
            'timepointid' => $this->timePoint->id,
            'groupid' => $this->group->id,
            'ownercompany' => $this->company->id, // Add ownercompany explicitly
        ];
        
        $result = $service->createExperimentalCondition($data);
        $this->assertNotNull($result->id);
        $this->assertEquals($this->study->id, $result->study_id);
        $this->assertEquals($this->dosage->id, $result->dosage_id);
        
        // Test retrieving by ID
        $retrieved = $service->getExperimentalConditionById($result->id);
        $this->assertEquals($result->id, $retrieved->id);
        
        // Test updating
        $updateData = [
            'dosageid' => $this->dosage->id,
            'studyid' => $this->study->id,
            'timepointid' => $this->timePoint->id,
            'groupid' => $this->group->id,
            'ownercompany' => $this->company->id, // Add ownercompany explicitly
        ];
        
        $updated = $service->updateExperimentalCondition($result->id, $updateData);
        $this->assertEquals($result->id, $updated->id);
        
        // Test deleting
        $service->deleteExperimentalCondition($result->id);
        
        // Debug: Check if the record was actually soft deleted
        $deletedRecord = ExperimentalCondition::where('id', $result->id)->first();
        \Log::info('After delete - Record found: ' . ($deletedRecord ? 'YES' : 'NO'));
        if ($deletedRecord) {
            \Log::info('After delete - is_deleted: ' . ($deletedRecord->is_deleted ? 'true' : 'false'));
            \Log::info('After delete - ownercompany: ' . $deletedRecord->ownercompany);
        }
        
        // Verify it's soft deleted - this should throw ModelNotFoundException
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $service->getExperimentalConditionById($result->id);
    }

    /**
     * @test
     */
    public function TestBasicCreationAndRetrieval(): void
    {
        // Test basic creation without service
        $experimentalCondition = ExperimentalCondition::create([
            'dosage_id' => $this->dosage->id,
            'study_id' => $this->study->id,
            'timepoint_id' => $this->timePoint->id,
            'group_id' => $this->group->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        $this->assertNotNull($experimentalCondition->id);
        
        // Test basic retrieval without service
        $retrieved = ExperimentalCondition::where('id', $experimentalCondition->id)
                                        ->where('is_deleted', false)
                                        ->first();
        
        $this->assertNotNull($retrieved);
        $this->assertEquals($experimentalCondition->id, $retrieved->id);
        $this->assertEquals($this->company->id, $retrieved->ownercompany);
        
        // Test that the service can find it
        $service = new \App\Services\ExperimentalConditionService();
        $serviceResult = $service->getExperimentalConditionById($experimentalCondition->id);
        
        $this->assertEquals($experimentalCondition->id, $serviceResult->id);
    }

    /**
     * @test
     */
    public function TestServiceWithCorrectData(): void
    {
        $service = new \App\Services\ExperimentalConditionService();
        
        $data = [
            'dosageid' => $this->dosage->id,
            'studyid' => $this->study->id,
            'timepointid' => $this->timePoint->id,
            'groupid' => $this->group->id,
        ];
        
        try {
            // Test creation
            $result = $service->createExperimentalCondition($data);
            $this->assertNotNull($result->id);
            $this->assertEquals($this->study->id, $result->study_id);
            $this->assertEquals($this->dosage->id, $result->dosage_id);
            
            // Test retrieval
            $retrieved = $service->getExperimentalConditionById($result->id);
            $this->assertEquals($result->id, $retrieved->id);
            
        } catch (\Exception $e) {
            $this->fail('Service test failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        }
    }

    /**
     * @test
     */
    public function TestDataValidation(): void
    {
        $data = [
            'dosageid' => $this->dosage->id,
            'studyid' => $this->study->id,
            'timepointid' => $this->timePoint->id,
            'groupid' => $this->group->id,
        ];
        
        // Test that the controller receives the correct data
        $response = $this->post('/api/v1/experimental', $data);
        
        // Log the response for debugging
        \Log::info('Controller Response: ' . $response->getContent());
        \Log::info('Response Status: ' . $response->getStatusCode());
        
        // Even if it fails, we want to see what the error is
        if ($response->getStatusCode() !== 201) {
            $this->fail('Controller failed with status ' . $response->getStatusCode() . ': ' . $response->getContent());
        }
    }
}
