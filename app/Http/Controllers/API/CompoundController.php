<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/compounds")
 */

use App\Http\Requests\StoreCompoundRequest;
use App\Http\Requests\UpdateCompoundRequest;
use App\Http\Resources\CompoundResources;
use App\Models\Compound;
use App\Services\CompoundService;
use App\Traits\PaginationTrait;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CompoundController extends BaseApiController
{
    use PaginationTrait;

    protected CompoundService $compoundService;

    public function __construct(CompoundService $compoundService)
    {
        $this->compoundService = $compoundService;
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/compounds",
     *     summary="Get all compounds",
     *     description="Returns a paginated list of all non-deleted compounds. Admin users see all compounds, regular users see only compounds from their company.",
     *     tags={"Compounds"},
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
     *         description="Compounds list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Compound")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compounds available",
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
    public function index(Request $request)
    {
        try {
            $paginationParams = $this->validatePaginationParams($request);
            $compounds = $this->compoundService->getAllCompounds($paginationParams['per_page']);
            
            if ($compounds->isEmpty()) {
                return $this->noContentResponse('No compounds available');
            }
            
            $response = [
                'success' => true,
                'data' => CompoundResources::collection($compounds),
                'message' => 'Compounds retrieved successfully',
                'current_page' => $compounds->currentPage(),
                'per_page' => $compounds->perPage(),
                'total' => $compounds->total(),
                'last_page' => $compounds->lastPage(),
                'from' => $compounds->firstItem(),
                'to' => $compounds->lastItem(),
            ];
            
            return response()->json($response, 200);
        } catch (Exception $e) {
            Log::error('Error fetching compounds: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving compounds');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/compounds",
     *     summary="Create a new compound",
     *     description="Creates a new compound with validation and emits WebSocket event",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"effectonsleepid", "compoundclassid", "compoundsubclassid", "targetid", "abusepotential", "name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Compound name (must be unique within company)",
     *                 example="Compound A"
     *             ),
     *             @OA\Property(
     *                 property="effectonsleepid",
     *                 type="integer",
     *                 description="ID of the effect on sleep",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundclassid",
     *                 type="integer",
     *                 description="ID of the compound class",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundsubclassid",
     *                 type="integer",
     *                 description="ID of the compound subclass",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="targetid",
     *                 type="integer",
     *                 description="ID of the target",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="targetselectivity",
     *                 type="string",
     *                 description="Target selectivity",
     *                 example="High"
     *             ),
     *             @OA\Property(
     *                 property="synonyms",
     *                 type="string",
     *                 description="Compound synonyms",
     *                 example="Alternative names"
     *             ),
     *             @OA\Property(
     *                 property="tradenames",
     *                 type="string",
     *                 description="Trade names",
     *                 example="Brand names"
     *             ),
     *             @OA\Property(
     *                 property="chemicalstructure",
     *                 type="string",
     *                 description="Chemical structure",
     *                 example="C6H12O6"
     *             ),
     *             @OA\Property(
     *                 property="casregistrynumber",
     *                 type="string",
     *                 description="CAS registry number",
     *                 example="50-00-0"
     *             ),
     *             @OA\Property(
     *                 property="indication",
     *                 type="string",
     *                 description="Indication",
     *                 example="Treatment indication"
     *             ),
     *             @OA\Property(
     *                 property="bioactivity",
     *                 type="string",
     *                 description="Bioactivity",
     *                 example="Active compound"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 description="Compound description",
     *                 example="Detailed description"
     *             ),
     *             @OA\Property(
     *                 property="abusepotential",
     *                 type="boolean",
     *                 description="Abuse potential",
     *                 example=false
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Compound created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Compoundid", type="integer", example=1),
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
     *         description="Internal server error or WebSocket error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(StoreCompoundRequest $request)
    {
        try {
            $compound = $this->compoundService->createCompound(
                $request->validated(),
                Auth::user()
            );
            
            return $this->createdResponse(
                ['id' => $compound->id],
                'Compound created successfully'
            );
        } catch (Exception $e) {
            Log::error('Error creating compound: ' . $e->getMessage());
            return $this->serverErrorResponse('Error creating compound');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/compounds/{compound}",
     *     summary="Get a specific compound",
     *     description="Returns the details of a specific compound by ID",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound",
     *         in="path",
     *         description="Compound ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Compound"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Compound not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Compound $compound)
    {
        try {
            $compound = $this->compoundService->getCompoundById($compound->id);
            
            if (!$compound) {
                return $this->notFoundResponse('Compound not found');
            }
            
            return new CompoundResources($compound);
        } catch (Exception $e) {
            Log::error('Error fetching compound: ' . $e->getMessage());
            return $this->serverErrorResponse('Error retrieving compound');
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/compounds/{compound}",
     *     summary="Update a compound",
     *     description="Updates an existing compound with validation and emits WebSocket event",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound",
     *         in="path",
     *         description="ID of the compound to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"effectonsleepid", "compoundclassid", "compoundsubclassid", "targetid", "abusepotential", "name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Compound name (must be unique within company)",
     *                 example="Compound A"
     *             ),
     *             @OA\Property(
     *                 property="effectonsleepid",
     *                 type="integer",
     *                 description="ID of the effect on sleep",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundclassid",
     *                 type="integer",
     *                 description="ID of the compound class",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundsubclassid",
     *                 type="integer",
     *                 description="ID of the compound subclass",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="targetid",
     *                 type="integer",
     *                 description="ID of the target",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="targetselectivity",
     *                 type="string",
     *                 description="Target selectivity",
     *                 example="High"
     *             ),
     *             @OA\Property(
     *                 property="synonyms",
     *                 type="string",
     *                 description="Compound synonyms",
     *                 example="Alternative names"
     *             ),
     *             @OA\Property(
     *                 property="tradenames",
     *                 type="string",
     *                 description="Trade names",
     *                 example="Brand names"
     *             ),
     *             @OA\Property(
     *                 property="chemicalstructure",
     *                 type="string",
     *                 description="Chemical structure",
     *                 example="C6H12O6"
     *             ),
     *             @OA\Property(
     *                 property="casregistrynumber",
     *                 type="string",
     *                 description="CAS registry number",
     *                 example="50-00-0"
     *             ),
     *             @OA\Property(
     *                 property="indication",
     *                 type="string",
     *                 description="Indication",
     *                 example="Treatment indication"
     *             ),
     *             @OA\Property(
     *                 property="bioactivity",
     *                 type="string",
     *                 description="Bioactivity",
     *                 example="Active compound"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 description="Compound description",
     *                 example="Detailed description"
     *             ),
     *             @OA\Property(
     *                 property="abusepotential",
     *                 type="boolean",
     *                 description="Abuse potential",
     *                 example=false
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Compoundid", type="integer", example=1),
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
     *         description="Compound not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error or WebSocket error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateCompoundRequest $request, Compound $compound)
    {
        try {
            $updatedCompound = $this->compoundService->updateCompound(
                $compound,
                $request->validated(),
                Auth::user()
            );
            
            return $this->successResponse(
                ['id' => $updatedCompound->id],
                'Compound updated successfully'
            );
        } catch (Exception $e) {
            Log::error('Error updating compound: ' . $e->getMessage());
            return $this->serverErrorResponse('Error updating compound');
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/compounds/{compound}",
     *     summary="Delete a compound",
     *     description="Deletes a compound (soft delete) and emits WebSocket event",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound",
     *         in="path",
     *         description="ID of the compound to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Compoundid", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error or WebSocket error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Compound $compound)
    {
        try {
            $this->compoundService->deleteCompound($compound, Auth::user());
            
            return $this->successResponse(
                ['id' => $compound->id],
                'Compound deleted successfully'
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFoundResponse('Compound not found');
        } catch (QueryException $e) {
            if ($e->getCode() === '23503') {
                return $this->errorResponse(
                    'Cannot delete compound because it is referenced by other records',
                    Response::HTTP_CONFLICT
                );
            }
            return $this->serverErrorResponse('Database error occurred');
        } catch (Exception $e) {
            Log::error('Error deleting compound: ' . $e->getMessage());
            return $this->serverErrorResponse('Error deleting compound');
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/compounds/hard-delete/{compound}",
     *     summary="Hard delete a compound",
     *     description="Permanently deletes a compound from the database",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound",
     *         in="path",
     *         description="ID of the compound to hard delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound permanently deleted",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Compound permanently deleted")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function HardDeleteCompound(Request $request)
    {
        try {
            DB::beginTransaction();
            $compound = Compound::findorfail($request->compound);
            /*Event websocket */ 
            $dataevent = [
                    'Compound' => [(new CompoundResources($compound))->toArray($request)]
                ];
            broadcast(New ModelCrudCompundEvent('DELETE',$compound,$dataevent))->toOthers();
            $compound->delete();

            DB::commit();
            
            return response()->json([
                "success"   => true,
                "compound"  => $compound->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        }catch(ModelNotFoundException $e){
            DB::rollBack();
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND); 
            
        }catch(QueryException $e){
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete Compound because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * Obtener estudios realcionados a los compound mediante los dosages como referencia
     */
    /**
     * @OA\Get(
     *     path="/api/v1/compounds/study-list",
     *     summary="Get studies by compound list",
     *     description="Returns studies associated with a list of compounds",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound_ids",
     *         in="query",
     *         description="Comma-separated list of compound IDs",
     *         required=true,
     *         @OA\Schema(type="string", example="1,2,3")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Studies retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Study"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid compound IDs",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function study_by_listcompound(Request $request){
        $data = $request->json()->all();
        $studyMap = [];
        $list_study = [];

        foreach ($data['compounds'] as $compound) {
            $dosages = Dosage::where('compound_id', $compound)->where('is_deleted', false)->get();
    
            foreach ($dosages as $dosage) {
                $study = Study::where('is_deleted', false)->find($dosage->study_id);
    
                if ($study) {
                    $studyMap[$study->id] = [
                        "id"                => $study->id,
                        "typeid"            => $study->type_id,
                        "design_id"         => $study->design_id,
                        "name"              => $study->name,
                        "uid"               => $study->uid,
                        "channeltype"       => $study->channeltype,
                        "version"           => $study->version,
                        "state"             => $study->state,
                        "datacollectionf"   => $study->datacollectionf,
                        "locked"            => $study->locked,
                        "lockedby"          => $study->lockedby,
                        "lockedmoment"      => $study->lockedmoment,
                        "manualsubjects"    => $study->manualsubjects,
                        "valid"         => $study->valid,
                        "ownercompany"  => $study->ownercompany,
                        "createdby"     => $study->createdby,
                        "lastupdatedby" => $study->lastupdatedby,
                        "created_at"    => $study->created_at,
                        "updated_at"    => $study->updated_at,
                    ];
                }
            }
        }
        
        $list_study = array_values($studyMap);

        return $list_study;
    }

    /**
     * Se requiere un endpoint tal que a partir de una lista de id de Compound, obtener todos los compounds.
     */
    /**
     * @OA\Get(
     *     path="/api/v1/compounds/by-id",
     *     summary="Get compounds by ID list",
     *     description="Returns compounds by a list of IDs",
     *     tags={"Compounds"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound_ids",
     *         in="query",
     *         description="Comma-separated list of compound IDs",
     *         required=true,
     *         @OA\Schema(type="string", example="1,2,3")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compounds retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Compound"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid compound IDs",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function list_compound_by_id(Request $request){
        $data = $request->json()->all();
        $list_compound = [];
        $studyMap = [];
        	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                foreach ($data['compounds'] as $compound) {
                $compounds = Compound::where('is_deleted', false)->Where('ownercompany', Auth::user()->company_id)->find($compound);

                if($compounds){
                    $studyMap[$compounds->id] = [
                        "id" => $compounds->id,
                        "uid" => $compounds->uid,
                        "effectonsleep_id" => $compounds->effectonsleep_id,
                        "compoundclass_id" => $compounds->compoundclass_id,
                        "compoundsubclass_id" => $compounds->compoundsubclass_id,
                        "target_id"     => $compounds->target_id,
                        "targetselectivity" => $compounds->targetselectivity,
                        "name"          => $compounds->name,
                        "synonyms"      => $compounds->synonyms,
                        "tradenames"    => $compounds->tradenames,
                        "chemicalstructure" => $compounds->chemicalstructure,
                        "casregistrynumber" => $compounds->casregistrynumber,
                        "indication"    => $compounds->indication,
                        "description"   => $compounds->description,
                        "bioactivity"   => $compounds->bioactivity,
                        "abusepotential"=> $compounds->abusepotential,
                        "createdby"     => $compounds->createdby,
                        "ownercompany"  => $compounds->ownercompany,
                        "lastupdatedby" => $compounds->lastupdatedby,
                        "created_at"    =>  $compounds->created_at,
                        "updated_at"    => $compounds->updated_at
                    ];
                }
            }
                
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                foreach ($data['compounds'] as $compound) {
                    $compounds = Compound::where('is_deleted', false)->find($compound);
                    
                    if($compounds){
                        $studyMap[$compounds->id] = [
                            "id" => $compounds->id,
                            "uid" => $compounds->uid,
                            "effectonsleep_id" => $compounds->effectonsleep_id,
                            "compoundclass_id" => $compounds->compoundclass_id,
                            "compoundsubclass_id" => $compounds->compoundsubclass_id,
                            "target_id"     => $compounds->target_id,
                            "targetselectivity" => $compounds->targetselectivity,
                            "name"          => $compounds->name,
                            "synonyms"      => $compounds->synonyms,
                            "tradenames"    => $compounds->tradenames,
                            "chemicalstructure" => $compounds->chemicalstructure,
                            "casregistrynumber" => $compounds->casregistrynumber,
                            "indication"    => $compounds->indication,
                            "description"   => $compounds->description,
                            "bioactivity"   => $compounds->bioactivity,
                            "abusepotential"=> $compounds->abusepotential,
                            "createdby"     => $compounds->createdby,
                            "ownercompany"  => $compounds->ownercompany,
                            "lastupdatedby" => $compounds->lastupdatedby,
                            "created_at"    =>  $compounds->created_at,
                            "updated_at"    => $compounds->updated_at
                        ];
                    }
                }
            } 
        
        
        $list_compound = array_values($studyMap);
        if (!$list_compound) {
            return response()->json([
                ], Response::HTTP_NO_CONTENT);
        }
        return $list_compound;
    
    }
    
}
