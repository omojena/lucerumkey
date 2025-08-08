<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\StudyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class StudyTypeTest extends TestCase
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

    public function test_can_list_study_types(): void
    {
        StudyType::factory()->count(3)->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/studytype');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data', 'links', 'meta' => ['current_page','per_page','total','last_page']
                ],
            ]);
    }

    public function test_returns_no_content_when_no_study_types(): void
    {
        $response = $this->getJson('/api/v1/studytype');
        $response->assertStatus(204);
    }

    public function test_can_create_study_type(): void
    {
        $payload = [
            'name' => 'Toxicology '.uniqid(),
            'target_activity' => json_encode([]),
        ];

        $response = $this->postJson('/api/v1/studytype', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('study_types', [
            'name' => $payload['name'],
            'is_deleted' => false,
        ]);
    }

    public function test_can_show_study_type(): void
    {
        $studyType = StudyType::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/studytype/'.$studyType->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_can_update_study_type(): void
    {
        $studyType = StudyType::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $payload = [
            'name' => 'Updated '.$studyType->name,
            'target_activity' => json_encode([]),
        ];

        $response = $this->putJson('/api/v1/studytype/'.$studyType->id, $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('study_types', [
            'id' => $studyType->id,
            'name' => $payload['name'],
        ]);
    }

    public function test_can_delete_study_type(): void
    {
        $studyType = StudyType::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->putJson('/api/v1/studytype_delete/'.$studyType->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals(1, (int) $studyType->fresh()->is_deleted);
    }

    public function test_validation_fails_without_name_on_create(): void
    {
        $response = $this->postJson('/api/v1/studytype', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
}
