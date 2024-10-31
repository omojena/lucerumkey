<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AnalysisTest extends TestCase
{
    //use RefreshDatabase; // Reinicia la base de datos en cada prueba

    /**
     * Prueba el método index() del controlador.
     */
    public function testIndex()
    {
        
        $response = $this->get('/api/v1/analysis');

        // Verifica que la respuesta tenga un código de estado 200 (OK)
        $response->assertStatus(200);

        // Verifica que la respuesta tenga la estructura JSON esperada
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    "id",
                    "requestid",
                    "state",
                    "createdby",
                    "ownercompany",
                    "lastupdatedby"
                ]
            ]
        ]);
    }

    /**
     * Prueba el método store() del controlador.
     */
    public function testStore()
    {
        $data = [
                'request_id'    => 1,
        ];

        $response = $this->post('/api/v1/analysis', $data); // Realiza una solicitud POST a la ruta /api/analysis

        $response->assertStatus(201); // Verifica que la respuesta tenga un código de estado 201 (Created)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'success' => true,
            'msg' => 'Analysis created correctly',
        ]);
        //$this->assertDatabaseHas('analysis', $data); // Verifica que los datos se hayan almacenado en la base de datos
    }

    /**
     * Prueba el método show() del controlador.
     */
    public function testShow()
    {
        $analysis = Analysis::find(1); // Crea un análisis de prueba en la base de datos

        $response = $this->get('/api/v1/analysis/' . $analysis->id); // Realiza una solicitud GET a la ruta /api/analysis/{id}

        $response->assertStatus(200); // Verifica que la respuesta tenga un código de estado 200 (OK)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'data' => [
                'id' => $analysis->id,
                'request_id' => $analysis->request_id,
                'state' => $analysis->state,
                'createdby' => $analysis->createdby,
                'ownercompany' => $analysis->ownercompany,
                'lastupdatedby' => $analysis->lastupdatedby,
            ]
        ]);
    }

    /**
     * Prueba el método update() del controlador.
     */
    public function testUpdate()
    {
        $analysis = Analysis::factory()->create(); // Crea un análisis de prueba en la base de datos

        $data = [
            'requestid' => '456',
            'state' => 'completed',
            'ownercompany' => 'XYZ Corp.',
        ];

        $response = $this->put('/api/v1/analysis/' . $analysis->id, $data); // Realiza una solicitud PUT a la ruta /api/analysis/{id}

        $response->assertStatus(200); // Verifica que la respuesta tenga un código de estado 200 (OK)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'success' => true,
            'msg' => 'Analysis updated correctly',
        ]);
        $this->assertDatabaseHas('analysis', $data); // Verifica que los datos se hayan actualizado en la base de datos
    }

    /**
     * Prueba el método destroy() del controlador.
     */
    public function testDestroy()
    {
        $analysis = Analysis::factory()->create(); // Crea un análisis de prueba en la base de datos

        $response = $this->delete('/api/v1/analysis/' . $analysis->id); // Realiza una solicitud DELETE a la ruta /api/analysis/{id}

        $response->assertStatus(200); // Verifica que la respuesta tenga un código de estado200 (OK)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'success' => true,
            'msg' => 'Deleted successfully',
        ]);
        $this->assertSoftDeleted('analysis', ['id' => $analysis->id]); // Verifica que el análisis se haya marcado como eliminado suavemente en la base de datos
    }


    
}
