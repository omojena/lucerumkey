<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;
use App\Models\StudyType;
use App\Http\Requests\UpdateStudyTypeRequest;
use App\Http\Resources\StudyTypeResource;
use App\Models\TargetActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;
use App\Services\StudyTypeService;
use App\Http\Requests\StoreStudyTypeRequest;

/**
 * @OA\PathItem(
 *     path="/api/v1/study-types"
 * )
 */
class StudyTypeController extends BaseApiController
{
    use PaginationTrait;

    protected StudyTypeService $studyTypeService;

    public function __construct(StudyTypeService $studyTypeService)
    {
        $this->studyTypeService = $studyTypeService;
    }
    
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        $studyType = $this->studyTypeService->getAllStudyTypes($paginationParams['per_page']);

        if ($studyType->isEmpty()) {
            return $this->noContentResponse('This model is empty');
        }

        $payload = StudyTypeResource::collection($studyType)->response()->getData(true);
        return $this->successResponse($payload);
    }

    public function store(StoreStudyTypeRequest $request)
    {
        try {
            $studyType = $this->studyTypeService->createStudyType($request->validated());

            return $this->createdResponse(['id' => $studyType->id], 'Created successfully');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while creating the study type');
        }
    }

    public function show(StudyType $studytype)
    {
        try {
            $model = $this->studyTypeService->getStudyTypeById($studytype->id);
            return $this->successResponse(StudyTypeResource::collection(collect([$model])));
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        }
    }

    public function update(UpdateStudyTypeRequest $request)
    {
        try {
            $studyType = $this->studyTypeService->updateStudyType((int) $request->studytype, $request->validated());
            return $this->successResponse(['id' => $studyType->id], 'Update successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred while updating the study type');
        }
    }

    public function destroy(Request $request)
    {
        try {
            $this->studyTypeService->deleteStudyType((int) $request->studytype);
            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('An error occurred');
        }        
    }
}
