<?php

namespace App\Http\Controllers;

use App\Http\Resources\BiosignalResource;
use App\Models\Biosignal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/biosignals"
 * )
 */
class BiosignalController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/biosignals",
     *     summary="Get all biosignals",
     *     description="Returns a paginated list of all biosignals",
     *     tags={"Biosignals"},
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
     *         description="Biosignals retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Biosignal")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No biosignals found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $biosignal = Biosignal::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($biosignal->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return BiosignalResource::collection($biosignal); 
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/biosignals",
     *     summary="Create a new biosignal",
     *     description="Creates a new biosignal record",
     *     tags={"Biosignals"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Biosignal name (must be unique)",
     *                 example="ECG Signal"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Biosignal created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="biosignal", type="integer", example=1),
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
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:biosignals,name',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $biosignal = new Biosignal();
                $biosignal->name            = $request->name;
                $biosignal->createdby       = Auth::user()->id;
                $biosignal->save();
        
                return response()->json([
                    "success" => true,
                    "biosignal" => $biosignal->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/biosignals/{biosignal}",
     *     summary="Get a specific biosignal",
     *     description="Returns the details of a specific biosignal by ID",
     *     tags={"Biosignals"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="biosignal",
     *         in="path",
     *         description="Biosignal ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Biosignal retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Biosignal"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Biosignal not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            return BiosignalResource::collection(collect([$biosignal]));           
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } 
    }

    /**
     * @OA\Put(
     *     path="/api/v1/biosignals/{biosignal}",
     *     summary="Update a biosignal",
     *     description="Updates an existing biosignal record",
     *     tags={"Biosignals"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="biosignal",
     *         in="path",
     *         description="ID of the biosignal to update",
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
     *                 description="Biosignal name (must be unique)",
     *                 example="ECG Signal"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Biosignal updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="biosignal", type="integer", example=1),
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
     *         description="Biosignal not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|min:1|max:255|unique:biosignals,name,' .$biosignal->id,                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $biosignal->name            = $request->name;
                $biosignal->lastupdatedby   = Auth::user()->id;
                $biosignal->save();
        
                return response()->json([
                    "success" => true,
                    "biosignal" => $biosignal->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/biosignals/{biosignal}",
     *     summary="Delete a biosignal",
     *     description="Deletes a biosignal record (hard delete)",
     *     tags={"Biosignals"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="biosignal",
     *         in="path",
     *         description="ID of the biosignal to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Biosignal deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="biosignal", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Biosignal not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            $biosignal->delete();

            return response()->json([
                "success" => true,
                "biosignal" => $biosignal->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/biosignals/{biosignal}/soft-delete",
     *     summary="Soft delete a biosignal",
     *     description="Soft deletes a biosignal record",
     *     tags={"Biosignals"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="biosignal",
     *         in="path",
     *         description="ID of the biosignal to soft delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Biosignal soft deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="biosignal", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Biosignal not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            $biosignal->is_deleted = true;
            $biosignal->deleted_at = Carbon::now();
            $biosignal->save();

            return response()->json([
                "success" => true,
                "biosignal" => $biosignal->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
}
