<?php

namespace Tests\Feature;

use App\Models\Dosage;
use App\Models\User;
use App\Models\UserToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class DosageTest extends TestCase
{
    /**
     * @test
     */
    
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
        ])->get('/api/v1/dosage');

        $response->assertStatus(200);

        // Comprueba que la estructura de los datos devueltos sea la esperada
        $response->assertJsonStructure([
            'data' => [
            [
                'id',
                'name',
                'studyid',
                'ownercompanyStudy',
                'routeid',
                'compoundid',
                'level',
                'levelunit',
                'createdby',
                'ownercompany',
                'lastupdatedby',
                'created_at',
                'updated_at',
                'route' => [
                    'id',
                    'name',
                    'createdby',
                    'lastupdatedby',
                    'ownercompany',
                    'created_at',
                    'updated_at',
                    'deleted_at',
                ],
            ],
        ],
    ]);
    }
    
    public function testShowById()
    {
        $token = $this->getUserToken();

        $model = Dosage::first();
        // Realizar la petición
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->get('/api/v1/dosage/' . $model->id);

        // Verifica que todo haya ido bien
        $response->assertStatus(200);

        // Comprueba que la estructura de los datos devueltos sea la esperada
        $response->assertJsonStructure([
            'data' => [
            [
                'id',
                'name',
                'studyid',
                'ownercompanyStudy',
                'routeid',
                'compoundid',
                'level',
                'levelunit',
                'createdby',
                'ownercompany',
                'lastupdatedby',
                'created_at',
                'updated_at',
                'route' => [
                    'id',
                    'name',
                    'createdby',
                    'lastupdatedby',
                    'ownercompany',
                    'created_at',
                    'updated_at',
                    'deleted_at',
                ],
            ],
        ],
    ]);
    } 
    public function testDelete(){
        $token = $this->getUserToken();

        $model = Dosage::first();
        // Realizar la petición
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->put('/api/v1/dosage_delete/' . $model->id);

        $response->assertStatus(200);
    }
    
}
