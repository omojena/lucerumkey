<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/analysisrequests")
 */
use App\Events\CreateAnalysisEvent;
use App\Events\CreateResultFilesEvent;
use App\Http\Requests\StoreAnalysisRequestRequest;
use App\Http\Requests\UpdateAnalysisRequestRequest;
use App\Http\Resources\AnalysisequestResource;
use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\Notifiable;
use App\Models\Email;
use App\Models\Study;
use App\Notifications\EmailAnalysisRequestNotification;
use App\Notifications\EmailStudyNotification;
use App\Services\AnalysisRequestService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Traits\PaginationTrait;

class AnalysisRequestController extends BaseApiController
{
    use PaginationTrait;

    protected AnalysisRequestService $analysisRequestService;

    public function __construct(AnalysisRequestService $analysisRequestService)
    {
        $this->analysisRequestService = $analysisRequestService;
    }
    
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
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $analysisRequests = $this->analysisRequestService->getAllAnalysisRequests($paginationParams['per_page']);
            
            if ($analysisRequests->isEmpty()) {
                return $this->noContentResponse('No analysis requests available');
            }
            
            $response = [
                'success' => true,
                'data' => AnalysisequestResource::collection($analysisRequests),
                'message' => 'Analysis requests retrieved successfully',
                'current_page' => $analysisRequests->currentPage(),
                'per_page' => $analysisRequests->perPage(),
                'total' => $analysisRequests->total(),
                'last_page' => $analysisRequests->lastPage(),
                'from' => $analysisRequests->firstItem(),
                'to' => $analysisRequests->lastItem(),
            ];
            
            return response()->json($response, 200);
        } catch (Exception $e) {
            Log::error('Error fetching analysis requests: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving analysis requests');
        }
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
    public function store(StoreAnalysisRequestRequest $request)
    {
        try {
            $analysisRequest = $this->analysisRequestService->createAnalysisRequest(
                $request->validated(),
                Auth::user()
            );
            
            return $this->createdResponse(
                ['id' => $analysisRequest->id],
                'Analysis request created successfully'
            );
        } catch (Exception $e) {
            Log::error('Error creating analysis request: ' . $e->getMessage());
            return $this->serverErrorResponse('Error creating analysis request');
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
            $analysisRequest = $this->analysisRequestService->getAnalysisRequestById($analysisrequest->id);
            
            if (!$analysisRequest) {
                return $this->notFoundResponse('Analysis request not found');
            }
            
            return new AnalysisequestResource($analysisRequest);
        } catch (Exception $e) {
            Log::error('Error fetching analysis request: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving analysis request');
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
    public function update(UpdateAnalysisRequestRequest $request, AnalysisRequest $analysisrequest)
    {
        try {
            $updatedAnalysisRequest = $this->analysisRequestService->updateAnalysisRequest(
                $analysisrequest,
                $request->validated(),
                Auth::user()
            );
            
            return $this->successResponse(
                ['id' => $updatedAnalysisRequest->id],
                'Analysis request updated successfully'
            );
        } catch (Exception $e) {
            Log::error('Error updating analysis request: ' . $e->getMessage());
            return $this->serverErrorResponse('Error updating analysis request');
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
    public function destroy(AnalysisRequest $analysisrequest)
    {
        try {
            $this->analysisRequestService->deleteAnalysisRequest($analysisrequest, Auth::user());
            
            return $this->successResponse(
                ['id' => $analysisrequest->id],
                'Analysis request deleted successfully'
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('Analysis request not found');
        } catch (Exception $e) {
            Log::error('Error deleting analysis request: ' . $e->getMessage());
            return $this->serverErrorResponse('Error deleting analysis request');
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
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $analysisRequests = $this->analysisRequestService->getByStudyId(
                $request->studyid,
                $paginationParams['per_page']
            );
            
            if ($analysisRequests->isEmpty()) {
                return $this->noContentResponse('No analysis requests found for this study');
            }
            
            $response = [
                'success' => true,
                'data' => AnalysisequestResource::collection($analysisRequests),
                'message' => 'Analysis requests retrieved successfully',
                'current_page' => $analysisRequests->currentPage(),
                'per_page' => $analysisRequests->perPage(),
                'total' => $analysisRequests->total(),
                'last_page' => $analysisRequests->lastPage(),
                'from' => $analysisRequests->firstItem(),
                'to' => $analysisRequests->lastItem(),
            ];
            
            return response()->json($response, 200);
        } catch (Exception $e) {
            Log::error('Error fetching analysis requests by study ID: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving analysis requests');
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
        try {
            $studyIds = $this->analysisRequestService->getAllStudyIds();
            
            if ($studyIds->isEmpty()) {
                return $this->noContentResponse('No study IDs with analysis requests found');
            }
            
            return $this->successResponse(
                $studyIds->pluck('study_id'),
                'Study IDs with analysis requests retrieved successfully'
            );
        } catch (Exception $e) {
            Log::error('Error fetching study IDs: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving study IDs');
        }
    }
}
