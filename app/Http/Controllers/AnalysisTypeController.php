<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/analysis-types")
 */
use App\Models\AnalysisType;
use App\Models\DataType;
use App\Http\Resources\AnalysisTypeResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class AnalysisTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/analysis-types",
     *     summary="Get all analysis types",
     *     description="Returns a paginated list of all non-deleted analysis types",
     *     tags={"Analysis Types"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AnalysisType")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No analysis types available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $analysisType = AnalysisType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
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
     *     path="/api/v1/analysis-types",
     *     summary="Create a new analysis type",
     *     description="Creates a new analysis type with unique name validation",
     *     tags={"Analysis Types"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Analysis type name (must be unique)",
     *                 example="Statistical Analysis"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Analysis type created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="analysisType", type="integer", example=1),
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
                'name'            => 'required|string|min:1|max:255|unique:analysis_types,name',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisType = new AnalysisType();
                $analysisType->name            = $request->name;
                $analysisType->createdby       = Auth::user()->id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "analysisType" => $analysisType->id,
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
     *     path="/api/v1/analysis-types/{analysis_type}",
     *     summary="Get a specific analysis type",
     *     description="Returns the details of a specific analysis type by ID",
     *     tags={"Analysis Types"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysis_type",
     *         in="path",
     *         description="Analysis type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AnalysisType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $analysisType = AnalysisType::Where('is_deleted',false)->where('id',$request->analysis_type)->firstOrFail();
            return AnalysisTypeResource::collection(collect([$analysisType]));           
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } 
    }

    /**
     * @OA\Put(
     *     path="/api/v1/analysis-types/{analysis_type}",
     *     summary="Update an analysis type",
     *     description="Updates an existing analysis type with unique name validation",
     *     tags={"Analysis Types"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysis_type",
     *         in="path",
     *         description="ID of the analysis type to update",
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
     *                 description="Analysis type name (must be unique)",
     *                 example="Updated Statistical Analysis"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis type updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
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
     *         description="Analysis type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $analysisType = AnalysisType::Where('is_deleted',false)->where('id',$request->analysis_type)->firstOrFail();
            $validator = Validator::make($request->all(), [
                'name'      => 'required|string|min:1|max:255|unique:analysis_types,name,' . $analysisType->id,
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $analysisType->name            = $request->name;
                $analysisType->lastupdatedby   = Auth::user()->id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "analysisType" => $analysisType->id,
                    "message"   => "Updated successfully"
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
     * @OA\Delete(
     *     path="/api/v1/analysis-types/{analysis_type}",
     *     summary="Delete an analysis type",
     *     description="Permanently deletes an analysis type",
     *     tags={"Analysis Types"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysis_type",
     *         in="path",
     *         description="ID of the analysis type to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis type deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $analysisType = AnalysisType::Where('is_deleted',false)->where('id',$request->analysis_type)->firstOrFail();
            $analysisType->delete();

            return response()->json([
                "success" => true,
                "analysisType" => $analysisType->id,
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

    /**
     * Soft delete
     */
    /**
     * @OA\Delete(
     *     path="/api/v1/analysis-types/{analysis_type}/soft-delete",
     *     summary="Soft delete an analysis type",
     *     description="Soft deletes an analysis type by setting is_deleted to true",
     *     tags={"Analysis Types"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysis_type",
     *         in="path",
     *         description="ID of the analysis type to soft delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis type soft deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Soft deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $analysisType = AnalysisType::Where('is_deleted',false)->where('id',$request->analysis_type)->firstOrFail();
            $analysisType->is_deleted = true;
            $analysisType->deleted_at = Carbon::now();
            $analysisType->save();

            return response()->json([
                "success" => true,
                "analysisType" => $analysisType->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

