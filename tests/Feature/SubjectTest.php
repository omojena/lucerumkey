<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Specie;
use App\Models\Strain;
use App\Models\Study;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SubjectTest extends TestCase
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
    public function can_list_subjects(): void
    {
        Subject::factory()->count(2)->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->get('/api/v1/subject');
        $response->assertStatus(200);
    }

    /** @test */
    public function can_create_subject(): void
    {
        $study = Study::factory()->create(['ownercompany' => $this->company->id]);
        $specie = Specie::factory()->create(['ownercompany' => $this->company->id]);
        $strain = Strain::factory()->create(['ownercompany' => $this->company->id]);
        $group = Group::factory()->create(['ownercompany' => $this->company->id, 'study_id' => $study->id]);

        $payload = [
            'studyid' => $study->id,
            'speciesid' => $specie->id,
            'strainid' => $strain->id,
            'groupid' => $group->id,
            'geneticmodtype' => 1,
            'sex' => 'M',
            'age' => 10,
            'uid' => 'SUBJ001'
        ];
        $response = $this->post('/api/v1/subject', $payload);
        $response->assertStatus(201)
                 ->assertJson(['success' => true]);
        $this->assertDatabaseHas('subjects', [
            'uid' => 'SUBJ001',
            'study_id' => $study->id,
        ]);
    }

    /** @test */
    public function can_show_subject(): void
    {
        $subject = Subject::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        $response = $this->get('/api/v1/subject/'.$subject->id);
        $response->assertStatus(200);
    }

    /** @test */
    public function can_update_subject(): void
    {
        $subject = Subject::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);
        $study = Study::factory()->create(['ownercompany' => $this->company->id]);
        $specie = Specie::factory()->create(['ownercompany' => $this->company->id]);
        $strain = Strain::factory()->create(['ownercompany' => $this->company->id]);
        $group = Group::factory()->create(['ownercompany' => $this->company->id, 'study_id' => $study->id]);

        $payload = [
            'studyid' => $study->id,
            'speciesid' => $specie->id,
            'strainid' => $strain->id,
            'groupid' => $group->id,
            'geneticmodtype' => 1,
            'sex' => 'F',
            'age' => 12,
            'uid' => $subject->uid,
        ];

        $response = $this->put('/api/v1/subject/'.$subject->id, $payload);
        $response->assertStatus(200)
                 ->assertJson(['success' => true]);
    }

    /** @test */
    public function can_delete_subject(): void
    {
        $subject = Subject::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->delete('/api/v1/subject/'.$subject->id);
        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'is_deleted' => true,
        ]);
    }

    /** @test */
    public function validation_fails_on_create_when_missing_fields(): void
    {
        $response = $this->postJson('/api/v1/subject', []);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['studyid','speciesid','strainid','groupid','geneticmodtype','sex','age','uid']);
    }
}
