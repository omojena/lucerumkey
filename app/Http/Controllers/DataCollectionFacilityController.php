<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/data-collection-facilities")
 */
use App\Models\DataCollectionFacility;
use App\Http\Resources\DataCollectionResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class DataCollectionFacilityController extends Controller
{
    use PaginationTrait;

    /**
     * @OA\Get(
     *     path="/api/v1/data-collection-facilities",
     *     summary="Get all data collection facilities",
     *     description="Returns a paginated list of all non-deleted data collection facilities. Admin users see all facilities, regular users see only facilities from their company.",
     *     tags={"Data Collection Facilities"},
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
     *         description="Data collection facilities retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DataCollectionFacility")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No data collection facilities available",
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
        
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($datacollection->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return DataCollectionResource::collection($datacollection);
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/data-collection-facilities",
     *     summary="Create a new data collection facility",
     *     description="Creates a new data collection facility with unique name validation",
     *     tags={"Data Collection Facilities"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Facility name (must be unique)",
     *                 example="Research Lab A"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company (optional)",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Data collection facility created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="DataCollection", type="integer", example=1),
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
                'name'          => 'required|string|min:1|max:255|unique:data_collection_facilities,name',
                'ownercompany'  => ['nullable',Rule::exists('company','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $datacollection = new DataCollectionFacility();
                $datacollection->name            = $request->name;
                $datacollection->createdby       = Auth::user()->id;
                $datacollection->lastupdatedby   = Auth::user()->id;
                $datacollection->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $datacollection->save();
        
                return response()->json([
                    "success" => true,
                    "DataCollection" => $datacollection->id,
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
     *     path="/api/v1/data-collection-facilities/{data_collection_facility}",
     *     summary="Get a specific data collection facility",
     *     description="Returns the details of a specific data collection facility by ID",
     *     tags={"Data Collection Facilities"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="data_collection_facility",
     *         in="path",
     *         description="Data collection facility ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Data collection facility retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DataCollectionFacility"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data collection facility not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    findorfail($request->data_collection_facility);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->
                                                    findorfail($request->data_collection_facility);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            return DataCollectionResource::collection(collect([$datacollection]));           
                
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
     * Update the specified resource in storage.
     */
    public function update(Request $request) 
    {
        try {
            $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    where('id',$request->data_collection_facility)->firstOrFail();
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|min:1|max:255|unique:data_collection_facilities,name,'. $datacollection->id,
                'ownercompany'  => ['nullable',Rule::exists('company','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $datacollection->name            = $request->name;
                $datacollection->createdby       = Auth::user()->id;
                $datacollection->lastupdatedby   = Auth::user()->id;
                $datacollection->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $datacollection->save();
        
                return response()->json([
                    "success" => true,
                    "DataCollection" => $datacollection->id,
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
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    where('id',$request->data_collection_facility)->firstOrFail();
            $datacollection->delete();
            

            return response()->json([
                "success" => true,
                "DataCollection" => $datacollection->id,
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
    /** Soft Delete */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    where('id',$request->data_collection_facility)->firstOrFail();
            $datacollection->is_deleted = true;
            $datacollection->deleted_at = Carbon::now();
            $datacollection->save();

            return response()->json([
                "success" => true,
                "DataCollection" => $datacollection->id,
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
}
