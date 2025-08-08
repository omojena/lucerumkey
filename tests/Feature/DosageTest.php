<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Compound;
use App\Models\DoseRoute;
use App\Models\LevelUnit;
use App\Models\Study;
use App\Models\Dosage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class DosageTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;
    protected Study $study;
    protected DoseRoute $route;
    protected Compound $compound;
    protected LevelUnit $levelUnit;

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

        $this->study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'locked' => false,
        ]);
        $this->route = DoseRoute::factory()->create([
            'name' => $this->faker->unique()->word(),
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        $this->compound = Compound::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        $this->levelUnit = LevelUnit::factory()->create([
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
    }

    public function test_can_list_dosages(): void
    {
        Dosage::factory()->count(3)->create([
            'study_id' => $this->study->id,
            'route_id' => $this->route->id,
            'compound_id' => $this->compound->id,
            'levelunit_id' => $this->levelUnit->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/dosage');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data', 'links', 'meta' => ['current_page','per_page','total','last_page']
                ],
            ]);
    }

    public function test_returns_no_content_when_no_dosages(): void
    {
        $response = $this->getJson('/api/v1/dosage');
        $response->assertStatus(204);
    }

    public function test_can_create_dosage(): void
    {
        $payload = [
            'studyid' => $this->study->id,
            'routeid' => $this->route->id,
            'compoundid' => $this->compound->id,
            'level' => 5,
            'levelunit' => $this->levelUnit->id,
            'name' => 'Dosage '.uniqid(),
        ];

        $response = $this->postJson('/api/v1/dosage', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('dosages', [
            'name' => $payload['name'],
            'study_id' => $this->study->id,
        ]);
    }

    public function test_can_show_dosage(): void
    {
        $dosage = Dosage::factory()->create([
            'study_id' => $this->study->id,
            'route_id' => $this->route->id,
            'compound_id' => $this->compound->id,
            'levelunit_id' => $this->levelUnit->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/dosage/'.$dosage->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_can_update_dosage(): void
    {
        $dosage = Dosage::factory()->create([
            'study_id' => $this->study->id,
            'route_id' => $this->route->id,
            'compound_id' => $this->compound->id,
            'levelunit_id' => $this->levelUnit->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $payload = [
            'studyid' => $this->study->id,
            'routeid' => $this->route->id,
            'compoundid' => $this->compound->id,
            'level' => 10,
            'levelunit' => $this->levelUnit->id,
            'name' => 'Updated '.$dosage->name,
        ];

        $response = $this->putJson('/api/v1/dosage/'.$dosage->id, $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('dosages', [
            'id' => $dosage->id,
            'name' => $payload['name'],
        ]);
    }

    public function test_can_delete_dosage(): void
    {
        $dosage = Dosage::factory()->create([
            'study_id' => $this->study->id,
            'route_id' => $this->route->id,
            'compound_id' => $this->compound->id,
            'levelunit_id' => $this->levelUnit->id,
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        // Act as admin-like user to satisfy role-based middlewares
        $adminUser = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 4,
        ]);
        $this->actingAs($adminUser);

        $response = $this->putJson('/api/v1/dosage_delete/'.$dosage->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseMissing('dosages', ['id' => $dosage->id]);
    }

    public function test_validation_fails_without_required_fields_on_create(): void
    {
        $response = $this->postJson('/api/v1/dosage', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['studyid','routeid','compoundid','name']);
    }
}
