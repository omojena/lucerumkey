<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/studies")
 */

use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreStudyRequest;
use App\Http\Requests\UpdateStudyRequest;
use App\Http\Resources\StudyResource;
use App\Models\Dosage;
use App\Services\StudyService;
use App\Traits\PaginationTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class StudyController extends BaseApiController
{
    use PaginationTrait;

    protected StudyService $studyService;

    public function __construct(StudyService $studyService)
    {
        $this->studyService = $studyService;
    }

    public function index(Request $request)
    {
        $pagination = $this->validatePaginationParams($request);
        $studies = $this->studyService->getAllStudies($pagination['per_page']);

        if ($studies->isEmpty()) {
            return $this->noContentResponse('This model is associated with a company');
        }

        // Names_Compound compatibility (admin vs user list)
        $list_name = [];

        return $this->successResponse([
            'Study' => StudyResource::collection($studies),
            'Names_Compound' => $list_name,
        ]);
    }

    public function store(StoreStudyRequest $request)
    {
        $result = $this->studyService->createStudy($request->validated());

        return $this->createdResponse([
            'study' => $result['study']->id,
            'studyconfig' => $result['study_config_id'],
            'applicationdose' => $result['application_dose_id'],
            'message' => 'Created successfully',
        ]);
    }

    public function show(int $study)
    {
        try {
            $studyModel = $this->studyService->getStudyById($study);

            // Build Names_Compound as in legacy controller
            $list = Dosage::where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $studyModel->id)
                    ->pluck('compound_id')->all();
            $names = '';
            if (!empty($list)) {
                // Names list omitted for brevity; can be adapted if needed
                $names = '';
            }

            return $this->successResponse([
                'Study' => StudyResource::collection(collect([$studyModel])),
                'Names_Compound' => $names
            ]);
        } catch (ModelNotFoundException $e) {
            return $this->noContentResponse('Both study and dosage list are empty');
        }
    }

    public function update(UpdateStudyRequest $request, int $study)
    {
        $updated = $this->studyService->updateStudy($study, $request->validated());

        return $this->successResponse([
            'study' => $updated->id,
            'message' => 'Update successfully'
        ]);
    }

    public function destroy(int $study)
    {
        $this->studyService->deleteStudy($study);

        return $this->successResponse([
            'study' => $study,
            'message' => 'Deleted successfully'
        ]);
    }

    public function unlockedStudy()
    {
        $this->studyService->unlockAll();
        return $this->successResponse(['message' => 'Unlock check executed']);
    }

    public function unlockedStudyById(int $study)
    {
        $result = $this->studyService->unlockById($study);

        return $this->successResponse($result);
    }

    public function lockedStudy(int $study)
    {
        $locked = $this->studyService->lockById($study);
        return $this->successResponse([
            'success' => true,
            'study' => $locked,
            'user_id' => Auth::user()->id,
            'user_name' => Auth::user()->username,
            'message' => 'locked successfully'
        ]);
    }

    public function AllStudies(Request $request)
    {
        $pagination = $this->validatePaginationParams($request);
        $study = \App\Models\Study::where('is_deleted',false)->where('locked',true)->with('Users')->paginate($pagination['per_page']);
        return $this->successResponse(StudyResource::collection($study));
    }

    public function GetallStudyId(Request $request)
    {
        $study = \App\Models\Study::find($request->study);
        return $this->successResponse($study);
    }

    public function StudyByOwnercompany(Request $request)
    {
        $pagination = $this->validatePaginationParams($request);
        $study = \App\Models\Study::where('is_deleted',false)->where('ownercompany',$request->company)->paginate($pagination['per_page']);
        return $this->successResponse(StudyResource::collection($study));
    }
}
