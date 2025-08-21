<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\DosageRouteResource;
use App\Models\Dosage;
use App\Models\DoseRoute;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use App\Traits\PaginationTrait;
use App\Services\DoseRouteService;
use App\Http\Requests\StoreDoseRouteRequest;
use App\Http\Requests\UpdateDoseRouteRequest;

/**
 * @OA\PathItem(
 *     path="/api/v1/dosageroute"
 * )
 */
class DoseRouteController extends BaseApiController
{
    use PaginationTrait;
    
    protected DoseRouteService $doseRouteService;

    public function __construct(DoseRouteService $doseRouteService)
    {
        $this->doseRouteService = $doseRouteService;
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosageroute",
     *     summary="Get all dose routes",
     *     description="Returns a paginated list of all dose routes",
     *     tags={"DoseRoutes"},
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
     *         description="Dose routes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DoseRoute")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dose routes found",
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
        $paginationParams = $this->validatePaginationParams($request);
        $doseRoute = $this->doseRouteService->getAllDoseRoutes($paginationParams['per_page']);
        if ($doseRoute->isEmpty()) 
        {
            return $this->noContentResponse('This model is empty');
        }
        $payload = DosageRouteResource::collection($doseRoute)->response()->getData(true);
        return $this->successResponse($payload);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/dosageroute",
     *     summary="Create a new dose route",
     *     description="Creates a new dose route record with validation",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Dose route name (must be unique)",
     *                 example="Oral"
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
     *         description="Dose route created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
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
    public function store(StoreDoseRouteRequest $request)
    {
        try {
            $doseRoute = $this->doseRouteService->createDoseRoute($request->validated());
            return $this->createdResponse(['id' => $doseRoute->id], 'Created successfully');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosageroute/{dosageroute}",
     *     summary="Get a specific dose route",
     *     description="Returns the details of a specific dose route by ID",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="Dose route ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dose route retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DoseRoute"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dose route found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $model = $this->doseRouteService->getDoseRouteById((int) $request->dosageroute);
            return $this->successResponse(DosageRouteResource::collection(collect([$model])));
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        }        
    }

    /**
     * @OA\Put(
     *     path="/api/v1/dosageroute/{dosageroute}",
     *     summary="Update a dose route",
     *     description="Updates an existing dose route record with validation",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="ID of the dose route to update",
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
     *                 description="Dose route name (must be unique)",
     *                 example="Oral"
     *             ),
     *             @OA\Property(
     *                 property="lastupdatedby",
     *                 type="integer",
     *                 description="ID of the user who last updated",
     *                 example=1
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
     *         description="Dose route updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateDoseRouteRequest $request)
    {
        try {
            $doseRoute = $this->doseRouteService->updateDoseRoute((int) $request->dosageroute, $request->validated());
            return $this->successResponse(['id' => $doseRoute->id], 'Update successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('This model not found');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred: '.$e->getMessage());
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/dosageroute_delete/{dosageroute}",
     *     summary="Delete a dose route",
     *     description="Deletes a dose route record (soft delete) if not referenced by other records",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="ID of the dose route to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dose route deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete DoseRoute because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request){
        try{
            // Keep original constraint check behavior
            $exists = Dosage::Where('is_deleted', false)->where('route_id',$request->dosageroute)->exists();
            if($exists){
                return $this->successResponse(['id' => (int) $request->dosageroute], 'Cannot delete Compound because it is referenced by other records.');
            }
            $this->doseRouteService->softDeleteDoseRoute((int) $request->dosageroute);
            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('DoseRoute not found.');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred while deleting the DoseRoute. '.$e->getMessage());
        }
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/hard-delete-dosageroute/{dosageroute}",
     *     summary="Hard delete a dose route",
     *     description="Permanently deletes a dose route record from the database",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="ID of the dose route to permanently delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dose route permanently deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete DoseRoute because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function HardDeleteDosageRoute(Request $request)
    {
        try{
            $this->doseRouteService->hardDeleteDoseRoute((int) $request->dosageroute);
            return $this->successResponse([], 'Deleted successfully');
        } catch (ModelNotFoundException $e){
            return $this->notFoundResponse('DoseRoute not found.');
        } catch (\Exception $e){
            return $this->serverErrorResponse('An error occurred while deleting the DoseRoute. '.$e->getMessage());
        }
        
    }
}
