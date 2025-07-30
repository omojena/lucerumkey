<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\User;
use App\Models\UserToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class AnalysisTest extends TestCase
{
    protected function getUserToken()
    {
        // Obtener el usuario
        $user = User::first();
        $this->assertNotNull($user, 'No se encontró ningún usuario en la base de datos.');

        // Generar el token
        $token = JWTAuth::fromUser($user);

        // Almacenar el token
        UserToken::create([
            'user_id' => $user->id,
            'token' => $token,
        ]);
        return $token;
    }

    /*public function testUserCanCreateData()
    {
        
        // Obtiene el token usando el método
        $token = $this->getUserToken();

        // Realiza una solicitud POST para crear datos
        $createResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/analysis', [
            "requestid" => 1,
            'notes' => null,
            "state" => "Draft",
        ]);

        // Verifica que la respuesta sea exitosa
        $createResponse->assertStatus(201);
    }*/

    public function testIndex()
    {
        $token = $this->getUserToken();

        // Realizar la petición
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->get('/api/v1/analysis');

        $response->assertStatus(200);

        // Comprueba que la estructura de los datos devueltos sea la esperada
        $response->assertJsonStructure([
            'data' => [
                [
                    'id',
                    'requestid',
                    'notes',
                    'state',
                    'createdby',
                    'ownercompany',
                    'lastupdatedby',
                ],
            ],
        ]);
    }
    
    public function testShowById()
    {
        $token = $this->getUserToken();

        $analysis = Analysis::first();
        // Realizar la petición
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->get('/api/v1/analysis/' . $analysis->id);

        // Verifica que todo haya ido bien
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                [
                    'id',
                    'requestid',
                    'notes',
                    'state',
                    'createdby',
                    'ownercompany',
                    'lastupdatedby',
                ],
            ],
        ]);
    } 

    public function testDelete(){
        $token = $this->getUserToken();

        $analysis = Analysis::first();
        // Realizar la petición
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->put('/api/v1/analysis_delete/' . $analysis->id);

        $response->assertStatus(200);
    }
    
}
