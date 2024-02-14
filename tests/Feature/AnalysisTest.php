<?php

namespace Tests\Feature;

use App\Models\Analysis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AnalysisTest extends TestCase
{
    use RefreshDatabase; // Reinicia la base de datos en cada prueba

    /**
     * Prueba el método index() del controlador.
     */
    public function testIndex()
    {
        Analysis::factory()->create(); // Crea un análisis de prueba en la base de datos

        $response = $this->get('/api/analysis'); // Realiza una solicitud GET a la ruta /api/analysis

        $response->assertStatus(200); // Verifica que la respuesta tenga un código de estado 200 (OK)
        $response->assertJsonStructure([ // Verifica que la respuesta tenga la estructura JSON esperada
            'data' => [
                '*' => [
                    'id',
                    'requestid',
                    'state',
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
        $data = [
            'requestid'     => '123',
            'state'         => 'pending',
            'ownercompany'  => 'ACME Inc.',
        ];

        $response = $this->post('/api/analysis', $data); // Realiza una solicitud POST a la ruta /api/analysis

        $response->assertStatus(201); // Verifica que la respuesta tenga un código de estado 201 (Created)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'success' => true,
            'msg' => 'Analysis created correctly',
        ]);
        $this->assertDatabaseHas('analysis', $data); // Verifica que los datos se hayan almacenado en la base de datos
    }

    /**
     * Prueba el método show() del controlador.
     */
    public function testShow()
    {
        $analysis = Analysis::factory()->create(); // Crea un análisis de prueba en la base de datos

        $response = $this->get('/api/analysis/' . $analysis->id); // Realiza una solicitud GET a la ruta /api/analysis/{id}

        $response->assertStatus(200); // Verifica que la respuesta tenga un código de estado 200 (OK)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'data' => [
                'id' => $analysis->id,
                'request_id' => $analysis->request_id,
                'state' => $analysis->state,
                'createdby' => $analysis->createdby,
                'ownercompany' => $analysis->ownercompany,
                'lastupdatedby' => $analysis->lastupdatedby,
                'created_at' => $analysis->created_at->toISOString(),
                'updated_at' => $analysis->updated_at->toISOString(),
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

        $response = $this->put('/api/analysis/' . $analysis->id, $data); // Realiza una solicitud PUT a la ruta /api/analysis/{id}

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

        $response = $this->delete('/api/analysis/' . $analysis->id); // Realiza una solicitud DELETE a la ruta /api/analysis/{id}

        $response->assertStatus(200); // Verifica que la respuesta tenga un código de estado200 (OK)
        $response->assertJson([ // Verifica que la respuesta tenga el JSON esperado
            'success' => true,
            'msg' => 'Deleted successfully',
        ]);
        $this->assertSoftDeleted('analysis', ['id' => $analysis->id]); // Verifica que el análisis se haya marcado como eliminado suavemente en la base de datos
    }
}
