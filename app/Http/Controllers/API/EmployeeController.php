<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Employee;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Services\EmployeeService;
use Illuminate\Http\Request;
use App\Traits\PaginationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * @OA\PathItem(
 *     path="/api/v1/employees"
 * )
 */
class EmployeeController extends BaseApiController
{
    use PaginationTrait;
    
    protected $employeeService;
    
    public function __construct(EmployeeService $employeeService)
    {
        $this->employeeService = $employeeService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/employees",
     *     summary="Get all employees",
     *     description="Returns a paginated list of all employees with user information",
     *     tags={"Employees"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Employees retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Employee")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $employees = $this->employeeService->getAllEmployees($paginationParams['per_page']);
            
            return $this->successResponse($employees);
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve employees');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/employees",
     *     summary="Create a new employee",
     *     description="Creates a new employee record",
     *     tags={"Employees"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"userid"},
     *             @OA\Property(
     *                 property="userid",
     *                 type="integer",
     *                 description="ID of the associated user",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Employee created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="employee", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Creted Successfully")
     *         )
     *     )
     * )
     */
    public function store(StoreEmployeeRequest $request)
    {
        try {
            \Log::info('EmployeeController store called', ['data' => $request->validated()]);
            
            $employee = $this->employeeService->createEmployee($request->validated());
            
            \Log::info('Employee created successfully', ['employee_id' => $employee->id]);
            
            return $this->createdResponse(['id' => $employee->id], 'Employee created successfully');
        } catch (\Exception $e) {
            \Log::error('Error in EmployeeController store', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->serverErrorResponse('An error occurred while creating employee: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/employees/{employee}",
     *     summary="Get a specific employee",
     *     description="Returns the details of a specific employee by ID",
     *     tags={"Employees"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="employee",
     *         in="path",
     *         description="Employee ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Employee retrieved successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Employee")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Employee not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="boolean", example=true),
     *             @OA\Property(property="msg", type="string", example="The employee does not exist")
     *         )
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $employee = $this->employeeService->getEmployeeById((int) $request->employee);
            return $this->successResponse($employee);
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('Employee not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve employee');
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/employees/{employee}",
     *     summary="Update an employee",
     *     description="Updates an existing employee record",
     *     tags={"Employees"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="employee",
     *         in="path",
     *         description="ID of the employee to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"userid"},
     *             @OA\Property(
     *                 property="userid",
     *                 type="integer",
     *                 description="ID of the associated user",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Employee updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="msg", type="string", example="Update Successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Employee not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="boolean", example=true),
     *             @OA\Property(property="msg", type="string", example="The employee does not exist")
     *         )
     *     )
     * )
     */
    public function update(UpdateEmployeeRequest $request)
    {
        try {
            $employee = $this->employeeService->updateEmployee((int) $request->employee, $request->validated());
            
            return $this->successResponse(['id' => $employee->id], 'Employee updated successfully');
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('Employee not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while updating employee: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/employees/{employee}",
     *     summary="Delete an employee",
     *     description="Deletes an employee record (soft delete)",
     *     tags={"Employees"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="employee",
     *         in="path",
     *         description="ID of the employee to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Employee deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="msg", type="string", example="Deleted Successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Employee not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $this->employeeService->deleteEmployee((int) $request->employee);
            
            return $this->successResponse([], 'Employee deleted successfully');
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('Employee not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while deleting employee: ' . $e->getMessage());
        }
    }
}
