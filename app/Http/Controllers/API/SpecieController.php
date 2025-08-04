<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/species")
 */

use App\Events\LoginUserEvent;
use App\Events\SpecieDelete;
use App\Events\GenInfCrudEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\SpecieResource;
use App\Models\Specie;
use App\Models\Subject;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class SpecieController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/species",
     *     summary="Get all species",
     *     description="Returns a paginated list of all non-deleted species",
     *     tags={"Species"},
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
     *         description="Species list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Specie")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No species available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="messages", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        	$specie = Specie::Where('is_deleted',false)->paginate($paginationParams['per_page']);        
            if($specie->isEmpty()){
                // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'messages' => 'This model is empty'
                ]);
            }
            // El registro no está vacío, devolver los recursos
            return SpecieResource::collection($specie);
        
    }
    
    /**
     * @OA\Post(
     *     path="/api/v1/species",
     *     summary="Create a new species",
     *     description="Creates a new species and emits a real-time WebSocket event",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "description"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species name",
     *                 example="Homo sapiens"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species description",
     *                 example="Human species"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Species created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="specie", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
                'description'   => 'required|string|max:255|min:3',
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }
        
            $specie = new Specie();
            $specie->name           = $request->name;
            $specie->description    = $request->description;
            $specie->createdby      = Auth::user()->id;
            $specie->lastupdatedby  = Auth::user()->id;
            $specie->save();
        
            // Broadcast WebSocket event
            try {
                broadcast(new GenInfCrudEvent('CREATE', $specie));
            } catch (\Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
            }
        
            return response()->json([
                "success" => true,
                "specie" => $specie->id,
                "message" => "Created successfully"
            ], Response::HTTP_CREATED);
            
        } catch (Exception $e) {
            // Manejar cualquier excepción que pueda ocurrir
            Log::error('Error al crear la especie: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while created the species',
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/species/{specie}",
     *     summary="Get a specific species",
     *     description="Returns the details of a specific species by ID",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="specie",
     *         in="path",
     *         description="Species ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Species retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Specie"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Species not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Species not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Specie $specie)
    {
        try{
            $specie = Specie::Where('is_deleted',false)->Where('id',$specie->id)->paginate($paginationParams['per_page']);
            if ($specie->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
    
            // El registro no está vacío, devolver los recursos
            return SpecieResource::collection(collect($specie));

        } catch (\Throwable $th) {
            return $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/species/{specie}",
     *     summary="Update a species",
     *     description="Updates an existing species and emits a real-time WebSocket event",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="specie",
     *         in="path",
     *         description="ID of the species to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "description"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species name",
     *                 example="Homo sapiens"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species description",
     *                 example="Human species"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Species updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="specie", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $specie = Specie::findOrFail($request->specie);
        
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
                'description'   => 'required|string|max:255|min:3',
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }
        
            $specie->name               = $request->name;
            $specie->description        = $request->description;
            $specie->lastupdatedby      = Auth::user()->id;
            $specie->save();
        
            // Broadcast WebSocket event
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $specie));
            } catch (\Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
            }
        
            return response()->json([
                "success" => true,
                "specie" => $specie->id,
                "message" => "Update successfully"
            ], Response::HTTP_OK);

        } catch (Exception $e) {
            // Manejar cualquier excepción que pueda ocurrir
            Log::error('Error al actualizar la especie: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while updating the species',
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/species/{specie}",
     *     summary="Delete a species",
     *     description="Deletes a species and emits a real-time WebSocket event",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="specie",
     *         in="path",
     *         description="ID of the species to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Species deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="specie", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Species not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete species because it is referenced by other records",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            DB::beginTransaction();
        
            $specie = Specie::Where('is_deleted', false)->findOrFail($request->specie);
            
            // Broadcast WebSocket event before deletion
            try {
                broadcast(new GenInfCrudEvent('DELETE', $specie));
            } catch (\Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
            }
            
            $specie->delete();            
            
            DB::commit();
            return response()->json([
                "success" => true,
                "specie" => $specie->id,
                "message"   => "Deleted successfully"
            ], Response ::HTTP_OK);

        } catch(ModelNotFoundException $e){
            DB::rollBack();
            return response()->json([
                "success" => false,
                "message" => "Specie not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (QueryException $e) {
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete Specie because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred: ". $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
