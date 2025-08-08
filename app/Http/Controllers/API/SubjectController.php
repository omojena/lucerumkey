<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/subjects")
 */
use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\StudyIDSubjectResource;
use App\Http\Resources\SubjectResources;
use App\Models\Dosage;
use App\Models\Study;
use App\Services\SubjectService;
use App\Traits\PaginationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SubjectController extends BaseApiController
{
    use PaginationTrait;

    protected SubjectService $subjectService;

    public function __construct(SubjectService $subjectService)
    {
        $this->subjectService = $subjectService;
    }

    public function index(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);
        $subjects = $this->subjectService->getAllSubjects($paginationParams['per_page']);

        if ($subjects->isEmpty()) {
            return $this->noContentResponse('This model is associated with a company');
        }

        return SubjectResources::collection($subjects);
    }

    public function store(StoreSubjectRequest $request)
    {
        $subject = $this->subjectService->createSubject($request->validated());

        return $this->createdResponse([
            'subject' => $subject->id,
            'message' => 'Created successfully'
        ]);
    }

    public function show(int $subject)
    {
        try {
            $subjectModel = $this->subjectService->getSubjectById($subject);
            return SubjectResources::collection(collect([$subjectModel]));
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('This model not found');
        }
    }

    public function update(UpdateSubjectRequest $request, int $subject)
    {
        $updated = $this->subjectService->updateSubject($subject, $request->validated());

        return $this->successResponse([
            'subject' => $updated->id,
            'msg' => 'Update successfully'
        ]);
    }

    public function destroy(int $subject)
    {
        $this->subjectService->deleteSubject($subject);

        return $this->successResponse([
            'subject' => $subject,
            'message' => 'Deleted successfully'
        ]);
    }

    public function getBy_StudyId(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);

        $subjects = \App\Models\Subject::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);

        if ($subjects->isEmpty()) {
            return $this->successResponse([
                'message' => 'This user does not have an associated company.'
            ]);
        }
        return StudyIDSubjectResource::collection($subjects);
    }

    public function getAll_StudyId(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        $subjects = \App\Models\Subject::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);

        if ($subjects->isEmpty()) {
            return $this->successResponse([
                'message' => 'This user does not have an associated company.'
            ]);
        }
        return StudyIDSubjectResource::collection($subjects);
    }

    public function GetallStudyId(Request $request){
        $study = Study::Where('is_deleted',false)->find($request->study);
        if (!$study) {
            return $this->notFoundResponse('Not Found');
        }

        $paginationParams = $this->validatePaginationParams($request);
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            $subjects = \App\Models\Subject::where('is_deleted', false)
                ->where('ownercompany', Auth::user()->company_id)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $dosages = Dosage::where('is_deleted', false)
                ->where('ownercompany', Auth::user()->company_id)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $groups = \App\Models\Group::where('is_deleted', false)
                ->where('ownercompany', Auth::user()->company_id)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $experimentals = \App\Models\ExperimentalCondition::where('is_deleted', false)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $timepoints = \App\Models\TimePoint::where('is_deleted', false)
                ->where('ownercompany', Auth::user()->company_id)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
        } else {
            $subjects = \App\Models\Subject::where('is_deleted', false)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $dosages = Dosage::where('is_deleted', false)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $groups = \App\Models\Group::where('is_deleted', false)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $experimentals = \App\Models\ExperimentalCondition::where('is_deleted', false)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
            $timepoints = \App\Models\TimePoint::where('is_deleted', false)
                ->where('study_id', $study->id)
                ->paginate($paginationParams['per_page']);
        }

        return $this->successResponse([
            'subject' => $subjects,
            'dosages' => $dosages,
            'timepoint' => $timepoints,
            'group' => $groups,
            'experimental condition' => $experimentals
        ]);
    }

    public function Deleted_by_list(Request $request){
        $paginationParams = $this->validatePaginationParams($request);

        $data = $request->json()->all();
        foreach ($data['subject'] as $key){
            $subjects = \App\Models\Subject::Where('is_deleted',false)->Where('id',$key)->paginate($paginationParams['per_page']);
            foreach($subjects as $s){
                $s->is_deleted = true;    
                $s->save();
            }
        }
        return $this->successResponse(['message' => 'Listing deleted successfully']);
    }
}
