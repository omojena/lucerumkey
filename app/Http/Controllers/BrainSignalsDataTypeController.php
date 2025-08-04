<?php

namespace App\Http\Controllers;

use App\Http\Resources\BrainSignalsDataTypeResource;
use App\Models\BrainSignalsDataType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/brain-signals-data-types"
 * )
 */
class BrainSignalsDataTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/brain-signals-data-types",
     *     summary="Get all brain signals data types",
     *     description="Returns a paginated list of all brain signals data types",
     *     tags={"BrainSignalsDataTypes"},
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
     *         description="Brain signals data types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/BrainSignalsDataType")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No brain signals data types found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $briansignals = BrainSignalsDataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($briansignals->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return BrainSignalsDataTypeResource::collection($briansignals);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/brain-signals-data-types",
     *     summary="Create a new brain signals data type",
     *     description="Creates a new brain signals data type record",
     *     tags={"BrainSignalsDataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "studytypeid"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Brain signals data type name (must be unique)",
     *                 example="EEG Signal"
     *             ),
     *             @OA\Property(
     *                 property="studytypeid",
     *                 type="array",
     *                 description="Array of study type IDs",
     *                 @OA\Items(type="integer"),
     *                 example="[1, 2, 3]"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Brain signals data type created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="BrainSignalsDataType", type="integer", example=1),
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
                'name'            => 'required|string|min:1|max:255||unique:brain_signals_data_types,name',
                'studytypeid'     => ['required','array',Rule::exists('study_types','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $briansignals = new BrainSignalsDataType();
                $briansignals->name            = $request->name;
                $briansignals->study_type_id   = $request->studytypeid;
                $briansignals->createdby       = Auth::user()->id;
                $briansignals->lastupdatedby   = Auth::user()->id;
                $briansignals->save();
        
                return response()->json([
                    "success" => true,
                    "BrainSignalsDataType" => $briansignals->id,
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
     *     path="/api/v1/brain-signals-data-types/{brain_signals_data_type}",
     *     summary="Get a specific brain signals data type",
     *     description="Returns the details of a specific brain signals data type by ID",
     *     tags={"BrainSignalsDataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="brain_signals_data_type",
     *         in="path",
     *         description="Brain signals data type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Brain signals data type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/BrainSignalsDataType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Brain signals data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();
            return BrainSignalsDataTypeResource::collection(collect([$briansignals]));           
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
     *     path="/api/v1/brain-signals-data-types/{brain_signals_data_type}",
     *     summary="Update a brain signals data type",
     *     description="Updates an existing brain signals data type record",
     *     tags={"BrainSignalsDataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="brain_signals_data_type",
     *         in="path",
     *         description="ID of the brain signals data type to update",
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
     *                 description="Brain signals data type name (must be unique)",
     *                 example="EEG Signal"
     *             ),
     *             @OA\Property(
     *                 property="studytypeid",
     *                 type="integer",
     *                 description="ID of the associated study type",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Brain signals data type updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="BrainSignalsDataType", type="integer", example=1),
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
     *         description="Brain signals data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();

            $validator = Validator::make($request->all(), [
                'name'         => 'required|string|min:1|max:255|unique:brain_signals_data_types,name,' . $briansignals->id,
                'studytypeid'  => ['nullable',Rule::exists('study_types','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                
                $briansignals->name            = $request->name;
                $briansignals->study_type_id   = $request->studytypeid;
                $briansignals->createdby       = Auth::user()->id;
                $briansignals->lastupdatedby   = Auth::user()->id;
                $briansignals->save(); 
        
                return response()->json([
                    "success" => true,
                    "BrainSignalsDataType" => $briansignals->id,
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
     *     path="/api/v1/brain-signals-data-types/{brain_signals_data_type}",
     *     summary="Delete a brain signals data type",
     *     description="Deletes a brain signals data type record (hard delete)",
     *     tags={"BrainSignalsDataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="brain_signals_data_type",
     *         in="path",
     *         description="ID of the brain signals data type to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Brain signals data type deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="BrainSignalsDataType", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Brain signals data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();
            $briansignals->delete();

            return response()->json([
                "success" => true,
                "BrainSignalsDataType" => $briansignals->id,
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
     *     path="/api/v1/brain-signals-data-types/{brain_signals_data_type}/soft-delete",
     *     summary="Soft delete a brain signals data type",
     *     description="Soft deletes a brain signals data type record",
     *     tags={"BrainSignalsDataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="brain_signals_data_type",
     *         in="path",
     *         description="ID of the brain signals data type to soft delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Brain signals data type soft deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="BrainSignalsDataType", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Brain signals data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();
            $briansignals->is_deleted = true;
            $briansignals->deleted_at = Carbon::now();
            $briansignals->save();

            return response()->json([
                "success" => true,
                "BrainSignalsDataType" => $briansignals->id,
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
     * @OA\Get(
     *     path="/api/v1/brain-signals-data-types/by-study-type/{id}",
     *     summary="Get brain signals data type by study type",
     *     description="Returns brain signals data type associated with a specific study type",
     *     tags={"BrainSignalsDataTypes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Study type ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Brain signals data type retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/BrainSignalsDataType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Brain signals data type not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function GetBrainByStudyType($id){
        try {

            $validator = Validator::make(['id' => $id], [
                'id'  => ['nullable','integer',Rule::exists('study_types','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('study_type_id',$id)->firstOrFail();
                return BrainSignalsDataTypeResource::collection([$briansignals]);
            }
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

    }
}
