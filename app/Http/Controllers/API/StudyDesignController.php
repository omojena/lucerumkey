<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\StudyDesign;
use App\Http\Requests\StoreStudyDesignRequest;
use App\Http\Requests\UpdateStudyDesignRequest;
use App\Http\Resources\StudyDesignResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;
use App\Services\StudyDesignService;

/**
 * @OA\PathItem(
 *     path="/api/v1/study-designs"
 * )
 */
class StudyDesignController extends BaseApiController
{
    use PaginationTrait;
    
    protected StudyDesignService $studyDesignService;

    public function __construct(StudyDesignService $studyDesignService)
    {
        $this->studyDesignService = $studyDesignService;
    }

    /**
     * @OA\Get(
     *     path="/api/v1/study-designs",
     *     summary="Get all study designs",
     *     description="Returns a paginated list of all study designs with role-based filtering",
     *     tags={"StudyDesigns"},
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
     *         description="Study designs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyDesign")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No study designs found",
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
        $design = $this->studyDesignService->getAllStudyDesigns($paginationParams['per_page']);

        if ($design->isEmpty()){
            return $this->noContentResponse('This model is empty');
        }
        $payload = StudyDesignResource::collection($design)->response()->getData(true);
        return $this->successResponse($payload);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/study-designs",
     *     summary="Create a new study design",
     *     description="Creates a new study design record",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Study design name (must be unique)",
     *                 example="Randomized Controlled Trial"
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
     *         description="Study design created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Study Design", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Study Design created correctly")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(StoreStudyDesignRequest $request)
    {
        try {
            $design = $this->studyDesignService->createStudyDesign($request->validated());
            return $this->createdResponse(['id' => $design->id], 'Study Design created correctly');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while creating the Study Design');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/study-designs/{studydesign}",
     *     summary="Get a specific study design",
     *     description="Returns the details of a specific study design by ID with role-based filtering",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studydesign",
     *         in="path",
     *         description="Study design ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study design retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyDesign"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study design not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(StudyDesign $studydesign)
    {
        try {
            $model = $this->studyDesignService->getStudyDesignById($studydesign->id);
            return $this->successResponse(StudyDesignResource::collection(collect([$model])));
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/study-designs/{studydesign}",
     *     summary="Update a study design",
     *     description="Updates an existing study design record",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studydesign",
     *         in="path",
     *         description="ID of the study design to update",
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
     *                 description="Study design name (must be unique)",
     *                 example="Randomized Controlled Trial"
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
     *         description="Study design updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Study Design", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Study Design Updated correctly")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study design not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateStudyDesignRequest $request)
    {
        try {
            $design = $this->studyDesignService->updateStudyDesign((int) $request->studydesign, $request->validated());
            return $this->successResponse(['id' => $design->id], 'Update successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while updating the Study Design');
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/study-designs/{studydesign}",
     *     summary="Delete a study design",
     *     description="Deletes a study design record (soft delete) with cascade updates to related studies",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studydesign",
     *         in="path",
     *         description="ID of the study design to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study design deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Study Design", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study design not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $this->studyDesignService->deleteStudyDesign((int) $request->studydesign);
            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred');
        }          
    }
}
