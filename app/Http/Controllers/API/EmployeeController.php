<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use Illuminate\Http\Request;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/employees"
 * )
 */
class EmployeeController extends Controller
{
    use PaginationTrait;
    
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
        $paginationParams = $this->validatePaginationParams($request);
        
        $employee = Employee::Where('is_deleted',false)->With('Users')->paginate($paginationParams['per_page']);
        return $employee;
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
    public function store(Request $request)
    {
        $employee = new Employee();
        $employee->user_id = $request->userid;
        $employee->save();

        return response()->json([
            "success"   => true,
            "employee"  => $employee->id,
            "msg"       => "Creted Successfully"
        ], 201);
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
        $employee = Employee::find($request->employee);

        if(!$employee){
            return response()->json([
                "error" => true,
                "msg" => "The employee does not exist"
            ], 404);    
        }
        return response()->json($employee);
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
    public function update(Request $request)
    {
        $employee = Employee::Where('is_deleted',false)->find($request->employee);
        if(!$employee){
            return response()->json([
                "error" => true,
                "msg" => "The employee does not exist"
            ], 404);  
        }
        $employee->user_id = $request->userid;
        $employee->save();

        return response()->json([
            "success"   => true,
            "msg"       => "Update Successfully"
        ], 200);
        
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
        $employee = Employee::find($request->employee);
        $employee->is_deleted = true;
        $employee->save();

        return response()->json([
            "success"   => true,
            "msg"       => "Deleted Successfully"
        ], 200);
    }
}
