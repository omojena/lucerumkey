<?php

namespace App\Http\Controllers\API;

use App\Events\Names_Compound_StudyEvent;
use App\Http\Controllers\Controller;
use App\Models\ExperimentalCondition;
use App\Http\Resources\ExperimentalConditionResource;
use App\Models\Compound;
use App\Models\Dosage;
use App\Models\Study;
use App\Services\CompoundService;
use Carbon\Carbon;
use Exception;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/experimental-conditions"
 * )
 */
class ExperimentalConditionController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/experimental-conditions",
     *     summary="Get all experimental conditions",
     *     description="Returns a paginated list of all experimental conditions with their associated studies",
     *     tags={"ExperimentalConditions"},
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
     *         description="Experimental conditions retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ExperimentalCondition")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No experimental conditions found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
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
        
        	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
        
            if ($experimentalConditions->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'messages' => 'This model is empty',
                ], Response::HTTP_NO_CONTENT);
            }
            return ExperimentalConditionResource::collection($experimentalConditions);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/experimental-conditions",
     *     summary="Create a new experimental condition",
     *     description="Creates a new experimental condition record with validation and WebSocket event broadcasting",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"dosageid", "studyid", "timepointid", "groupid"},
     *             @OA\Property(
     *                 property="dosageid",
     *                 type="integer",
     *                 description="ID of the dosage",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="timepointid",
     *                 type="integer",
     *                 description="ID of the time point",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="groupid",
     *                 type="integer",
     *                 description="ID of the group",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Experimental condition created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="experimental", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created successfully"),
     *             @OA\Property(property="list_compounds_ids", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="WebSocket broadcast error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The event could not be notified via WebSocket. Please verify that the server is online.")
     *         )
     *     )
     * )
     */
    public function store(Request $request, CompoundService $compoundService)
    {
        try {
            $validator = Validator::make($request->all(), [
                'dosageid'      => ['required','integer',Rule::exists('dosages', 'id')],
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'timepointid'   => ['required','integer',Rule::exists('time_points', 'id')],
                'groupid'       => ['required','integer',Rule::exists('groups', 'id')], 
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }else{    
                $experimentalCondition   = new ExperimentalCondition();
                $experimentalCondition->dosage_id       = $request->dosageid;
                $experimentalCondition->study_id        = $request->studyid;
                $experimentalCondition->timepoint_id    = $request->timepointid;
                $experimentalCondition->group_id        = $request->groupid;
                $experimentalCondition->lastupdatedby   = Auth::user()->id;                
                $experimentalCondition->ownercompany    = Auth::user()->company_id;                
                $experimentalCondition->save();

                // obtener el compound asociado al study
                try {
                    $list_name = $compoundService->getCompoundsByExperimental($request->studyid);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }

                return response()->json([
                    "success" => true,
                    "experimental" => $experimentalCondition->id,
                    "message" => "Created successfully",
                    "list_compounds_ids" => $list_name 
                ], Response::HTTP_CREATED);
            }
    
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/experimental-conditions/{experimental}",
     *     summary="Get a specific experimental condition",
     *     description="Returns the details of a specific experimental condition by ID",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="experimental",
     *         in="path",
     *         description="Experimental condition ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Experimental condition retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ExperimentalCondition"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No experimental condition found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Experimental condition not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(ExperimentalCondition $experimental)
    {
        try {
            	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)
            ->where('id', $experimental->id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                                                ->where('id', $experimental->id)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($experimentalConditions->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }            
                // El registro no está vacío, devolver los recursos
                return ExperimentalConditionResource::collection(collect($experimentalConditions));        
        } catch (\Throwable $th){
            throw $th;
    
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        }

    }

    /**
     * @OA\Put(
     *     path="/api/v1/experimental-conditions/{experimental}",
     *     summary="Update an experimental condition",
     *     description="Updates an existing experimental condition record with validation, study lock checks, and WebSocket event broadcasting",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="experimental",
     *         in="path",
     *         description="ID of the experimental condition to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"dosageid", "studyid", "timepointid", "groupid"},
     *             @OA\Property(
     *                 property="dosageid",
     *                 type="integer",
     *                 description="ID of the dosage",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="timepointid",
     *                 type="integer",
     *                 description="ID of the time point",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="groupid",
     *                 type="integer",
     *                 description="ID of the group",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Experimental condition updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="experimental", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Study is locked by another user",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This study is not locked by this user.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="WebSocket broadcast error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The event could not be notified via WebSocket. Please verify that the server is online.")
     *         )
     *     )
     * )
     */
    public function update(Request $request, CompoundService $compoundService)
    {
        try {
            $experimentalCondition = ExperimentalCondition::findOrFail($request->experimental);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'dosageid'      => ['required','integer',Rule::exists('dosages', 'id')],
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'timepointid'   => ['required','integer',Rule::exists('time_points', 'id')],
                'groupid'       => ['required','integer',Rule::exists('groups', 'id')],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::id())) {
                $experimentalCondition->dosage_id       = $request->dosageid;
                $experimentalCondition->study_id        = $request->studyid;
                $study->version++;
                $experimentalCondition->timepoint_id    = $request->timepointid;
                $experimentalCondition->group_id        = $request->groupid;
                $experimentalCondition->lastupdatedby   = Auth::user()->id;
                $experimentalCondition->ownercompany    = Auth::user()->company_id;                 
                $study->save();
                $experimentalCondition->save();

                
                 // obtener el compound asociado al study
                try {
                    $list_name = $compoundService->getCompoundsByExperimental($request->studyid);                  
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
                

                return response()->json([
                    "success" => true,
                    "experimental" => $experimentalCondition->id,
                    "message" => "Updated successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], 400);
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/experimental-conditions/{experimental}",
     *     summary="Delete an experimental condition",
     *     description="Deletes an experimental condition record (soft delete) with WebSocket event broadcasting",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="experimental",
     *         in="path",
     *         description="ID of the experimental condition to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Experimental condition deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="experimental", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Access denied - Owner company does not match or insufficient role",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Access denied: Owner company does not match.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="WebSocket broadcast error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The event could not be notified via WebSocket. Please verify that the server is online.")
     *         )
     *     )
     * )
     */
    public function destroy(Request $request, CompoundService $compoundService)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            $experimentalCondition = ExperimentalCondition::Where('is_deleted', false)->findOrFail($request->experimental);            
            // Verificar si el ownercompany coincide
            if($experimentalCondition->ownercompany == Auth::user()->company_id){
            $experimentalCondition->is_deleted = true;
            $experimentalCondition->deleted_at = Carbon::now();
            $experimentalCondition->save();
            // obtener el compound asociado al study
                try {
                    $list_name = $compoundService->getCompoundsByExperimental($experimentalCondition->study_id);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }

            return response()->json([
                "success" => true,
                "experimental" => $experimentalCondition->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        }
            return response()->json([
                'success' => false,
                'message' => 'Access denied: Owner company does not match.'
            ], 403);
        }elseif (Auth::user()->role == 4){
            $experimentalCondition = ExperimentalCondition::Where('is_deleted', false)->findOrFail($request->experimental);
            $experimentalCondition->is_deleted = true;
            $experimentalCondition->deleted_at = Carbon::now();
            $experimentalCondition->save();
            try {
                    $list_name = $compoundService->getCompoundsByExperimental($experimentalCondition->study_id);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
            

            return response()->json([
                "success" => true,
                "experimental" => $experimentalCondition->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        }
            return response()->json([
                'success' => false,
                'message' => 'Access denied: You do not have the right role.'
            ], 403);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/experimental-conditions/by-study",
     *     summary="Get experimental conditions by study ID",
     *     description="Returns experimental conditions filtered by study ID",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter experimental conditions",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Experimental conditions retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ExperimentalCondition"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No experimental conditions found for the study",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="not found records")
     *         )
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $experimentalCondition = ExperimentalCondition::Where('is_deleted',false)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        if ($experimentalCondition->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return ExperimentalConditionResource::collection($experimentalCondition);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/experimental-conditions/all-study-ids",
     *     summary="Get all study IDs with experimental conditions",
     *     description="Returns all study IDs that have associated experimental conditions",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ExperimentalCondition"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No experimental conditions found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="not found records")
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(){
        $experimentalCondition = ExperimentalCondition::Where('is_deleted',false)
                    ->whereNotNull('study_id')->paginate($paginationParams['per_page']);
        if ($experimentalCondition->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return ExperimentalConditionResource::collection($experimentalCondition);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/experimental-conditions/experimental-by-study-id",
     *     summary="Get experimental conditions by study ID with validation",
     *     description="Returns experimental conditions filtered by study ID with study validation",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter experimental conditions",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Experimental conditions retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ExperimentalCondition"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found or no experimental conditions found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Not Found Records")
     *         )
     *     )
     * )
     */
    public function ExperimentalByStudyId(Request $request){
        //verificar este endpoint 
        try {
            $study = Study::Where('is_deleted', false)->find($request->studyid);

            if (!$study) {
                return response()->json(['message' => 'Not Found']);
            }
        
            $experimentalConditions = ExperimentalCondition::where('is_deleted', false)
                        ->where('study_id', $request->studyid)->paginate($paginationParams['per_page']);

            if ($experimentalConditions->isEmpty()) {
                return response()->json([
                    'message' => 'Not Found Records'
                ]);
            }
            return ExperimentalConditionResource::collection($experimentalConditions);
            
        } catch (\Throwable $th) {
            throw $th;
        } 
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/experimental-conditions/deleted-by-list",
     *     summary="Delete multiple experimental conditions by list",
     *     description="Deletes multiple experimental conditions given a list of IDs",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"experimental"},
     *             @OA\Property(
     *                 property="experimental",
     *                 type="array",
     *                 description="Array of experimental condition IDs to delete",
     *                 @OA\Items(type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Experimental conditions deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Listing successfully deleted")
     *         )
     *     )
     * )
     */
    public function Deleted_by_list(Request $request) {
        $data = $request->json()->all();
        $list = [];
        foreach ($data['experimental'] as $experimental){
            $experimentals = ExperimentalCondition::Where('is_deleted',false)->Where('id',$experimental)->paginate($paginationParams['per_page']);
            foreach($experimentals as $exper){
                $exper->is_deleted = true;
                $exper->save();
            }
        }
        return response()->json([
            "success" => true,
            "message" => "Listing successfully deleted"
        ], 200);
    }

}
