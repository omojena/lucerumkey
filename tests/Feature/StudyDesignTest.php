<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\StudyDesign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class StudyDesignTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1,
        ]);
        $this->actingAs($this->user);
        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);
    }

    public function test_can_list_study_designs(): void
    {
        StudyDesign::factory()->count(3)->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/studydesign');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data', 'links', 'meta' => ['current_page','per_page','total','last_page']
                ],
            ]);
    }

    public function test_returns_no_content_when_no_study_designs(): void
    {
        $response = $this->getJson('/api/v1/studydesign');
        $response->assertStatus(204);
    }

    public function test_can_create_study_design(): void
    {
        $payload = [
            'name' => 'Design '.uniqid(),
        ];

        $response = $this->postJson('/api/v1/studydesign', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('study_designs', [
            'name' => $payload['name'],
        ]);
    }

    public function test_can_show_study_design(): void
    {
        $design = StudyDesign::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/studydesign/'.$design->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_can_update_study_design(): void
    {
        $design = StudyDesign::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $payload = [
            'name' => 'Updated '.$design->name,
        ];

        $response = $this->putJson('/api/v1/studydesign/'.$design->id, $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('study_designs', [
            'id' => $design->id,
            'name' => $payload['name'],
        ]);
    }

    public function test_can_delete_study_design(): void
    {
        $design = StudyDesign::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->putJson('/api/v1/studydesign_delete/'.$design->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals(1, (int) $design->fresh()->is_deleted);
    }

    public function test_validation_fails_without_name_on_create(): void
    {
        $response = $this->postJson('/api/v1/studydesign', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
}
