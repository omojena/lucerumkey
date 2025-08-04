<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/analysisrequests")
 */
use App\Events\CreateAnalysisEvent;
use App\Events\CreateResultFilesEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\AnalysisequestResource;
use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\Notifiable;
use App\Models\Email;
use App\Models\Study;
use App\Notifications\EmailAnalysisRequestNotification;
use App\Notifications\EmailStudyNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class AnalysisRequestController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/analysisrequests",
     *     summary="Get all analysis requests",
     *     description="Returns a paginated list of all non-deleted analysis requests. Admin users see all requests, regular users see only requests from their company.",
     *     tags={"Analysis Requests"},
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
     *         description="Analysis requests retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AnalysisRequest")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No analysis requests available",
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
                $analysis = AnalysisRequest::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                            ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($analysis->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return AnalysisequestResource::collection($analysis);      
    }

    /** 
     * Store a newly created resource in storage.
     */
    /**
     * @OA\Post(
     *     path="/api/v1/analysisrequests",
     *     summary="Create a new analysis request",
     *     description="Creates a new analysis request and triggers related events for analysis creation and result files",
     *     tags={"Analysis Requests"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyversion",
     *                 type="integer",
     *                 description="Study version (optional, defaults to current study version)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="configuration",
     *                 type="string",
     *                 description="Analysis configuration",
     *                 example="Standard configuration"
     *             ),
     *             @OA\Property(
     *                 property="invalid",
     *                 type="boolean",
     *                 description="Whether the request is invalid",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="notes",
     *                 type="string",
     *                 description="Additional notes",
     *                 example="Important notes about this analysis"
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
     *         description="Analysis request created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="analysis", type="integer", example=1),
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
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'studyversion'      => 'nullable|integer',
                'configuration'     => 'nullable|string',
                'invalid'           => 'nullable|boolean',
                'notes'             => 'nullable|string',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else{            
                $analysis = new AnalysisRequest();
                $study = Study::find($request->studyid);
                $analysis->study_id             = $request->studyid;
                $analysis->studyversion         = $request->has('studyversion') ? $request->studyversion : $study->version;
                $analysis->configuration        = $request->configuration;
                $analysis->invalid              = $request->has('invalid') ? $request->invalid : false;
                $analysis->notes                = $request->notes;
                $analysis->createdby            = Auth::user()->id;
                $analysis->ownercompany         = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysis->lastupdatedby        = Auth::user()->id;
                $analysis->save();

                $data = [
                    'request_id'     => $analysis->id,
                    'createdby'      => Auth::user()->id,
                    'ownercompany'   => Auth::user()->company_id,
                    'lastupdatedby'  => Auth::user()->id,  
                ];
                /**Create new Analysis */
                event(new CreateAnalysisEvent($data));

                /**Create new Result Files */
                $analysisid = Analysis::Where('is_deleted',false)->latest('id')->first();
                $data_result = [
                    'studyid'       => $request->studyid,
                    'analysisid'    => $analysisid->id,
                    'createdby'     => Auth::user()->id,
                    'ownercompany'  => Auth::user()->company_id,
                    'lastupdatedby'  => Auth::user()->id,
                ];
                event(new CreateResultFilesEvent($data_result));

                $email = [
                    'analysisid' => $analysis->id,
                ];
                // Crear una instancia del objeto notifiable con el correo fijo
                //$email = Email::where('user_id', 3)->first();

                
                //$email->notify(new EmailStudyNotification());               
        
                return response()->json([
                    "success"           => true,
                    "AnalysisRequestid" => $analysis->id,
                    "emial" => $email,
                    "message"           => "AnalysisRequest created correctly"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/analysisrequests/{analysisrequest}",
     *     summary="Get a specific analysis request",
     *     description="Returns the details of a specific analysis request by ID",
     *     tags={"Analysis Requests"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysisrequest",
     *         in="path",
     *         description="Analysis request ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis request retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AnalysisRequest"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis request not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(AnalysisRequest $analysisrequest)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                    ->where('id', $analysisrequest->id)->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->where('id', $analysisrequest->id)->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($analysis->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }else{
                return AnalysisequestResource::collection(collect([$analysis]));
            }            
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);
        } 
    }

    /**
     * @OA\Put(
     *     path="/api/v1/analysisrequests/{analysisrequest}",
     *     summary="Update an analysis request",
     *     description="Updates an existing analysis request with validation for study ownership and lock status",
     *     tags={"Analysis Requests"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysisrequest",
     *         in="path",
     *         description="ID of the analysis request to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyversion",
     *                 type="integer",
     *                 description="Study version",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="configuration",
     *                 type="string",
     *                 description="Analysis configuration",
     *                 example="Updated configuration"
     *             ),
     *             @OA\Property(
     *                 property="invalid",
     *                 type="boolean",
     *                 description="Whether the request is invalid",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="notes",
     *                 type="string",
     *                 description="Additional notes",
     *                 example="Updated notes"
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
     *         description="Analysis request updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="AnalysisRequest", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="AnalysisRequest updated correctly")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request - User not associated with company or study not locked by user",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis request not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $analysis = AnalysisRequest::findOrFail($request->analysisrequest);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'studyversion'      => 'nullable|integer',
                'configuration'     => 'nullable|string',
                'invalid'           => 'nullable|boolean',
                'notes'             => 'nullable|string',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }
            if ($analysis->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
                
            } elseif ($study->locked == false || ($study->locked == true && $study->lockedby == Auth::user()->id)) {
                $analysis->study_id         = $request->studyid;
                $analysis->studyversion     = $request->studyversion;
                $analysis->configuration    = $request->configuration;
                $analysis->invalid          = $request->has('invalid') ? $request->invalid : false;
                $analysis->notes            = $request->notes;
                $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysis->lastupdatedby    = Auth::user()->id;
                $analysis->save();

                return response()->json([
                    "success" => true,
                    "AnalysisRequest" => $analysis->id,
                    "message" => "AnalysisRequest updated correctly"
                ], Response::HTTP_OK);
            } else{
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while update Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/analysisrequests/{analysisrequest}",
     *     summary="Delete an analysis request",
     *     description="Soft deletes an analysis request by setting is_deleted to true",
     *     tags={"Analysis Requests"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysisrequest",
     *         in="path",
     *         description="ID of the analysis request to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis request deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="AnalysisRequest", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis request not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $analysis = AnalysisRequest::Where('is_deleted', false)->findOrFail($request->analysisrequest);
            $analysis->is_deleted = true;
            $analysis->deleted_at = Carbon::now();
            $analysis->save();

            return response()->json([
                "success" => true,
                "AnalysisRequest" => $analysis->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while update Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }               
    }

    /**
     * @OA\Get(
     *     path="/api/v1/analysisrequests/by-study",
     *     summary="Get analysis requests by study ID",
     *     description="Returns analysis requests filtered by study ID",
     *     tags={"Analysis Requests"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter analysis requests",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Analysis requests by study retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AnalysisRequest")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No analysis requests found for the study",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="Not found records")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){

        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }        

        if ($analysis->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'mensaje' => 'Not found records',
            ], Response::HTTP_NO_CONTENT);
        } else {
            // El registro no está vacío, devolver los recursos
            return AnalysisequestResource::collection($analysis);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/analysisrequests/all-study-ids",
     *     summary="Get all study IDs with analysis requests",
     *     description="Returns all study IDs that have associated analysis requests",
     *     tags={"Analysis Requests"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs with analysis requests retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AnalysisRequest")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No analysis requests found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is Empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getAll_StudyId(){
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }  
        
        if ($analysis->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'mensaje' => 'This model is Empty',
            ], Response::HTTP_OK);
        } else {
            // El registro no está vacío, devolver los recursos
            return AnalysisequestResource::collection($analysis);
        }
    }
}
