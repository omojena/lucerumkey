<?php

namespace App\Http\Controllers\API;


use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreCompoundSubclassRequest;
use App\Http\Requests\UpdateCompoundSubclassRequest;
use App\Http\Resources\CompoundSubClassResource;
use App\Models\CompoundSubclass;
use App\Services\CompoundSubclassService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @OA\PathItem(
 *     path="/api/v1/compound-subclasses"
 * )
 */
class CompoundSubclassController extends BaseApiController
{
    protected CompoundSubclassService $compoundSubclassService;

    public function __construct(CompoundSubclassService $compoundSubclassService)
    {
        $this->compoundSubclassService = $compoundSubclassService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/compound-subclasses",
     *     summary="Get all compound subclasses",
     *     description="Returns a paginated list of all compound subclasses with role-based filtering",
     *     tags={"CompoundSubclasses"},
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
     *         description="Compound subclasses retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CompoundSubclass")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compound subclasses found",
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
            $perPage = $request->get('per_page', 15);
            $compoundSubclasses = $this->compoundSubclassService->getAllCompoundSubclasses($perPage);

            if ($compoundSubclasses->isEmpty()) {
                return $this->successResponse(
                    'No compound subclasses found',
                    [],
                    Response::HTTP_OK
                );
            }

            return CompoundSubClassResource::collection($compoundSubclasses);
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to retrieve compound subclasses: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/compound-subclasses",
     *     summary="Create a new compound subclass",
     *     description="Creates a new compound subclass record with company-specific validation",
     *     tags={"CompoundSubclasses"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Name of the compound subclass (must be unique per company)",
     *                 example="Alkyl Halides"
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
     *         description="Compound subclass created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compoundSubclassid", type="integer", example=1),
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
    public function store(StoreCompoundSubclassRequest $request)
    {
        try {
            $compoundSubclass = $this->compoundSubclassService->createCompoundSubclass(
                $request->validated(),
                auth()->user()
            );

            return $this->successResponse(
                'Compound subclass created successfully',
                new CompoundSubClassResource($compoundSubclass),
                Response::HTTP_CREATED
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to create compound subclass: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/compound-subclasses/{compoundsubclass}",
     *     summary="Get a specific compound subclass",
     *     description="Returns the details of a specific compound subclass by ID with role-based filtering",
     *     tags={"CompoundSubclasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundsubclass",
     *         in="path",
     *         description="Compound subclass ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound subclass retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CompoundSubclass"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compound subclass found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound subclass not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(CompoundSubclass $compoundsubclass)
    {
        try {
            $compoundSubclass = $this->compoundSubclassService->getCompoundSubclassById($compoundsubclass->id);

            if (!$compoundSubclass) {
                return $this->errorResponse(
                    'Compound subclass not found',
                    Response::HTTP_NOT_FOUND
                );
            }

            return new CompoundSubClassResource($compoundSubclass);
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to retrieve compound subclass: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/compound-subclasses/{compoundsubclass}",
     *     summary="Update a compound subclass",
     *     description="Updates an existing compound subclass record with company-specific validation",
     *     tags={"CompoundSubclasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundsubclass",
     *         in="path",
     *         description="ID of the compound subclass to update",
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
     *                 description="Name of the compound subclass (must be unique per company)",
     *                 example="Alkyl Halides"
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
     *         description="Compound subclass updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compoundSubclassid", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="User does not have associated company",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound subclass not found",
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
    public function update(UpdateCompoundSubclassRequest $request, CompoundSubclass $compoundsubclass)
    {
        try {
            $compoundSubclass = $this->compoundSubclassService->updateCompoundSubclass(
                $compoundsubclass,
                $request->validated(),
                auth()->user()
            );

            return $this->successResponse(
                'Compound subclass updated successfully',
                new CompoundSubClassResource($compoundSubclass),
                Response::HTTP_OK
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to update compound subclass: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/compound-subclasses/{compoundsubclass}",
     *     summary="Delete a compound subclass",
     *     description="Deletes a compound subclass record (soft delete) and updates related compounds",
     *     tags={"CompoundSubclasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundsubclass",
     *         in="path",
     *         description="ID of the compound subclass to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound subclass deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound subclass not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(CompoundSubclass $compoundsubclass)
    {
        try {
            $result = $this->compoundSubclassService->deleteCompoundSubclass(
                $compoundsubclass,
                auth()->user()
            );

            return $this->successResponse(
                'Compound subclass deleted successfully',
                ['id' => $compoundsubclass->id],
                Response::HTTP_OK
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                'Failed to delete compound subclass: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
