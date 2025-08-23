<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Study;
use App\Models\TimePoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TimePointTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $user;
    protected Study $study;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->company = Company::factory()->create();
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 4, // Admin role for full permissions
        ]);
        
        $this->study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'locked' => false,
        ]);
        
        $this->actingAs($this->user);
        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);
    }

    /**
     * @test
     */
    public function GetAll(): void
    {
        // Create a test time point
        TimePoint::create([
            'name' => 'Test Time Point',
            'study_id' => $this->study->id,
            'index' => 1,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/timepoint');

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function CreatedTimepoint(): void
    {
        $data = [
            'name' => 'Test Time Point',
            'studyid' => $this->study->id,
            'ownercompany' => $this->company->id,
        ];
        
        $response = $this->post('/api/v1/timepoint', $data);

        $response->assertStatus(201);
    }

    /**
     * @test
     */
    public function GetTimepointById(): void
    {
        $timePoint = TimePoint::create([
            'name' => 'Test Time Point',
            'study_id' => $this->study->id,
            'index' => 1,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/timepoint/'.$timePoint->id);

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function UpdateTimepoint(): void
    {
        $timePoint = TimePoint::create([
            'name' => 'Test Time Point',
            'study_id' => $this->study->id,
            'index' => 1,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $data = [
            'name' => 'Updated Time Point',
            'studyid' => $this->study->id,
            'ownercompany' => $this->company->id,
        ];
        
        $response = $this->put('/api/v1/timepoint/'.$timePoint->id, $data);

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function DeletedTimepoint(): void
    {
        $timePoint = TimePoint::create([
            'name' => 'Test Time Point',
            'study_id' => $this->study->id,
            'index' => 1,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->put('/api/v1/timepoint_delete/'.$timePoint->id);

        $response->assertStatus(200);
    }
}
