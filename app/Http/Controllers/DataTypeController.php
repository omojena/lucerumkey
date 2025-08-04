<?php

namespace App\Http\Controllers;

use App\Models\DataType;
use App\Http\Resources\AnalysisTypeResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/data-types"
 * )
 */
class DataTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/data-types",
     *     summary="Get all data types",
     *     description="Returns a paginated list of all data types",
     *     tags={"DataTypes"},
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
     *         description="Data types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DataType")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No data types found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $analysisType = DataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($analysisType->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return AnalysisTypeResource::collection($analysisType);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/data-types",
     *     summary="Create a new data type",
     *     description="Creates a new data type record",
     *     tags={"DataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Data type name (must be unique)",
     *                 example="Numerical"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Data type created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="datatype", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:data_types,name',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisType = new DataType();
                $analysisType->name            = $request->name;
                $analysisType->createdby       = Auth::user()->id;
                $analysisType->lastupdatedby   = Auth::user()->id;
                //$analysisType->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $analysisType->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/data-types/{datatype}",
     *     summary="Get a specific data type",
     *     description="Returns the details of a specific data type by ID",
     *     tags={"DataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="datatype",
     *         in="path",
     *         description="Data type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Data type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DataType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(DataType $datatype)
    {
        try {
            $analysisType = DataType::find($datatype->id);
            return AnalysisTypeResource::collection(collect([$analysisType]));           
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }        
    }
    
    /**
     * @OA\Put(
     *     path="/api/v1/data-types/{datatype}",
     *     summary="Update a data type",
     *     description="Updates an existing data type record",
     *     tags={"DataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="datatype",
     *         in="path",
     *         description="ID of the data type to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Data type name (must be unique)",
     *                 example="Numerical"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Data type updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="datatype", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $analysisType = DataType::findorfail($request->datatype);
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:data_types,name,'. $analysisType->id,                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisType->name            = $request->name;
                $analysisType->createdby       = Auth::user()->id;
                $analysisType->lastupdatedby   = Auth::user()->id;
                //$analysisType->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $analysisType->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/data-types/{datatype}",
     *     summary="Delete a data type",
     *     description="Deletes a data type record (soft delete)",
     *     tags={"DataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="datatype",
     *         in="path",
     *         description="ID of the data type to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Data type deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="datatype", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $analysisType = DataType::Where('is_deleted', false)->findorfail($request->datatype);
            $analysisType->is_deleted = true;
            $analysisType->deleted_at = Carbon::now();

            $analysisType->save();

            return response()->json([
                "success" => true,
                "datatype" => $analysisType->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }  
    }
}
