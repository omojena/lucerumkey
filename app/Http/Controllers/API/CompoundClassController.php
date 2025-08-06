<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreCompoundClassRequest;
use App\Http\Requests\UpdateCompoundClassRequest;
use App\Http\Resources\CompoundClassResource;
use App\Models\CompoundClass;
use App\Services\CompoundClassService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @OA\PathItem(
 *     path="/api/v1/compound-classes"
 * )
 */
class CompoundClassController extends BaseApiController
{
    protected CompoundClassService $compoundClassService;

    public function __construct(CompoundClassService $compoundClassService)
    {
        $this->compoundClassService = $compoundClassService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/compound-classes",
     *     summary="Get all compound classes",
     *     description="Returns a paginated list of all compound classes with role-based filtering",
     *     tags={"CompoundClasses"},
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
     *         description="Compound classes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CompoundClass")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compound classes found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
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
            $perPage = $request->get('per_page', 15);
            $compoundClasses = $this->compoundClassService->getAllCompoundClasses($perPage);

            if ($compoundClasses->isEmpty()) {
                return $this->successResponse(
                    'No compound classes found',
                    [],
                    Response::HTTP_OK
                );
            }

            return CompoundClassResource::collection($compoundClasses);
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to retrieve compound classes: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/compound-classes",
     *     summary="Create a new compound class",
     *     description="Creates a new compound class record with company-specific validation",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Name of the compound class (must be unique per company)",
     *                 example="Organic Compounds"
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
     *         description="Compound class created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created Successfully")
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
    public function store(StoreCompoundClassRequest $request)
    {
        try {
            $compoundClass = $this->compoundClassService->createCompoundClass(
                $request->validated(),
                auth()->user()
            );

            return $this->successResponse(
                'Compound class created successfully',
                new CompoundClassResource($compoundClass),
                Response::HTTP_CREATED
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to create compound class: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/compound-classes/{compoundclass}",
     *     summary="Get a specific compound class",
     *     description="Returns the details of a specific compound class by ID with role-based filtering",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundclass",
     *         in="path",
     *         description="Compound class ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound class retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CompoundClass"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compound class found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(CompoundClass $compoundclass)
    {
        try {
            $compoundClass = $this->compoundClassService->getCompoundClassById($compoundclass->id);

            if (!$compoundClass) {
                return $this->errorResponse(
                    'Compound class not found',
                    Response::HTTP_NOT_FOUND
                );
            }

            return new CompoundClassResource($compoundClass);
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to retrieve compound class: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/compound-classes/{compoundclass}",
     *     summary="Update a compound class",
     *     description="Updates an existing compound class record with company-specific validation",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundclass",
     *         in="path",
     *         description="ID of the compound class to update",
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
     *                 description="Name of the compound class (must be unique per company)",
     *                 example="Organic Compounds"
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
     *         description="Compound class updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update Successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="User does not have associated company",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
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
    public function update(UpdateCompoundClassRequest $request, CompoundClass $compoundclass)
    {
        try {
            $compoundClass = $this->compoundClassService->updateCompoundClass(
                $compoundclass,
                $request->validated(),
                auth()->user()
            );

            return $this->successResponse(
                'Compound class updated successfully',
                new CompoundClassResource($compoundClass),
                Response::HTTP_OK
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to update compound class: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/compound-classes/{compoundClass}",
     *     summary="Delete a compound class",
     *     description="Deletes a compound class record (soft delete)",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundClass",
     *         in="path",
     *         description="ID of the compound class to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound class deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted Successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(CompoundClass $compoundclass)
    {
        try {
            $result = $this->compoundClassService->deleteCompoundClass(
                $compoundclass,
                auth()->user()
            );

            return $this->successResponse(
                'Compound class deleted successfully',
                ['id' => $compoundclass->id],
                Response::HTTP_OK
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to delete compound class: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
