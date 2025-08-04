<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Models\GeneticallyModifiedType;
use App\Http\Resources\GeneticallyResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/genetically-modified-types"
 * )
 */
class GeneticallyModifiedTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/genetically-modified-types",
     *     summary="Get all genetically modified types",
     *     description="Returns a paginated list of all genetically modified types with role-based filtering",
     *     tags={"GeneticallyModifiedTypes"},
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
     *         description="Genetically modified types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/GeneticallyModifiedType")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No genetically modified types found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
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
        
        	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $genetically = GeneticallyModifiedType::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $genetically = GeneticallyModifiedType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
        
            if($genetically->isEmpty()){
                return response()->json([
                    "success" => false,
                    'message' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return GeneticallyResource::collection($genetically);
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/genetically-modified-types",
     *     summary="Create a new genetically modified type",
     *     description="Creates a new genetically modified type record with validation",
     *     tags={"GeneticallyModifiedTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Name of the genetically modified type (must be unique)",
     *                 example="Knockout Mouse"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Genetically modified type created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="genetically", ref="#/components/schemas/GeneticallyModifiedType"),
     *             @OA\Property(property="msg", type="string", example="created successfully")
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
                'name' => 'required|string|unique:genetically_modified_types,name'
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{
                $genetically = new GeneticallyModifiedType();
                $genetically->name            = $request->name;
                $genetically->createdby       = Auth::user()->id;
                $genetically->lastupdatedby   = Auth::user()->id;
                $genetically->save();
    
                return response()->json([
                    "success" => true,
                    "genetically" => $genetically,
                    "msg" => "created successfully"
                ], Response::HTTP_CREATED);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/genetically-modified-types/{genetically}",
     *     summary="Get a specific genetically modified type",
     *     description="Returns the details of a specific genetically modified type by ID with role-based filtering",
     *     tags={"GeneticallyModifiedTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="genetically",
     *         in="path",
     *         description="Genetically modified type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Genetically modified type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/GeneticallyModifiedType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No genetically modified type found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Genetically modified type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(GeneticallyModifiedType $genetically)
    {
        try {
            	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $genetically = GeneticallyModifiedType::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->Where('id',$genetically->id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $genetically = GeneticallyModifiedType::Where('is_deleted',false)->Where('id',$genetically->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($genetically->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }            
            // El registro no está vacío, devolver los recursos
            return GeneticallyResource::collection(collect($genetically));
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/genetically-modified-types/{genetically}",
     *     summary="Update a genetically modified type",
     *     description="Updates an existing genetically modified type record with validation",
     *     tags={"GeneticallyModifiedTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="genetically",
     *         in="path",
     *         description="ID of the genetically modified type to update",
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
     *                 description="Name of the genetically modified type (must be unique)",
     *                 example="Knockout Mouse"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Genetically modified type updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="genetically", ref="#/components/schemas/GeneticallyModifiedType"),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Genetically modified type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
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
            $genetically = GeneticallyModifiedType::findorfail($request->genetically);
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|unique:genetically_modified_types,name'. $genetically->id
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $genetically->name            = $request->name;
                $genetically->lastupdatedby   = Auth::user()->id;
                $genetically->save();

                return response()->json([
                    "success" => true,
                    "genetically" => $genetically,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            }         
        } catch (\Throwable $th) {
            throw $th;
        }  catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/genetically-modified-types/{genetically}",
     *     summary="Delete a genetically modified type",
     *     description="Deletes a genetically modified type record (soft delete) and updates related subjects",
     *     tags={"GeneticallyModifiedTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="genetically",
     *         in="path",
     *         description="ID of the genetically modified type to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Genetically modified type deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="genetically", ref="#/components/schemas/GeneticallyModifiedType"),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Genetically modified type not found",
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
            $genetically = GeneticallyModifiedType::Where('is_deleted', false)->findorfail($request->genetically);
            $genetically->is_deleted = true;
            $genetically->deleted_at = Carbon::now();
            $genetically->save();

            // Actualizar los registros Subject relacionados
            $this->deleteSubjectCascade('geneticmodtype',$genetically->id);

            return response()->json([
                "success" => true,
                "genetically" => $genetically,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
}
