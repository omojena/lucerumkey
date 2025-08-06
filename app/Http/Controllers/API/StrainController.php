<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/strains")
 */
use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreStrainRequest;
use App\Http\Requests\UpdateStrainRequest;
use App\Http\Resources\StrainResource;
use App\Models\Strain;
use App\Services\StrainService;
use App\Traits\PaginationTrait;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class StrainController extends BaseApiController
{
    use PaginationTrait;

    protected StrainService $strainService;

    public function __construct(StrainService $strainService)
    {
        $this->strainService = $strainService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/strains",
     *     summary="Get all strains",
     *     description="Returns a paginated list of all non-deleted strains",
     *     tags={"Strains"},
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
     *         description="Strains list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Strain")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No strains available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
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
    public function index(Request $request): JsonResponse
    {
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $strains = $this->strainService->getAllStrains($paginationParams['per_page']);
            
            if ($strains->isEmpty()) {
                return $this->noContentResponse('No strains available');
            }
            
            $response = [
                'success' => true,
                'data' => StrainResource::collection($strains),
                'message' => 'Strains retrieved successfully',
                'current_page' => $strains->currentPage(),
                'per_page' => $strains->perPage(),
                'total' => $strains->total(),
                'last_page' => $strains->lastPage(),
                'from' => $strains->firstItem(),
                'to' => $strains->lastItem(),
            ];
            
            return $this->successResponse($response, 'Strains retrieved successfully');
            
        } catch (Exception $e) {
            return $this->errorResponse('Error retrieving strains: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/strains",
     *     summary="Create a new strain",
     *     description="Creates a new strain and emits a real-time WebSocket event",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Strain name",
     *                 example="Strain A"
     *             ),
     *             @OA\Property(
     *                 property="specieid",
     *                 type="integer",
     *                 description="ID of the species it belongs to",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Strain created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="strain", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(StoreStrainRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $strain = $this->strainService->createStrain($request->validated(), $user);
            
            return $this->successResponse([
                'strain' => $strain->id,
                'data' => new StrainResource($strain)
            ], 'Strain created successfully', 201);
            
        } catch (Exception $e) {
            return $this->errorResponse('Error creating strain: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/strains/{strain}",
     *     summary="Get a specific strain",
     *     description="Returns the details of a specific strain by ID",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="strain",
     *         in="path",
     *         description="Strain ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Strain retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Strain"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Strain not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Strain not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Strain $strain): JsonResponse
    {
        try {
            $strainData = $this->strainService->getStrainById($strain->id);
            
            if (!$strainData) {
                return $this->errorResponse('Strain not found', 404);
            }
            
            return $this->successResponse(new StrainResource($strainData), 'Strain retrieved successfully');
            
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Strain not found', 404);
        } catch (Exception $e) {
            return $this->errorResponse('Error retrieving strain: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/strains/{strain}",
     *     summary="Update a strain",
     *     description="Updates an existing strain and emits a real-time WebSocket event",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="strain",
     *         in="path",
     *         description="ID of the strain to update",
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
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Strain name",
     *                 example="Strain A"
     *             ),
     *             @OA\Property(
     *                 property="specieid",
     *                 type="integer",
     *                 description="ID of the species it belongs to",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Strain updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="strain", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateStrainRequest $request, Strain $strain): JsonResponse
    {
        try {
            $user = Auth::user();
            $updatedStrain = $this->strainService->updateStrain($strain, $request->validated(), $user);
            
            return $this->successResponse([
                'strain' => $updatedStrain->id,
                'data' => new StrainResource($updatedStrain)
            ], 'Strain updated successfully');
            
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Strain not found', 404);
        } catch (Exception $e) {
            return $this->errorResponse('Error updating strain: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/strains/{strain}",
     *     summary="Delete a strain",
     *     description="Deletes a strain and emits a real-time WebSocket event",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="strain",
     *         in="path",
     *         description="ID of the strain to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Strain deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="strain", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Strain not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete strain because it is referenced by other records",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Strain $strain): JsonResponse
    {
        try {
            $user = Auth::user();
            $this->strainService->deleteStrain($strain, $user);
            
            return $this->successResponse([
                'strain' => $strain->id
            ], 'Strain deleted successfully');
            
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Strain not found', 404);
        } catch (Exception $e) {
            return $this->errorResponse('Error deleting strain: ' . $e->getMessage(), 500);
        }
    }
}
