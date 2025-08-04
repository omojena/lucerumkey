<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\EfectonSleepResource;
use App\Models\EffectonSleep;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/effecton-sleeps"
 * )
 */
class EffectonSleepController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/effecton-sleeps",
     *     summary="Get all effects on sleep",
     *     description="Returns a paginated list of all effects on sleep",
     *     tags={"EffectonSleeps"},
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
     *         description="Effects on sleep retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EffectonSleep")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $effectonSleep = EffectonSleep::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        
        return EfectonSleepResource::collection($effectonSleep);
    } 
        
    /**
     * @OA\Post(
     *     path="/api/v1/effecton-sleeps",
     *     summary="Create a new effect on sleep",
     *     description="Creates a new effect on sleep record with validation",
     *     tags={"EffectonSleeps"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Name of the effect on sleep (must be unique)",
     *                 example="Improved Sleep Quality"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Effect on sleep created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="effectonSleep", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Created successfully")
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
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'  => 'required|unique:effecton_sleeps,name'
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {        
                $effectonSleep = new EffectonSleep();
                $effectonSleep->name            = $request->name;
                $effectonSleep->createdby       = Auth::user()->id;
                $effectonSleep->lastupdatedby   = Auth::user()->id;
                $effectonSleep->save();
        
                return response()->json([
                    "success" => true,
                    "effectonSleep" => $effectonSleep->id,
                    "msg" => "Created successfully"
                ] , Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);            
        }        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/effecton-sleeps/{effectionsleep}",
     *     summary="Get a specific effect on sleep",
     *     description="Returns the details of a specific effect on sleep by ID",
     *     tags={"EffectonSleeps"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="effectionsleep",
     *         in="path",
     *         description="Effect on sleep ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Effect on sleep retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EffectonSleep"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Effect on sleep not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try{
            $effectonSleep = EffectonSleep::Where('is_deleted',false)->Where('id',$request->effectionsleep)->first();
            return EfectonSleepResource::collection(collect([$effectonSleep]));
        } catch (\Throwable $th){
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        }
    }
    
    /**
     * @OA\Put(
     *     path="/api/v1/effecton-sleeps/{effectionsleep}",
     *     summary="Update an effect on sleep",
     *     description="Updates an existing effect on sleep record with validation",
     *     tags={"EffectonSleeps"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="effectionsleep",
     *         in="path",
     *         description="ID of the effect on sleep to update",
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
     *                 description="Name of the effect on sleep (must be unique)",
     *                 example="Improved Sleep Quality"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Effect on sleep updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="effectonSleep", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Effect on sleep not found",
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
    public function update(Request $request)
    {
        try {
            $effectonSleep = EffectonSleep::findorfail($request->effectionsleep);
            $validator = Validator::make($request->all(), [
                'name'  => 'required|unique:effecton_sleeps,name'. $effectonSleep->id,
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $effectonSleep->name            = $request->name;
                $effectonSleep->lastupdatedby   = Auth::user()->id;
                $effectonSleep->save();

                return response()->json([
                    "success" => true,
                    "effectonSleep" => $effectonSleep->id,
                    "message" => "Update successfully"
                ] , Response::HTTP_OK);
            }        
        } catch (\Throwable $th) {
            throw $th;
        } catch(\Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/effecton-sleeps/{effectionsleep}",
     *     summary="Delete an effect on sleep",
     *     description="Deletes an effect on sleep record (soft delete)",
     *     tags={"EffectonSleeps"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="effectionsleep",
     *         in="path",
     *         description="ID of the effect on sleep to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Effect on sleep deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="effectonSleep", ref="#/components/schemas/EffectonSleep"),
     *             @OA\Property(property="message", type="string", example="Delete successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Effect on sleep not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $effectonSleep = EffectonSleep::Where('is_deleted', false)->findorfail($request->effectionsleep);
            $effectonSleep->is_deleted = true;
            $effectonSleep->deleted_at = Carbon::now();
            $effectonSleep->save();

            return response()->json([
                "success" => true,
                "effectonSleep" => $effectonSleep,
                "message" => "Delete successfully"
            ] , Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        }
        catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
}
