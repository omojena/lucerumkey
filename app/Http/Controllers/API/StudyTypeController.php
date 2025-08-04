<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;
use App\Models\StudyType;
use App\Http\Requests\UpdateStudyTypeRequest;
use App\Http\Resources\StudyTypeResource;
use App\Models\TargetActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
//use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/study-types"
 * )
 */
class StudyTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/study-types",
     *     summary="Get all study types",
     *     description="Returns a paginated list of all study types with role-based filtering",
     *     tags={"StudyTypes"},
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
     *         description="Study types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyType")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No study types found",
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
               $studyType = StudyType::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyType = StudyType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($studyType->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }        
        if($studyType->isEmpty()) {
            return response()->json([
                "success" => false,
                'messages' => 'This model is empty'
            ]);
        } else {
            return StudyTypeResource::collection($studyType);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/study-types",
     *     summary="Create a new study type",
     *     description="Creates a new study type record with target activity validation",
     *     tags={"StudyTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Study type name (must be unique)",
     *                 example="Toxicology Study"
     *             ),
     *             @OA\Property(
     *                 property="target_activity",
     *                 type="string",
     *                 description="JSON array of target activity IDs",
     *                 example="[1, 2, 3]"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study type created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyType", type="integer", example=1),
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
                'name'              => 'required|string|max:255|min:3|unique:study_types,name',
                'target_activity'   => ['nullable',
                                function ($attribute, $value, $fail) {
                                    $targetActivities = json_decode($value); // Decodifica el valor JSON en un array
                                    $existingActivities = TargetActivity::whereIn('id', $targetActivities)->pluck('id')->all();// para obtener un array de los IDs existentes en la tabla
                                    $nonExistingActivities = array_diff($targetActivities, $existingActivities);/*array_diff($targetActivities, $existingActivities) para encontrar los IDs 
                                                                                                                    que están en $targetActivities pero no en $existingActivities, lo que nos 
                                                                                                                    da los IDs que no existen.*/
                                    if (!empty($nonExistingActivities)) {
                                        //implode en PHP se utiliza para unir los elementos de un array en una cadena de texto, utilizando un delimitador especificado
                                        $fail('The following IDs provided in target_activity do not exist in the target_activity table: ' . implode(', ', $nonExistingActivities));
                                    }
                                }
                            ]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $studyType = new StudyType();
                $studyType->name                = $request->name;
                $studyType->target_activity     = $request->target_activity;
                $studyType->createdby           = Auth::user()->id;
                $studyType->lastupdatedby       = Auth::user()->id;
                $studyType->save();
        
                return response()->json([
                    "success" => true,
                    "studyType" => $studyType->id,
                    "message" => "Created successfully"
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
     *     path="/api/v1/study-types/{studytype}",
     *     summary="Get a specific study type",
     *     description="Returns the details of a specific study type by ID with role-based filtering",
     *     tags={"StudyTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studytype",
     *         in="path",
     *         description="Study type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Study type not found",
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
     *         description="Study type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(StudyType $studytype)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $studyType = StudyType::Where('is_deleted',false)->Where('id',$studytype->id)
                                        ->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyType = StudyType::Where('is_deleted',false)->Where('id',$studytype->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($studyType->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }            
            // El registro no está vacío, devolver los recursos
            return StudyTypeResource::collection(collect($studyType));
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * @OA\Put(
     *     path="/api/v1/study-types/{studytype}",
     *     summary="Update a study type",
     *     description="Updates an existing study type record with target activity validation",
     *     tags={"StudyTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studytype",
     *         in="path",
     *         description="ID of the study type to update",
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
     *                 description="Study type name (must be unique)",
     *                 example="Toxicology Study"
     *             ),
     *             @OA\Property(
     *                 property="target_activity",
     *                 type="string",
     *                 description="JSON array of target activity IDs",
     *                 example="[1, 2, 3]"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study type updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyType", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $studyType = StudyType::findorfail($request->studytype);
            $validator = Validator::make($request->all(), [
                'name'              => 'required|string|max:255|min:3|unique:study_types,name'. $studyType->id,
                'target_activity'   => ['nullable',
                                function ($attribute, $value, $fail) {
                                    $targetActivities = json_decode($value); // Decodifica el valor JSON en un array
                                    $existingActivities = TargetActivity::whereIn('id', $targetActivities)->pluck('id')->all();// para obtener un array de los IDs existentes en la tabla
                                    $nonExistingActivities = array_diff($targetActivities, $existingActivities);/*array_diff($targetActivities, $existingActivities) para encontrar los IDs 
                                                                                                                    que están en $targetActivities pero no en $existingActivities, lo que nos 
                                                                                                                    da los IDs que no existen.*/
                                    
                                    if (!empty($nonExistingActivities)) {
                                        //implode en PHP se utiliza para unir los elementos de un array en una cadena de texto, utilizando un delimitador especificado
                                        $fail('The following IDs provided in target_activity do not exist in the target_activity table: ' . implode(', ', $nonExistingActivities));
                                        
                                    }
                                }
                            ]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $studyType->name            = $request->name;
                $studyType->lastupdatedby   = Auth::user()->id;
                $studyType->save();

                return response()->json([
                    "success" => true,
                    "studyType" => $studyType->id,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/study-types/{studytype}",
     *     summary="Delete a study type",
     *     description="Deletes a study type record (soft delete) with cascade updates to related studies",
     *     tags={"StudyTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studytype",
     *         in="path",
     *         description="ID of the study type to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study type deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyType", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $studyType = StudyType::Where('is_deleted', false)->findorfail($request->studytype);
            $studyType->is_deleted = true;
            $studyType->deleted_at = Carbon::now();
            $studyType->save();

            // Actualizar los registros Study relacionados
            $this->deleteStudyCascade('type_id', $studyType->id);

            return response()->json([
                "success" => true,
                "studyType" => $studyType->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
}
