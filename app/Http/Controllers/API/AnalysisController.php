<?php
/**31/12/1960 */
namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\Analysis;
use App\Http\Requests\StoreAnalysisRequest;
use App\Http\Requests\UpdateAnalysisRequest;
use App\Http\Resources\AnalysisResource;
use App\Models\AnalysisRequest;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;
use App\Services\AnalysisService;

/**
 * Class AnalysisController
 * @package App\Http\Controllers
 *
 * @OA\PathItem(path="/api/v1/analysis")
 * @OA\SecurityScheme(
 *     securityScheme="Bearer",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Ingrese el token en el formato: `Bearer {token}`"
 * )
 */

class AnalysisController extends BaseApiController
{
    use PaginationTrait;

    protected AnalysisService $analysisService;

    public function __construct(AnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    /**
     * @OA\Get(
     *     path="/api/v1/analysis",
     *     summary="Get all analyses",
     *     tags={"Analysis"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="List all analyses"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */

    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);

        try {
            $analysis = $this->analysisService->getAllAnalyses($paginationParams['per_page']);

            if ($analysis->isEmpty()) {
                return $this->noContentResponse('This model is empty');
            }

            $payload = AnalysisResource::collection($analysis)->response()->getData(true);
            return $this->successResponse($payload);
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve analyses');
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAnalysisRequest $request)
    {
        try {
            $analysis = $this->analysisService->createAnalysis($request->validated());

            return $this->createdResponse(
                [
                    'id' => $analysis->id,
                ],
                'Analysis created correctly'
            );
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred while creating Analysis: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $analysi)
    {
        try {
            $analysis = $this->analysisService->getAnalysisById($analysi);

            return $this->successResponse(AnalysisResource::collection(collect([$analysis])));
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('Model not found.');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAnalysisRequest $request, int $analysi)
    {
        try {
            $analysis = $this->analysisService->updateAnalysis($analysi, $request->validated());

            return $this->successResponse(
                [
                    'id' => $analysis->id,
                ],
                'Analysis updated correctly'
            );
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('Model not found');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred while update Analysis: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $analysi)
    {
        try {
            $this->analysisService->deleteAnalysis($analysi);

            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('Model not found');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred while delete Analysis: ' . $e->getMessage());
        }
    }
    /**
     * get analysis by study id 
     */
    public function getBy_StudyId(Request $request, int $studyid){   
        $paginationParams = $this->validatePaginationParams($request);
        try {
            $analysis = $this->analysisService->getByStudyId($studyid, $paginationParams['per_page']);

            if ($analysis->isEmpty()) {
                return $this->notFoundResponse('Not found records');
            }

            $payload = AnalysisResource::collection($analysis)->response()->getData(true);
            return $this->successResponse($payload);
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to get analyses by study');
        }
    }

    /**
     * Get analysis by analysisrequest id
     */
    public function getByAnalysisRequest(Request $request, int $requestid){
        $paginationParams = $this->validatePaginationParams($request);
        try {
            $analysis = $this->analysisService->getByAnalysisRequest($requestid, $paginationParams['per_page']);

            if ($analysis->isEmpty()) {
                return $this->notFoundResponse('Not found records');
            }

            $payload = AnalysisResource::collection($analysis)->response()->getData(true);
            return $this->successResponse($payload);
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        }
    }
}
