<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/study-configs")
 */
use App\Models\StudyConfig;
use App\Http\Requests\StoreStudyConfigRequest;
use App\Http\Requests\UpdateStudyConfigRequest;
use App\Http\Resources\StudyConfigResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class StudyConfigController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/study-configs",
     *     summary="Get all study configs",
     *     description="Returns a paginated list of study configs with role-based access control",
     *     tags={"StudyConfigs"},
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
     *         description="Study configs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyConfig")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No study configs available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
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
                $studyConfig = StudyConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)->with('ApplicationDoseConfig')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->with('ApplicationDoseConfig')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                    
        if($studyConfig->isEmpty()){
            return response()->json([ 
                "success" => false,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_BAD_REQUEST);
        } else {
            return StudyConfigResource::collection($studyConfig);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/study-configs",
     *     summary="Create a new study config",
     *     description="Creates a new study config record",
     *     tags={"StudyConfigs"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "investigationtypeid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="investigationtypeid",
     *                 type="integer",
     *                 description="ID of the investigation type",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="extraconfig",
     *                 type="object",
     *                 description="Additional configuration (optional)",
     *                 example={"key": "value"}
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company (optional)",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study config created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyConfig", type="integer", example=1),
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
                $validator = Validator::make($request->all(),[
                    'studyid'               => ['required','integer',Rule::exists('studies', 'id')],
                    'investigationtypeid'   => ['required','integer',Rule::exists('investigation_types', 'id')],
                    'extraconfig'           => 'nullable'
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'error' => 'Validation error',
                        'messages' => $validator->errors(),
                    ], 422); // Código de estado 422: Entidad no procesable
                } else {
                    $studyConfig = new StudyConfig();
                    $studyConfig->study_id              = $request->studyid;
                    $studyConfig->investigationtype_id  = $request->investigationtypeid;
                    if (is_array($request->extraconfig)) {
                        $studyConfig->extraconfig = json_encode($request->extraconfig);
                    } else {
                        $studyConfig->extraconfig = $request->extraconfig; // Si ya es un string JSON válido
                    }
                    $studyConfig->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                    $studyConfig->createdby             = Auth::user()->id;
                    $studyConfig->lastupdatedby         = Auth::user()->id;
                    $studyConfig->save();

                    return response()->json([
                        "success"       => true,
                        "studyConfig"   => $studyConfig->id,
                        "message"           => "Created successfully"
                    ], Response::HTTP_CREATED);
                }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/study-configs/{study_config}",
     *     summary="Get a specific study config",
     *     description="Returns the details of a specific study config by ID with role-based access control",
     *     tags={"StudyConfigs"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_config",
     *         in="path",
     *         description="Study config ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study config retrieved successfully",
     *         @OA\JsonContent(ref="#/components/schemas/StudyConfig")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study config not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($request->study_config);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->findorfail($request->study_config);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            // El registro no está vacío, devolver los recursos
            return StudyConfigResource::collection(collect([$studyConfig]));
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
     *     path="/api/v1/study-configs/{study_config}",
     *     summary="Update a study config",
     *     description="Updates an existing study config record",
     *     tags={"StudyConfigs"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_config",
     *         in="path",
     *         description="ID of the study config to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "investigationtypeid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="investigationtypeid",
     *                 type="integer",
     *                 description="ID of the investigation type",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="extraconfig",
     *                 type="object",
     *                 description="Additional configuration (optional)",
     *                 example={"key": "updated_value"}
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study config updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyConfig", type="integer", example=1),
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
     *         description="Study config not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $studyConfig = StudyConfig::findorfail($request->study_config);
            $validator = Validator::make($request->all(),[
                'studyid'               => ['required','integer',Rule::exists('studies', 'id')],
                'investigationtypeid'   => ['required','integer',Rule::exists('investigation_types', 'id')],
                'extraconfig'           => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{
                $studyConfig->study_id              = $request->studyid;
                    $studyConfig->investigationtype_id  = $request->investigationtypeid;
                    if (is_array($request->extraconfig)) {
                        $studyConfig->extraconfig = json_encode($request->extraconfig);
                    } else {
                        $studyConfig->extraconfig = $request->extraconfig; // Si ya es un string JSON válido
                    }
                    $studyConfig->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                    $studyConfig->lastupdatedby         = Auth::user()->id;
                    $studyConfig->save();

                return response()->json([
                    "success"       => true,
                    "studyConfig"   => $studyConfig->id,
                    "message"           => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/study-configs/{study_config}",
     *     summary="Delete a study config",
     *     description="Soft deletes a study config by setting is_deleted to true",
     *     tags={"StudyConfigs"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_config",
     *         in="path",
     *         description="ID of the study config to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study config deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyConfig", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study config not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $studyConfig = StudyConfig::Where('is_deleted', false)->findorfail($request->study_config);
            $studyConfig->is_deleted = True;
            $studyConfig->save();
            
            return response()->json([
                "success" => true,
                "studyConfig" => $studyConfig->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'TimePoint not found.'
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
