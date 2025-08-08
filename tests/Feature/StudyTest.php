<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Study;
use App\Models\StudyDesign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class StudyTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \App\Http\Middleware\JwtMiddleware::class,
            \App\Http\Middleware\QualityControlMiddleware::class,
        ]);

        $this->company = Company::factory()->create();
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1,
        ]);

        $this->actingAs($this->user);
    }

    /** @test */
    public function can_get_all_studies(): void
    {
        Study::factory()->count(2)->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/study');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'Study',
                         'Names_Compound'
                     ]
                 ]);
    }

    /** @test */
    public function can_create_study(): void
    {
        $design = StudyDesign::factory()->create();

        $payload = [
            'designid' => $design->id,
            'name' => $this->faker->unique()->sentence(3),
        ];

        $response = $this->post('/api/v1/study', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'study',
                         'studyconfig',
                         'applicationdose',
                         'message'
                     ]
                 ]);

        $this->assertDatabaseHas('studies', [
            'name' => $payload['name'],
            'ownercompany' => $this->company->id,
            'is_deleted' => false,
        ]);
    }

    /** @test */
    public function can_get_study_by_id(): void
    {
        $study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/study/'.$study->id);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'Study',
                         'Names_Compound'
                     ]
                 ]);
    }

    /** @test */
    public function can_update_study(): void
    {
        $study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        $design = StudyDesign::factory()->create();

        $payload = [
            'designid' => $design->id,
            'name' => $this->faker->unique()->sentence(3),
        ];

        $response = $this->put('/api/v1/study/'.$study->id, $payload);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseHas('studies', [
            'id' => $study->id,
            'name' => $payload['name'],
        ]);
    }

    /** @test */
    public function can_delete_study(): void
    {
        $study = Study::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->delete('/api/v1/study/'.$study->id);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('studies', [
            'id' => $study->id,
        ]);
    }

    /** @test */
    public function validation_fails_without_name_or_design(): void
    {
        $response = $this->postJson('/api/v1/study', []);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['designid', 'name']);
    }
}
