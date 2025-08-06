<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreTargetClassRequest;
use App\Http\Requests\UpdateTargetClassRequest;
use App\Http\Resources\TargetClassResource;
use App\Models\TargetClass;
use App\Services\TargetClassService;
use App\Traits\PaginationTrait;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\PathItem(
 *     path="/api/v1/target-classes"
 * )
 */
class TargetClassController extends BaseApiController
{
    use PaginationTrait;

    protected TargetClassService $targetClassService;

    public function __construct(TargetClassService $targetClassService)
    {
        $this->targetClassService = $targetClassService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/target-classes",
     *     summary="Get all target classes",
     *     description="Returns a paginated list of all target classes",
     *     tags={"TargetClasses"},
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
     *         description="Target classes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TargetClass")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No target classes found",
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
    public function index(Request $request): JsonResponse
    {
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $targetClasses = $this->targetClassService->getAllTargetClasses($paginationParams['per_page']);
            
            if ($targetClasses->isEmpty()) {
                return $this->noContentResponse('No target classes available');
            }
            
            $response = [
                'success' => true,
                'data' => TargetClassResource::collection($targetClasses),
                'message' => 'Target classes retrieved successfully',
                'current_page' => $targetClasses->currentPage(),
                'per_page' => $targetClasses->perPage(),
                'total' => $targetClasses->total(),
                'last_page' => $targetClasses->lastPage(),
                'from' => $targetClasses->firstItem(),
                'to' => $targetClasses->lastItem(),
            ];
            
            return $this->successResponse($response, 'Target classes retrieved successfully');
            
        } catch (Exception $e) {
            return $this->errorResponse('Error retrieving target classes: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/target-classes",
     *     summary="Create a new target class",
     *     description="Creates a new target class record with validation",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Target class name (must be unique per company)",
     *                 example="Kinase"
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
     *         description="Target class created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="targetClass", type="integer", example=1),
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
    public function store(StoreTargetClassRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $targetClass = $this->targetClassService->createTargetClass($request->validated(), $user);
            
            return $this->successResponse([
                'targetClass' => $targetClass->id,
                'data' => new TargetClassResource($targetClass)
            ], 'Target class created successfully', 201);
            
        } catch (Exception $e) {
            return $this->errorResponse('Error creating target class: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/target-classes/{targetclass}",
     *     summary="Get a specific target class",
     *     description="Returns the details of a specific target class by ID",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetclass",
     *         in="path",
     *         description="Target class ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target class retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TargetClass"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(TargetClass $targetclass): JsonResponse
    {
        try {
            $targetClassData = $this->targetClassService->getTargetClassById($targetclass->id);
            
            if (!$targetClassData) {
                return $this->errorResponse('Target class not found', 404);
            }
            
            return $this->successResponse(new TargetClassResource($targetClassData), 'Target class retrieved successfully');
            
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Target class not found', 404);
        } catch (Exception $e) {
            return $this->errorResponse('Error retrieving target class: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/target-classes/{targetclass}",
     *     summary="Update a target class",
     *     description="Updates an existing target class record with validation",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetclass",
     *         in="path",
     *         description="ID of the target class to update",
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
     *                 description="Target class name (must be unique per company)",
     *                 example="Kinase"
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
     *         description="Target class updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="targetClass", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="User does not have associated company",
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
     *         description="Target class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateTargetClassRequest $request, TargetClass $targetclass): JsonResponse
    {
        try {
            $user = Auth::user();
            $targetClass = $this->targetClassService->updateTargetClass($targetclass, $request->validated(), $user);
            
            return $this->successResponse([
                'targetClass' => $targetClass->id,
                'data' => new TargetClassResource($targetClass)
            ], 'Target class updated successfully');
            
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Target class not found', 404);
        } catch (Exception $e) {
            return $this->errorResponse('Error updating target class: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/target-classes/{targetclass}",
     *     summary="Delete a target class",
     *     description="Deletes a target class record (soft delete)",
     *     tags={"TargetClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetclass",
     *         in="path",
     *         description="ID of the target class to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target class deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="targetClass", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(TargetClass $targetclass): JsonResponse
    {
        try {
            $user = Auth::user();
            $this->targetClassService->deleteTargetClass($targetclass, $user);
            
            return $this->successResponse([
                'targetClass' => $targetclass->id
            ], 'Target class deleted successfully');
            
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Target class not found', 404);
        } catch (Exception $e) {
            return $this->errorResponse('Error deleting target class: ' . $e->getMessage(), 500);
        }
    }
}
