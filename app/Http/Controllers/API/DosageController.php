<?php

namespace App\Http\Controllers\API;

use App\Events\Names_Compound_StudyEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\DosageResources;
use App\Http\Resources\LevelUnitbyDosageResources;
use App\Models\Dosage;
use App\Models\ExperimentalCondition;
use App\Models\Study;
use App\Services\CompoundService;
use Carbon\Carbon;
use Exception;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;
use App\Services\DosageService;
use App\Http\Requests\StoreDosageRequest;
use App\Http\Requests\UpdateDosageRequest;

/**
 * @OA\PathItem(
 *     path="/api/v1/dosage"
 * )
 */
class DosageController extends BaseApiController
{
    use PaginationTrait;
    
    protected DosageService $dosageService;

    public function __construct(DosageService $dosageService)
    {
        $this->dosageService = $dosageService;
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage",
     *     summary="Get all dosages",
     *     description="Returns a paginated list of all dosages with their associated dose routes and studies",
     *     tags={"Dosages"},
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
     *         description="Dosages retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dosages found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No dosages found")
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
        $dosage = $this->dosageService->getAllDosages($paginationParams['per_page']);
        if ($dosage->isEmpty()) {
            return $this->noContentResponse('No dosages found');
        }
        $payload = DosageResources::collection($dosage)->response()->getData(true);
        return $this->successResponse($payload);
    }

    
    /**
     * @OA\Post(
     *     path="/api/v1/dosage",
     *     summary="Create a new dosage",
     *     description="Creates a new dosage record with validation",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "routeid", "compoundid", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="routeid",
     *                 type="integer",
     *                 description="ID of the dose route",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundid",
     *                 type="integer",
     *                 description="ID of the compound",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="level",
     *                 type="integer",
     *                 description="Dosage level",
     *                 example=10
     *             ),
     *             @OA\Property(
     *                 property="levelunit",
     *                 type="integer",
     *                 description="ID of the level unit",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Dosage name (must be unique per study)",
     *                 example="Dosage A"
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
     *         description="Dosage created successfully",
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
    public function store(StoreDosageRequest $request)
    {
        try{
            $dosage = $this->dosageService->createDosage($request->validated());
            return $this->createdResponse(['id' => $dosage->id], 'Created successfully');
        } catch(\Exception $e){
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage/{dosage}",
     *     summary="Get a specific dosage",
     *     description="Returns the details of a specific dosage by ID",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosage",
     *         in="path",
     *         description="Dosage ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosage retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $model = $this->dosageService->getDosageById((int) $request->dosage);
            return $this->successResponse(DosageResources::collection(collect([$model])));
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('Dosage not found');
        }
    }

    
    /**
     * @OA\Put(
     *     path="/api/v1/dosage/{dosage}",
     *     summary="Update a dosage",
     *     description="Updates an existing dosage record with validation and study lock checks",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosage",
     *         in="path",
     *         description="ID of the dosage to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "routeid", "compoundid", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="routeid",
     *                 type="integer",
     *                 description="ID of the dose route",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundid",
     *                 type="integer",
     *                 description="ID of the compound",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="level",
     *                 type="integer",
     *                 description="Dosage level",
     *                 example=10
     *             ),
     *             @OA\Property(
     *                 property="levelunit",
     *                 type="integer",
     *                 description="ID of the level unit",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Dosage name (must be unique per study)",
     *                 example="Dosage A"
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
     *         description="Dosage updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object", @OA\Property(property="id", type="integer")),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request - Study not associated with user company or study locked",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateDosageRequest $request, CompoundService $compoundService)
    {
        try{
            $dosage = $this->dosageService->updateDosage((int) $request->dosage, $request->validated());

            try {
                $dosageid = ExperimentalCondition::where('is_deleted', false)
                            ->where('ownercompany', Auth::user()->company_id)                                
                            ->pluck('dosage_id');

                if ($dosageid->isNotEmpty()) {
                    $list_name = $compoundService->getCompoundsByDosage($dosageid, $dosage->study_id);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $dosage, $list_name))->toOthers();
                }   
                
            } catch (BroadcastException $e) {
                return $this->errorResponse('The event could not be notified via WebSocket. Please verify that the server is online.', 500);
            }

            return $this->successResponse(['id' => $dosage->id], 'Updated successfully');
        } catch (\DomainException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('Dosage not found');
        } catch(\Exception $e){
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/dosage_delete/{dosage}",
     *     summary="Delete a dosage",
     *     description="Deletes a dosage record (soft delete)",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosage",
     *         in="path",
     *         description="ID of the dosage to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosage deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     *     )
     */
    public function destroy(Request $request)
    {
        try {
            $this->dosageService->deleteDosage((int) $request->dosage);
            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('Dosage not found');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage/by-study",
     *     summary="Get dosages by study ID",
     *     description="Returns dosages filtered by study ID",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosages retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dosages found for the study",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No dosages found for the study")
     *         )
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $paginationParams = $this->validatePaginationParams($request);
        $dosage = $this->dosageService->getDosagesByStudyId($request->studyid, $paginationParams['per_page']);
        if ($dosage->isEmpty()) {
            return $this->noContentResponse('No dosages found for the study');
        }
        return DosageResources::collection($dosage);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage/all-study-ids",
     *     summary="Get all study IDs with dosages",
     *     description="Returns all study IDs that have associated dosages",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="integer"))
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(){
        $paginationParams = $this->validatePaginationParams(request());
        $dosage = $this->dosageService->getAllStudyIdsWithDosages($paginationParams['per_page']);
        if ($dosage->isEmpty()) {
            return $this->noContentResponse('No study IDs with dosages found');
        }
        return DosageResources::collection($dosage);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage/dosage-by-study-id",
     *     summary="Get dosages by study ID with details",
     *     description="Returns dosages with their details filtered by study ID",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosages retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found or manual subjects enabled",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function DosageByStudyId(Request $request){
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $dosages = $this->dosageService->getDosagesByStudyIdWithManualCheck($request->studyid, $paginationParams['per_page']);
            return DosageResources::collection($dosages);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/dosage/delete-dosage",
     *     summary="Delete dosage by ID",
     *     description="Deletes a dosage record by ID (soft delete)",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageid",
     *         in="query",
     *         description="ID of the dosage to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosage deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function DeleteDosage(Request $request){
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $result = $this->dosageService->deleteDosagesByCompoundAndStudy($request->compound, $request->study, $paginationParams['per_page']);
            return $this->successResponse($result, 'Dosages deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage/level-unit-by-dosage",
     *     summary="Get level units by dosage",
     *     description="Returns level units associated with a specific dosage",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageid",
     *         in="query",
     *         description="Dosage ID to get level units",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Level units retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */
    public function LevelUnitByDosage(Request $request){
        $paginationParams = $this->validatePaginationParams($request);
        $dosage = $this->dosageService->getLevelUnitsByDosage($request->dosage, $paginationParams['per_page']);
        return LevelUnitbyDosageResources::collection($dosage);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosage/level-unit-by-dosage-all",
     *     summary="Get all level units by dosage",
     *     description="Returns all level units associated with a specific dosage",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageid",
     *         in="query",
     *         description="Dosage ID to get all level units",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="All level units retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */
    public function LevelUnitByDosage_all(Request $request){
        $paginationParams = $this->validatePaginationParams($request);
        $dosage = $this->dosageService->getAllLevelUnitsByDosage($paginationParams['per_page']);
        return LevelUnitbyDosageResources::collection($dosage);                 
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/dosage/delete-dosage-by-compound",
     *     summary="Delete dosages by compound and study",
     *     description="Deletes dosages filtered by compound ID and study ID (soft delete)",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound",
     *         in="query",
     *         description="Compound ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="study",
     *         in="query",
     *         description="Study ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosages deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No dosages found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function DeleteDosagebyCompound(Request $request){
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $result = $this->dosageService->deleteDosagesByCompoundAndStudy($request->compound, $request->study, $paginationParams['per_page']);
            return $this->successResponse($result, 'Dosages deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
