<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/strains")
 */
use App\Http\Controllers\Controller;
use App\Http\Resources\StrainResource;
use App\Models\Strain;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;
use App\Events\GenInfCrudEvent;
use Illuminate\Support\Facades\Log;

class StrainController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/strains",
     *     summary="Get all strains",
     *     description="Returns a paginated list of all non-deleted strains",
     *     tags={"Strains"},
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
     *         description="Strains list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Strain")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No strains available",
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
        $paginationParams = $this->validatePaginationParams($request);
        
        	$strain = Strain::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            
            if($strain->isEmpty()){
                // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'messages' => 'This model is empty'
                ]);
            }
            return StrainResource::collection($strain);        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/strains",
     *     summary="Create a new strain",
     *     description="Creates a new strain and emits a real-time WebSocket event",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Strain name",
     *                 example="Strain A"
     *             ),
     *             @OA\Property(
     *                 property="specieid",
     *                 type="integer",
     *                 description="ID of the species it belongs to",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Strain created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="strain", type="integer", example=1),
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
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'      => 'required|string|max:255|min:1|unique:strains,name',
                'specieid'  => ['nullable','integer',Rule::exists('species', 'id')],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $strain = new Strain();
                $strain->name           = $request->name;
                $strain->specie_id      = $request->specieid;
                $strain->createdby      = Auth::user()->id;
                $strain->lastupdatedby  = Auth::user()->id;
                $strain->save();
        
                // Broadcast WebSocket event
                try {
                    broadcast(new GenInfCrudEvent('CREATE', $strain));
                } catch (\Exception $e) {
                    Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                }
        
                return response()->json([
                    "success" => true,
                    "strain" => $strain->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/strains/{strain}",
     *     summary="Get a specific strain",
     *     description="Returns the details of a specific strain by ID",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="strain",
     *         in="path",
     *         description="Strain ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Strain retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Strain"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Strain not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Strain not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Strain $strain)
    {
        try {
            $strain = Strain::Where('is_deleted',false)->Where('id',$strain->id)->paginate($paginationParams['per_page']);    
            if ($strain->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            
            return StrainResource::collection(collect($strain));

        } catch (\Throwable $th) {
            throw $th;
            
        } catch (ModelNotFoundException $e){
            DB::rollBack();
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/strains/{strain}",
     *     summary="Update a strain",
     *     description="Updates an existing strain and emits a real-time WebSocket event",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="strain",
     *         in="path",
     *         description="ID of the strain to update",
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
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Strain name",
     *                 example="Strain A"
     *             ),
     *             @OA\Property(
     *                 property="specieid",
     *                 type="integer",
     *                 description="ID of the species it belongs to",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Strain updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="strain", type="integer", example=1),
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
    public function update(Request $request)
    {
        try {
            $strain = Strain::findorfail($request->strain);
            $validator = Validator::make($request->all(), [
                'specieid' => ['nullable','integer',Rule::exists('species', 'id')],
                'name'      => 'required|string|max:255|min:1|unique:strains,name' . $strain->id,
                /*'name'     => ['required','string','min:3','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                /*  function ($attribute, $value, $fail) use ($request) {
                                        $existing = Strain::where('name', $value)
                                                        ->where('id', '!=', $request->strain)
                                                        ->where('is_deleted', false)
                                                        ->first();                                        
                                        if ($existing) {
                                            $fail('The name has already been taken.');
                                        }
                                    },
                                ],  */  
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $strain->name           = $request->name;
                $strain->specie_id      = $request->specieid;
                $strain->lastupdatedby  = Auth::user()->id;
                $strain->save();

                // Broadcast WebSocket event
                try {
                    broadcast(new GenInfCrudEvent('UPDATE', $strain));
                } catch (\Exception $e) {
                    Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                }

                return response()->json([
                    "success" => true,
                    "strain" => $strain->id,
                    "message"   => "Update successfully"
                ], Response::HTTP_OK); 
            } 
            
        } catch (\Throwable $th) {
            throw $th;

        }catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred while updating the strain',
            ], 500);

        } catch(ModelNotFoundException $e){
            DB::rollBack();
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/strains/{strain}",
     *     summary="Delete a strain",
     *     description="Deletes a strain and emits a real-time WebSocket event",
     *     tags={"Strains"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="strain",
     *         in="path",
     *         description="ID of the strain to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Strain deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="strain", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Strain not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete strain because it is referenced by other records",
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
            DB::beginTransaction();
            $strain = Strain::Where('is_deleted', false)->findorfail($request->strain);
            
            // Broadcast WebSocket event before deletion
            try {
                broadcast(new GenInfCrudEvent('DELETE', $strain));
            } catch (\Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
            }
            
            $strain->delete();

            DB::commit();
            return response()->json([
                "success" => true,
                "strain" => $strain->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                "success" => false,
                "message" => "Strain not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e) {
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete Strain because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred:". $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
