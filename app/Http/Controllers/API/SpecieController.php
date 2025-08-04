<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/species")
 */

use App\Http\Requests\StoreSpecieRequest;
use App\Http\Requests\UpdateSpecieRequest;
use App\Http\Resources\SpecieResource;
use App\Models\Specie;
use App\Services\SpecieService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Traits\PaginationTrait;

class SpecieController extends BaseApiController
{
    use PaginationTrait;

    protected SpecieService $specieService;

    public function __construct(SpecieService $specieService)
    {
        $this->specieService = $specieService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/species",
     *     summary="Get all species",
     *     description="Returns a paginated list of all non-deleted species",
     *     tags={"Species"},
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
     *         description="Species list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Specie")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No species available",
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
    public function index(Request $request) {
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $species = $this->specieService->getAllSpecies($paginationParams['per_page']);
            
            if ($species->isEmpty()) {
                return $this->noContentResponse('No species available');
            }
            
            $response = [
                'success' => true,
                'data' => SpecieResource::collection($species),
                'message' => 'Species retrieved successfully',
                'current_page' => $species->currentPage(),
                'per_page' => $species->perPage(),
                'total' => $species->total(),
                'last_page' => $species->lastPage(),
                'from' => $species->firstItem(),
                'to' => $species->lastItem(),
            ];
            
            return response()->json($response, 200);
        } catch (Exception $e) {
            Log::error('Error fetching species: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving species');
        }
    }
    
    /**
     * @OA\Post(
     *     path="/api/v1/species",
     *     summary="Create a new species",
     *     description="Creates a new species and emits a real-time WebSocket event",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "description"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species name",
     *                 example="Homo sapiens"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species description",
     *                 example="Human species"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Species created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="specie", type="integer", example=1),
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
    public function store(StoreSpecieRequest $request)
    {
        try {
            $specie = $this->specieService->createSpecie(
                $request->validated(),
                Auth::user()
            );
            
            return $this->createdResponse(
                ['id' => $specie->id],
                'Species created successfully'
            );
        } catch (Exception $e) {
            Log::error('Error creating species: ' . $e->getMessage());
            return $this->serverErrorResponse('Error creating species');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/species/{specie}",
     *     summary="Get a specific species",
     *     description="Returns the details of a specific species by ID",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="specie",
     *         in="path",
     *         description="Species ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Species retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Specie"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Species not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Species not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Specie $specie)
    {
        try {
            $specie = $this->specieService->getSpecieById($specie->id);
            
            if (!$specie) {
                return $this->notFoundResponse('Species not found');
            }
            
            return new SpecieResource($specie);
        } catch (Exception $e) {
            Log::error('Error fetching species: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving species');
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/species/{specie}",
     *     summary="Update a species",
     *     description="Updates an existing species and emits a real-time WebSocket event",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="specie",
     *         in="path",
     *         description="ID of the species to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "description"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species name",
     *                 example="Homo sapiens"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 minLength=3,
     *                 maxLength=255,
     *                 description="Species description",
     *                 example="Human species"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Species updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="specie", type="integer", example=1),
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
    public function update(UpdateSpecieRequest $request, Specie $specie)
    {
        try {
            $updatedSpecie = $this->specieService->updateSpecie(
                $specie,
                $request->validated(),
                Auth::user()
            );
            
            return $this->successResponse(
                ['id' => $updatedSpecie->id],
                'Species updated successfully'
            );

        } catch (Exception $e) {
            // Manejar cualquier excepción que pueda ocurrir
            Log::error('Error al actualizar la especie: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while updating the species',
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/species/{specie}",
     *     summary="Delete a species",
     *     description="Deletes a species and emits a real-time WebSocket event",
     *     tags={"Species"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="specie",
     *         in="path",
     *         description="ID of the species to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Species deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="specie", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Species not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete species because it is referenced by other records",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Specie $specie)
    {
        try {
            $this->specieService->deleteSpecie($specie, Auth::user());
            
            return $this->successResponse(
                ['id' => $specie->id],
                'Species deleted successfully'
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('Species not found');
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return $this->errorResponse(
                    'Cannot delete species because it is referenced by other records',
                    Response::HTTP_CONFLICT
                );
            }
            return $this->serverErrorResponse('Database error occurred');
        } catch (Exception $e) {
            Log::error('Error deleting species: ' . $e->getMessage());
            return $this->serverErrorResponse('Error deleting species');
        }
    }
}
