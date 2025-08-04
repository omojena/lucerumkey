<?php

namespace App\Http\Controllers;

use App\Models\InvestigationType;
use App\Http\Requests\StoreInvestigationTypeRequest;
use App\Http\Requests\UpdateInvestigationTypeRequest;
use App\Http\Resources\InvestigationTypeResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/investigation-types"
 * )
 */
class InvestigationTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/investigation-types",
     *     summary="Get all investigation types",
     *     description="Returns a paginated list of all investigation types",
     *     tags={"InvestigationTypes"},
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
     *         description="Investigation types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/InvestigationType")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No investigation types found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty.")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $investigationType = InvestigationType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($investigationType->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => 'This model is empty.',
            ], Response::HTTP_BAD_REQUEST);
        } else {
            return InvestigationTypeResource::collection($investigationType);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/investigation-types",
     *     summary="Create a new investigation type",
     *     description="Creates a new investigation type record",
     *     tags={"InvestigationTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Investigation type name",
     *                 example="Preclinical Study"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Investigation type created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="investigationType", type="integer", example=1),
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
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                "name" => "required|string|min:1|max:255",
                
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); 
            } else {
                $investigationType = new InvestigationType();
                $investigationType->name                  = $request->name;
                $investigationType->createdby             = Auth::user()->id;
                $investigationType->lastupdatedby         = Auth::user()->id;
                $investigationType->save();
                return response()->json([
                    "success" => true,
                    "investigationType" => $investigationType->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/investigation-types/{investigation_type}",
     *     summary="Get a specific investigation type",
     *     description="Returns the details of a specific investigation type by ID",
     *     tags={"InvestigationTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="investigation_type",
     *         in="path",
     *         description="Investigation type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Investigation type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/InvestigationType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Investigation type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $investigationType = InvestigationType::Where('id',$request->investigation_type)->first();
            
            return InvestigationTypeResource ::collection(collect([$investigationType]));
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/investigation-types/{investigation_type}",
     *     summary="Update an investigation type",
     *     description="Updates an existing investigation type record",
     *     tags={"InvestigationTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="investigation_type",
     *         in="path",
     *         description="ID of the investigation type to update",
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
     *                 description="Investigation type name",
     *                 example="Preclinical Study"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Investigation type updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="investigationType", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Investigation type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $investigationType = InvestigationType::findorfail($request->investigation_type);
            $validator = Validator::make($request->all(),[
                "name" => "required|string|min:1|max:255",
                
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $investigationType->name            = $request->name;
                $investigationType->createdby       = Auth::user()->id;
                $investigationType->lastupdatedby   = Auth::user()->id;
                $investigationType->save();

                return response()->json([
                    "success" => true,
                    "investigationType" => $investigationType->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found ". $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/investigation-types/{investigation_type}",
     *     summary="Delete an investigation type",
     *     description="Deletes an investigation type record (soft delete)",
     *     tags={"InvestigationTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="investigation_type",
     *         in="path",
     *         description="ID of the investigation type to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Investigation type deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="investigationType", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Investigation type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $investigationType = InvestigationType::Where('is_deleted', false)->findorfail($request->investigation_type);
            $investigationType->is_deleted = true;
            $investigationType->save();

            return response()->json([
                "success" => true,
                "investigationType" => $investigationType->id,
                "message"   => "deleted successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found ". $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }
}
