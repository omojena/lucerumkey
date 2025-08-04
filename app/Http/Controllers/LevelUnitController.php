<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\LevelUnitResources;
use App\Models\LevelUnit;
use App\Models\Dosage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/level-units"
 * )
 */
class LevelUnitController extends Controller
{
    use PaginationTrait;

    /**
     * @OA\Get(
     *     path="/api/v1/level-units",
     *     summary="Get all level units",
     *     description="Returns a paginated list of all level units",
     *     tags={"LevelUnits"},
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
     *         description="Level units retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/LevelUnit")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No level units found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);

        $unit = LevelUnit::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($unit->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], 404);
        } else {
            return LevelUnitResources::collection($unit);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/level-units",
     *     summary="Create a new level unit",
     *     description="Creates a new level unit record with validation",
     *     tags={"LevelUnits"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Level unit name (must be unique)",
     *                 example="mg/kg"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Level unit created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="LevelUnit", type="integer", example=1),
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
                'name'    =>  'required|string|min:1|max:255|unique:level_units,name',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            } else {
                $unit = new LevelUnit();
                $unit->name            = $request->name;
                $unit->createdby       = Auth::user()->id;
                $unit->save();

                return response()->json([
                    "success"   => true,
                    "LevelUnit" => $unit->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/level-units/{levelunit}",
     *     summary="Get a specific level unit",
     *     description="Returns the details of a specific level unit by ID",
     *     tags={"LevelUnits"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="levelunit",
     *         in="path",
     *         description="Level unit ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Level unit retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/LevelUnit"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Level unit not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(LevelUnit $levelunit)
    {
        try {
            $unit = LevelUnit::Where('is_deleted',false)->Where('id',$levelunit->id)->first();
            return LevelUnitResources::collection(collect([$unit]));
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
     *     path="/api/v1/level-units/{levelunit}",
     *     summary="Update a level unit",
     *     description="Updates an existing level unit record with validation",
     *     tags={"LevelUnits"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="levelunit",
     *         in="path",
     *         description="ID of the level unit to update",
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
     *                 description="Level unit name (must be unique)",
     *                 example="mg/kg"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Level unit updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="LevelUnit", type="integer", example=1),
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
     *         description="Level unit not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $unit = LevelUnit::findorfail($request->levelunit);
            $validator = Validator::make($request->all(), [
                'name'              => 'required|min:1|max:255,|string|unique:level_units,name,'.$unit->id,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {
                $unit->name            = $request->name;
                $unit->createdby       = Auth::user()->id;
                $unit->lastupdatedby   = Auth::user()->id;
                $unit->save();

                return response()->json([
                    "success" => true,
                    "LevelUnit" => $unit->id,
                    "message"   => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/level-units/{levelunit}",
     *     summary="Soft delete a level unit",
     *     description="Soft deletes a level unit record if not referenced by other records",
     *     tags={"LevelUnits"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="levelunit",
     *         in="path",
     *         description="ID of the level unit to soft delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Level unit soft deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="LevelUnit", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete LevelUnit because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Level unit not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     * @param Request $request
     * @param $paginationParams
     * @return \Illuminate\Http\JsonResponse
     */
    public function softdelete(Request $request, $paginationParams){
        try {
            $unit = LevelUnit::Where('is_deleted', false)->findOrFail($request->levelunit);

            $dosageroute = Dosage::Where('is_deleted', false)->where('levelunit_id',$request->levelunit)->paginate($paginationParams['per_page']);
                if($dosageroute){
                    return response()->json([
                        "success"   => false,
                        "message"   => "Cannot delete Compound because it is referenced by other records."
                ], Response::HTTP_OK);
            }else{
                $unit->is_deleted = true;
                $unit->save();
                return response()->json([
                    "success" => true,
                    "doseRoute" => $unit->id,
                    "message"   => "Deleted successfully"
                ], Response::HTTP_OK);
            }

            return response()->json([
                "success" => true,
                "LevelUnit" => $unit->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "LevelUnit not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete LevelUnit because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the LevelUnit."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/level-units/hard-delete/{levelunit}",
     *     summary="Hard delete a level unit",
     *     description="Permanently deletes a level unit record from the database",
     *     tags={"LevelUnits"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="levelunit",
     *         in="path",
     *         description="ID of the level unit to permanently delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Level unit permanently deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="LevelUnit", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete LevelUnit because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Level unit not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function HardDeleteLevelUnit(Request $request)
    {
        try {
            $unit = LevelUnit::findOrFail($request->levelunit);
            $unit->delete();

            return response()->json([
                "success" => true,
                "LevelUnit" => $unit->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "LevelUnit not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete LevelUnit because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the LevelUnit."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
