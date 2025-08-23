<?php

namespace App\Http\Controllers\API;

use App\Events\Names_Compound_StudyEvent;
use App\Models\ExperimentalCondition;
use App\Http\Resources\ExperimentalConditionResource;
use App\Models\Compound;
use App\Models\Dosage;
use App\Models\Study;
use App\Services\CompoundService;
use App\Services\ExperimentalConditionService;
use App\Http\Requests\StoreExperimentalConditionRequest;
use App\Http\Requests\UpdateExperimentalConditionRequest;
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
 *     path="/api/v1/experimental"
 * )
 */
class ExperimentalConditionController extends BaseApiController
{
    use PaginationTrait;
    
    protected ExperimentalConditionService $experimentalConditionService;

    public function __construct(ExperimentalConditionService $experimentalConditionService)
    {
        $this->experimentalConditionService = $experimentalConditionService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/experimental",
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
     *             @OA\Property(property="messages", type="string", example="No experimental conditions found")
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
        
        try {
            $experimentalConditions = $this->experimentalConditionService->getAllExperimentalConditions($paginationParams['per_page']);
            
            if ($experimentalConditions->isEmpty()) {
                return $this->noContentResponse('No experimental conditions found');
            }
            
            $payload = ExperimentalConditionResource::collection($experimentalConditions)->response()->getData(true);
            return $this->successResponse($payload);
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve experimental conditions');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/experimental",
     *     summary="Create a new experimental condition",
     *     description="Creates a new experimental condition record with validation and WebSocket event broadcasting",
     *     tags={"ExperimentalConditions"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "compoundid", "timepointid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundid",
     *                 type="integer",
     *                 description="ID of the compound",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="timepointid",
     *                 type="integer",
     *                 description="ID of the time point",
     *                 example=1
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
     *         description="Experimental condition created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object", @OA\Property(property="id", type="integer")),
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
    public function store(StoreExperimentalConditionRequest $request, CompoundService $compoundService)
    {
        try {
            $experimentalCondition = $this->experimentalConditionService->createExperimentalCondition($request->validated());

            // obtener el compound asociado al study
            try {
                $list_name = $compoundService->getCompoundsByExperimental($request->studyid);                
                broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition, $list_name))->toOthers();
            } catch (BroadcastException $e) {
                // Log the error but don't fail the request
                \Log::error('WebSocket broadcast error: ' . $e->getMessage());
            }

            return $this->createdResponse(['id' => $experimentalCondition->id], 'Created successfully');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while creating ExperimentalCondition: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/experimental/{experimental}",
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
     *         response=404,
     *         description="Experimental condition not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $model = $this->experimentalConditionService->getExperimentalConditionById((int) $request->experimental);
            return $this->successResponse(ExperimentalConditionResource::collection(collect([$model])));
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('ExperimentalCondition not found');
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
     * @OA\Put(
     *     path="/api/v1/experimental_delete/{experimental}",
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
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Experimental condition not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request, CompoundService $compoundService)
    {
        try {
            $experimentalCondition = $this->experimentalConditionService->getExperimentalConditionById((int) $request->experimental);
            
            // Delete the experimental condition
            $this->experimentalConditionService->deleteExperimentalCondition((int) $request->experimental);
            
            // Broadcast WebSocket event
            try {
                $list_name = $compoundService->getCompoundsByExperimental($experimentalCondition->study_id);                
                broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition, $list_name))->toOthers();
            } catch (BroadcastException $e) {
                // Log the error but don't fail the request
                \Log::error('WebSocket broadcast error: ' . $e->getMessage());
            }

            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('ExperimentalCondition not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred: ' . $e->getMessage());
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
