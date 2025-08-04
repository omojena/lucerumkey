<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\Target;
use App\Http\Requests\StoreTargetRequest;
use App\Http\Requests\UpdateTargetRequest;
use App\Http\Resources\TargetResource;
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

/**
 * @OA\PathItem(
 *     path="/api/v1/targets"
 * )
 */
class TargetController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/targets",
     *     summary="Get all targets",
     *     description="Returns a paginated list of all targets",
     *     tags={"Targets"},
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
     *         description="Targets retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Target")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No targets found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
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
               $target = Target::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $target = Target::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                    
        if ($target->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_NO_CONTENT);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetResource::collection($target);
        }        
    }
    
    /**
     * @OA\Post(
     *     path="/api/v1/targets",
     *     summary="Create a new target",
     *     description="Creates a new target record with validation",
     *     tags={"Targets"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Target name (must be unique)",
     *                 example="Protein Kinase A"
     *             ),
     *             @OA\Property(
     *                 property="accession",
     *                 type="string",
     *                 description="Target accession number",
     *                 example="P12345"
     *             ),
     *             @OA\Property(
     *                 property="targetclassid",
     *                 type="integer",
     *                 description="ID of the target class",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="swissprotid",
     *                 type="string",
     *                 description="SwissProt ID (must be unique)",
     *                 example="SWISS123"
     *             ),
     *             @OA\Property(
     *                 property="organism",
     *                 type="string",
     *                 description="Organism name",
     *                 example="Homo sapiens"
     *             ),
     *             @OA\Property(
     *                 property="gene",
     *                 type="string",
     *                 description="Gene name",
     *                 example="GENE1"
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
     *         description="Target created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="target", type="integer", example=1),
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
                'name'          => 'required|string|max:255|min:3|unique:targets,name',
                'accession'     => 'nullable|string|max:255',
                'targetclassid' => 'nullable|integer',
                'swissprotid'   => 'nullable|string|max:255|unique:targets,swissprotid',
                'organism'      => 'nullable|string|max:255',
                'gene'          => 'nullable|string|max:255',
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $target = new Target();
                $target->name            = $request->name;
                $target->accession       = $request->accession;
                $target->targetclass_id  = $request->targetclassid;
                $target->swissprotid     = $request->swissprotid;
                $target->organism        = $request->organism;
                $target->gene            = $request->gene;
                $target->createdby       = Auth::user()->id;
                $target->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $target->lastupdatedby   = Auth::user()->id;
                $target->save();
    
                return response()->json([
                    "success" => true,
                    "target" => $target->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);   
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/targets/{target}",
     *     summary="Get a specific target",
     *     description="Returns the details of a specific target by ID",
     *     tags={"Targets"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="target",
     *         in="path",
     *         description="Target ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Target"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Target $target)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $target = Target::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                            ->findorfail($target->id);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $target = Target::Where('is_deleted',false)->findorfail($target->id);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            // El registro no está vacío, devolver los recursos
            return TargetResource::collection(collect([$target]));

        } catch (\Throwable $th) {
            throw $th;

        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    

    /**
     * @OA\Put(
     *     path="/api/v1/targets/{target}",
     *     summary="Update a target",
     *     description="Updates an existing target record with validation",
     *     tags={"Targets"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="target",
     *         in="path",
     *         description="ID of the target to update",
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
     *                 description="Target name (must be unique)",
     *                 example="Protein Kinase A"
     *             ),
     *             @OA\Property(
     *                 property="accession",
     *                 type="string",
     *                 description="Target accession number",
     *                 example="P12345"
     *             ),
     *             @OA\Property(
     *                 property="targetclassid",
     *                 type="integer",
     *                 description="ID of the target class",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="swissprotid",
     *                 type="string",
     *                 description="SwissProt ID (must be unique)",
     *                 example="SWISS123"
     *             ),
     *             @OA\Property(
     *                 property="organism",
     *                 type="string",
     *                 description="Organism name",
     *                 example="Homo sapiens"
     *             ),
     *             @OA\Property(
     *                 property="gene",
     *                 type="string",
     *                 description="Gene name",
     *                 example="GENE1"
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
     *         description="Target updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="target", type="integer", example=1),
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
     *         description="Target not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $target = Target::findorfail($request->target);
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3|unique:targets,name'. $target->id,
                'accession'     => 'nullable|string|max:255',
                'targetclassid' => 'nullable|integer',
                'swissprotid'   => 'nullable|string|max:255|unique:targets,swissprotid'. $target->id,
                'organism'      => 'nullable|string|max:255',
                'gene'          => 'nullable|string|max:255',
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } 
            if ($target->ownercompany == Auth::user()->company_id){
                $target->name               = $request->name;
                $target->accession          = $request->accession;
                $target->targetclass_id     = $request->targetclassid;
                $target->swissprotid        = $request->swissprotid;
                $target->organism           = $request->organism;
                $target->gene               = $request->gene;
                $target->lastupdatedby      = Auth::user()->id;
                $target->ownercompany       = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;   
                $target->save();
        
                return response()->json([
                    "success" => true,
                    "target" => $target->id,
                    "message"   => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }  
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }  catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/targets/{target}",
     *     summary="Delete a target",
     *     description="Deletes a target record (hard delete) with transaction support",
     *     tags={"Targets"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="target",
     *         in="path",
     *         description="ID of the target to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Target deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="target", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete Target because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Target not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            DB::beginTransaction();
            $target = Target::Where('is_deleted', false)->findorfail($request->target);
            $target->delete();

            DB::commit();
            return response()->json([
                "success" => true,
                "target" => $target->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                "success" => false,
                "message" => "Target not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (QueryException $e){
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete Target because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the Target."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
}
