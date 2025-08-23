<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\TimePointResource;
use App\Models\ExperimentalCondition;
use App\Models\Study;
use App\Models\TimePoint;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;
use App\Services\TimePointService;
use App\Http\Requests\StoreTimePointRequest;
use App\Http\Requests\UpdateTimePointRequest;

/**
 * @OA\PathItem(
 *     path="/api/v1/timepoint"
 * )
 */
class TimePointController extends BaseApiController
{
    use PaginationTrait;
    
    protected TimePointService $timePointService;

    public function __construct(TimePointService $timePointService)
    {
        $this->timePointService = $timePointService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/timepoint",
     *     summary="Get all time points",
     *     description="Returns a paginated list of all time points",
     *     tags={"TimePoints"},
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
     *         description="Time points retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TimePoint")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No time points found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No time points found")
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
        $timePoint = $this->timePointService->getAllTimePoints($paginationParams['per_page']);
        
        if ($timePoint->isEmpty()) {
            return $this->noContentResponse('No time points found');
        }
        
        $payload = TimePointResource::collection($timePoint)->response()->getData(true);
        return $this->successResponse($payload);
    }

    
    /**
     * @OA\Post(
     *     path="/api/v1/timepoint",
     *     summary="Create a new time point",
     *     description="Creates a new time point record with validation and automatic index assignment",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Time point name (must be unique per study)",
     *                 example="Baseline"
     *             ),
     *             @OA\Property(
     *                 property="index",
     *                 type="integer",
     *                 description="Time point index (must be unique per study)",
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
     *         description="Time point created successfully",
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
    public function store(StoreTimePointRequest $request)
    {
        try {
            $timePoint = $this->timePointService->createTimePoint($request->validated());
            return $this->createdResponse(['id' => $timePoint->id], 'Created successfully');
        } catch(\Exception $e) {
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/timepoint/{timepoint}",
     *     summary="Get a specific time point",
     *     description="Returns the details of a specific time point by ID",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="timepoint",
     *         in="path",
     *         description="Time point ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Time point retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TimePoint"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Time point not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $model = $this->timePointService->getTimePointById((int) $request->timepoint);
            return $this->successResponse(TimePointResource::collection(collect([$model])));
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('TimePoint not found');
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/timepoint/{timepoint}",
     *     summary="Update a time point",
     *     description="Updates an existing time point record with validation, study lock checks, and index reordering",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="timepoint",
     *         in="path",
     *         description="ID of the time point to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Time point name (must be unique per study)",
     *                 example="Baseline"
     *             ),
     *             @OA\Property(
     *                 property="index",
     *                 type="integer",
     *                 description="New index/position for the time point",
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
     *         response=200,
     *         description="Time point updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object", @OA\Property(property="id", type="integer")),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Study not associated with user company or study locked",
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
     *         description="Time point not found or study not locked by user",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *         )
     *     )
     * )
     */
    public function update(UpdateTimePointRequest $request)
    {
        try {
            $timePoint = $this->timePointService->updateTimePoint((int) $request->timepoint, $request->validated());
            return $this->successResponse(['id' => $timePoint->id], 'Updated successfully');
        } catch (\DomainException $e) {
            return $this->badRequestResponse($e->getMessage());
        } catch (\RuntimeException $e) {
            return $this->badRequestResponse($e->getMessage());
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('TimePoint not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/timepoint_delete/{timepoint}",
     *     summary="Delete a time point",
     *     description="Deletes a time point record (soft delete) with index reordering",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="timepoint",
     *         in="path",
     *         description="ID of the time point to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Time point deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Time point not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $this->timePointService->deleteTimePoint((int) $request->timepoint);
            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('TimePoint not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }


    /**
     * Reeubicar index
     */
    public function reubicar_index_deleted( $study, $index){
        $query = TimePoint::where('is_deleted',false)->where('study_id', $study)
                        ->where('index', '>', $index)
                        ->decrement('index');
    }
    public function reubicar_index_modified( $study, $index, $old_index){
        $query = TimePoint::where('is_deleted',false)->where('study_id', $study);

        if ($old_index < $index) {
            $query->whereBetween('index', [$old_index + 1, $index])
                ->decrement('index');
        } else {
            $query->whereBetween('index', [$index, $old_index - 1])
                ->increment('index');
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/time-points/by-study",
     *     summary="Get time points by study ID",
     *     description="Returns time points filtered by study ID for the user's company",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter time points",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Time points retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TimePoint"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No time points found for the study",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/time-points/all-study-ids",
     *     summary="Get all study IDs with time points",
     *     description="Returns all study IDs that have associated time points for the user's company",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TimePoint"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No time points found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/time-points/timepoint-by-study-id",
     *     summary="Get time points by study ID with manual subjects check",
     *     description="Returns time points filtered by study ID, checking if study has manual subjects enabled",
     *     tags={"TimePoints"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter time points",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Time points retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TimePoint"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found, no time points found, or study has manual subjects enabled",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function TimepointByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }

        if ($study->manualsubjects) {
            return response()->json([
                'success' => false,
                'message' => 'This studio has the subjects manual in true'
            ]);
        }

        $timePoints = TimePoint::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $request->studyid)
                    ->paginate($paginationParams['per_page']);

        if ($timePoints->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], Response::HTTP_NOT_FOUND);
        }
        return TimePointResource::collection($timePoints);
    }
}
