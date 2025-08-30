<?php

namespace Tests\Feature;

use App\Models\StudyDesign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StudyDesignTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prueba el método index() del controlador.
     */
    public function testIndex()
    {
        StudyDesign::factory()->create();

        $response = $this->get('/api/studydesign');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'createdby',
                    'ownercompany',
                    'lastupdatedby',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);
    }

    /**
     * Prueba el método store() del controlador.
     */
    public function testStore()
    {
        $user = Auth::loginUsingId(1);

        $data = [
            'name' => 'Test Study Design',
            'ownercompany' => 'ACME Inc.',
        ];

        $response = $this->post('/api/studydesign', $data);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'Study Design' => $response['Study Design'],
            'msg' => 'Study Design created correctly',
        ]);
        $this->assertDatabaseHas('study_designs', $data);
    }

    /**
     * Prueba el método show() del controlador.
     */
    public function testShow()
    {
        $design = StudyDesign::factory()->create();

        $response = $this->get('/api/studydesign/' . $design->id);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $design->id,
                'name' => $design->name,
                'createdby' => $design->createdby,
                'ownercompany' => $design->ownercompany,
                'lastupdatedby' => $design->lastupdatedby,
                'created_at' => $design->created_at->toISOString(),
                'updated_at' => $design->updated_at->toISOString(),
            ]
        ]);
    }

    /**
     * Prueba el método update() del controlador.
     */
    public function testUpdate()
    {
        $user = Auth::loginUsingId(1);

        $design = StudyDesign::factory()->create();

        $data = [
            'name' => 'Updated Study Design',
            'ownercompany' => 'XYZ Corp.',
        ];

        $response = $this->put('/api/studydesign/' . $design->id, $data);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'Study Design' => $response['Study Design'],
            'msg' => 'Study Design Updated correctly',
        ]);
        $this->assertDatabaseHas('study_designs', $data);
    }

    /**
     * Prueba el método destroy() del controlador.
     */
    public function testDestroy()
    {
        $design = StudyDesign::factory()->create();

        $response = $this->delete('/api/studydesign/' . $design->id);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'Study Design' => $design->id,
            'msg' => 'Deleted successfully',
        ]);
        $this->assertSoftDeleted('study_designs', ['id' => $design->id]);
    }
}
