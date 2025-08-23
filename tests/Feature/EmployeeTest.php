<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;
    
    protected $company;
    protected $user;
    protected $employee;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test company
        $this->company = Company::create([
            'companyname' => 'Test Company',
            'countryoforigin' => 'Test Country',
            'registeringcode' => 'TEST001',
            'createdby' => 1,
            'lastupdatedby' => 1,
            'is_deleted' => false,
        ]);
        
        // Create test user
        $this->user = User::create([
            'name' => 'Test User',
            'username' => 'testuser',
            'firstname' => 'Test',
            'lastname' => 'User',
            'uid' => 'TEST001',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'company_id' => $this->company->id,
            'role' => 4, // Admin role for full permissions
        ]);
        
        // Create test employee
        $this->employee = Employee::create([
            'user_id' => $this->user->id,
            'is_deleted' => false,
        ]);
        
        // Authenticate user
        $this->actingAs($this->user);
        $this->withoutMiddleware();
    }

    /**
     * @test
     */
    public function GetAll(): void
    {
        $response = $this->get('/api/v1/employee');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'data',
                'current_page',
                'per_page',
                'total'
            ]
        ]);
    }

    /**
     * @test
     */
    public function CreatedEmployee(): void
    {
        $data = [
            'userid' => $this->user->id,
        ];
        $response = $this->post('/api/v1/employee', $data);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'success',
            'data' => ['id'],
            'message'
        ]);
    }

    /**
     * @test
     */
    public function GetEmployeeById(): void
    {
        $response = $this->get('/api/v1/employee/' . $this->employee->id);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data'
        ]);
    }

    /**
     * @test
     */
    public function UpdateEmployee(): void
    {
        $data = [
            'userid' => $this->user->id,
        ];
        $response = $this->put('/api/v1/employee/' . $this->employee->id, $data);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => ['id'],
            'message'
        ]);
    }

    /**
     * @test
     */
    public function DeletedEmployee(): void
    {
        $response = $this->put('/api/v1/employee_delete/' . $this->employee->id);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'message'
        ]);
    }

    /**
     * @test
     */
    public function TestServiceDirectly(): void
    {
        // Test the service directly
        $service = new \App\Services\EmployeeService();
        
        // Test creating an employee
        $data = [
            'userid' => $this->user->id,
        ];
        
        $result = $service->createEmployee($data);
        $this->assertNotNull($result->id);
        $this->assertEquals($this->user->id, $result->user_id);
        
        // Test retrieving by ID
        $retrieved = $service->getEmployeeById($result->id);
        $this->assertEquals($result->id, $retrieved->id);
        
        // Test updating
        $updateData = [
            'userid' => $this->user->id,
        ];
        
        $updated = $service->updateEmployee($result->id, $updateData);
        $this->assertEquals($result->id, $updated->id);
        
        // Test deleting
        $service->deleteEmployee($result->id);
        
        // Verify it's soft deleted by trying to retrieve it
        // This should throw ModelNotFoundException
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $service->getEmployeeById($result->id);
    }

    /**
     * @test
     */
    public function TestControllerDirectly(): void
    {
        // Test the controller directly
        $controller = new \App\Http\Controllers\API\EmployeeController(
            new \App\Services\EmployeeService()
        );
        
        // Create a proper StoreEmployeeRequest
        $request = new \App\Http\Requests\StoreEmployeeRequest();
        $request->merge(['userid' => $this->user->id]);
        
        // Test the store method
        $response = $controller->store($request);
        
        $this->assertNotNull($response);
        $this->assertEquals(201, $response->getStatusCode());
    }

    /**
     * @test
     */
    public function TestControllerMethodsDirectly(): void
    {
        // Test the controller methods directly without HTTP routing
        $service = new \App\Services\EmployeeService();
        $controller = new \App\Http\Controllers\API\EmployeeController($service);
        
        // Test store method
        $storeRequest = new \App\Http\Requests\StoreEmployeeRequest();
        $storeRequest->merge(['userid' => $this->user->id]);
        
        $response = $controller->store($storeRequest);
        
        $this->assertNotNull($response);
        $this->assertEquals(201, $response->getStatusCode());
    }
}
