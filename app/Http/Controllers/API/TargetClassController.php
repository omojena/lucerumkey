<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\TargetClassResource;
use App\Models\TargetClass;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/target-classes"
 * )
 */
class TargetClassController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/target-classes",
     *     summary="Get all target classes",
     *     description="Returns a paginated list of all target classes",
     *     tags={"TargetClasses"},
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
     *         description="Target classes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TargetClass")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No target classes found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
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
                $targetClass = TargetClass::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $targetClass = TargetClass::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($targetClass->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection($targetClass);
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/target-classes",
     *     summary="Create a new target class",
     *     description="Creates a new target class record with validation",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Target class name (must be unique per company)",
     *                 example="Kinase"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Target class created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="targetClass", type="integer", example=1),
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
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('target_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        }),
                                    ],
                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $targetClass = new TargetClass();
                $targetClass->name            = $request->name;
                $targetClass->createdby       = Auth::user()->id;
                $targetClass->lastupdatedby   = Auth::user()->id;
                $targetClass->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $targetClass->save();
        
                return response()->json([
                    "success" => true,
                    "targetClass" => $targetClass->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/target-classes/{targetclass}",
     *     summary="Get a specific target class",
     *     description="Returns the details of a specific target class by ID",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetclass",
     *         in="path",
     *         description="Target class ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target class retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TargetClass"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(TargetClass $targetclass)
    {
        try{
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $targetClass = TargetClass::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($targetclass->id);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $targetClass = TargetClass::Where('is_deleted',false)->findorfail($targetclass->id);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection(collect([$targetClass]));
            
        } catch(\Throwable $th){
            return $th;

        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * @OA\Put(
     *     path="/api/v1/target-classes/{targetclass}",
     *     summary="Update a target class",
     *     description="Updates an existing target class record with validation",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetclass",
     *         in="path",
     *         description="ID of the target class to update",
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
     *                 description="Target class name (must be unique per company)",
     *                 example="Kinase"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target class updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="targetClass", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="User does not have associated company",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="msg", type="string", example="This user does not have an associated company.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $targetClass = TargetClass::findorfail($request->targetclass);
            $validator = Validator::make($request->all(), [
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('target_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        })->ignore($targetClass->id),
                                    ],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }

            if($targetClass->ownercompany == Auth::user()->company_id){
                $targetClass->name              = $request->name;
                $targetClass->lastupdatedby     = Auth::user()->id;
                $targetClass->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $targetClass->save();

                return response()->json([
                    "success" => true,
                    "targetClass" => $targetClass->id,
                    "msg"   => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "msg" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }    
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/target-classes/{targetclass}",
     *     summary="Delete a target class",
     *     description="Deletes a target class record (soft delete)",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetclass",
     *         in="path",
     *         description="ID of the target class to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target class deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="targetClass", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $targetClass = TargetClass::Where('is_deleted', false)->findorfail($request->targetclass);
            $targetClass->is_deleted  = true;
            $targetClass->deleted_at = Carbon::now();
            $targetClass->save();

            return response()->json([
                "success" => true,
                "targetClass" => $targetClass->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }    
        
    }
}
