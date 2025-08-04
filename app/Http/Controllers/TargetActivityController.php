<?php

namespace App\Http\Controllers;

use App\Models\TargetActivity;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/target-activities"
 * )
 */
class TargetActivityController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/target-activities",
     *     summary="Get all target activities",
     *     description="Returns a list of all target activities",
     *     tags={"TargetActivities"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Target activities retrieved successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/TargetActivity")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No target activities found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        try {
            $targetActivity = TargetActivity::all();
            if($targetActivity->isEmpty()){
                return response()->json([
                    "success" => true,
                    "message" => "This model is empty"
                ],Response::HTTP_OK);
            }else{
                return $targetActivity;    
            }
        } catch (\Throwable $th) {
            throw $th;
        }        
    }
    
    /**
     * @OA\Post(
     *     path="/api/v1/target-activities",
     *     summary="Create a new target activity",
     *     description="Creates a new target activity record",
     *     tags={"TargetActivities"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"target_activity"},
     *             @OA\Property(
     *                 property="target_activity",
     *                 type="string",
     *                 description="Target activity name",
     *                 example="Inhibition"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Target activity created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Target activity created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'target_activity' => 'required|string'
            ]);

            if($validator->fails()){
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); 
            } else {
                $targetActivity = new TargetActivity();
                $targetActivity->target_activity = $request->target_activity;
                $targetActivity->save();

                return response()->json([
                    "success" => true,
                    "message" => "Target activity created successfully"
                ],Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/target-activities/{targetActivity}",
     *     summary="Get a specific target activity",
     *     description="Returns the details of a specific target activity by ID",
     *     tags={"TargetActivities"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetActivity",
     *         in="path",
     *         description="Target activity ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target activity retrieved successfully",
     *         @OA\JsonContent(ref="#/components/schemas/TargetActivity")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target activity not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(TargetActivity $targetActivity)
    {
        try {
            $targetActivity = TargetActivity::find($targetActivity);
            return $targetActivity;
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ],Response::HTTP_NOT_FOUND);
        } 
    }
    
    /**
     * @OA\Put(
     *     path="/api/v1/target-activities/{targetActivity}",
     *     summary="Update a target activity",
     *     description="Updates an existing target activity record",
     *     tags={"TargetActivities"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetActivity",
     *         in="path",
     *         description="ID of the target activity to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"target_activity"},
     *             @OA\Property(
     *                 property="target_activity",
     *                 type="string",
     *                 description="Target activity name",
     *                 example="Inhibition"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target activity updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Target Activity updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target activity not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $targetActivity = TargetActivity::findorfail($request->target_activity);
            $validator = Validator::make($request->all(), [
                'target_activity'   => ['required'],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 422: Entidad no procesable
            }else{
                $targetActivity->target_activity = $request->target_activity;
                $targetActivity->save();

                return response()->json([
                    "success" => true,
                    "message" => "Target Activity updated successfully"
                ], Response::HTTP_OK);       
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch(Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/target-activities/{targetActivity}",
     *     summary="Delete a target activity",
     *     description="Deletes a target activity record (soft delete)",
     *     tags={"TargetActivities"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="targetActivity",
     *         in="path",
     *         description="ID of the target activity to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target activity deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="TargetAnalysis", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target activity not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $targetActivity = TargetActivity::Where('is_deleted', false)->findorfail($request->target_activity);
            $targetActivity->is_deleted = true;
            $targetActivity->deleted_at = Carbon::now();
            $targetActivity->save();

            return response()->json([
                "success"           => true,
                "TargetAnalysis"    => $targetActivity->id,
                "message"           => "Deleted successfully"
            ], Response::HTTP_OK);    

        } catch (\Throwable $th) {
            return $th;

        } catch(ModelNotFoundException  $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }        
    }
}
