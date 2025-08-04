<?php

namespace App\Http\Controllers\API;

use App\Events\Names_Compound_StudyEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\DosageResources;
use App\Http\Resources\LevelUnitbyDosageResources;
use App\Models\Dosage;
use App\Models\ExperimentalCondition;
use App\Models\Study;
use App\Services\CompoundService;
use Carbon\Carbon;
use Exception;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/dosages"
 * )
 */
class DosageController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/dosages",
     *     summary="Get all dosages",
     *     description="Returns a paginated list of all dosages with their associated dose routes and studies",
     *     tags={"Dosages"},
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
     *         description="Dosages retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dosages found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="messages", type="string", example="This model is associated with a company")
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
                $dosage = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('DoseRoute','Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $dosage = Dosage::Where('is_deleted',false)->with('DoseRoute','Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            } 
        
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'messages' => 'This model is associated with a company'
            ], Response::HTTP_NO_CONTENT);
        } 
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
    }

    
    /**
     * @OA\Post(
     *     path="/api/v1/dosages",
     *     summary="Create a new dosage",
     *     description="Creates a new dosage record with validation",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "routeid", "compoundid", "level", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="routeid",
     *                 type="integer",
     *                 description="ID of the dose route",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundid",
     *                 type="integer",
     *                 description="ID of the compound",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="level",
     *                 type="integer",
     *                 description="Dosage level",
     *                 example=10
     *             ),
     *             @OA\Property(
     *                 property="levelunit",
     *                 type="integer",
     *                 description="ID of the level unit",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Dosage name (must be unique per study)",
     *                 example="Dosage A"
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
     *         description="Dosage created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="dosage", type="integer", example=1),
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
        try{
            $validator = Validator::make($request->all(), [
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'routeid'       => ['required','integer',Rule::exists('dose_routes', 'id')],
                'compoundid'    => ['required','integer',Rule::exists('compounds', 'id')],
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
                'level'         => 'required|integer|min:0',
                'levelunit'     => 'nullable',
                'name'          => ['required','string','min:1','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    Rule::unique('dosages')->where(function ($query) use ($request) {
                                        return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                    }),
                                ],    
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{
                $dosage = new Dosage();
                $dosage->name           = $request->name;
                $dosage->study_id       = $request->studyid;
                $dosage->route_id       = $request->routeid;
                $dosage->compound_id    = $request->compoundid;
                $dosage->level          = $request->level;
                $dosage->levelunit_id   = $request->levelunit;
                $dosage->createdby      = Auth::user()->id;
                $dosage->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $dosage->lastupdatedby  = Auth::user()->id;
                $dosage->save();
                /*Logs enviado en la db*/
                $this->logs($request->studyid, 'post', "se inserto un dosage", 'routa');
    
                return response()->json([
                    "success" => true,
                    "dosage" => $dosage->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }

        } catch(\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (\Throwable $th){
            throw $th;
        }
        
    }

    /**
     * Display the specified resource.
     */
    /**
     * @OA\Get(
     *     path="/api/v1/dosages/{dosage}",
     *     summary="Get a specific dosage",
     *     description="Returns the details of a specific dosage by ID",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosage",
     *         in="path",
     *         description="Dosage ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosage retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dosage found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="messages", type="string", example="This model is associated with a company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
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
                $dosage = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                            ->Where('id',$request->dosage)->with('DoseRoute','Study')->paginate($paginationParams['per_page']);    
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $dosage = Dosage::Where('is_deleted',false)->Where('id',$request->dosage)->with('DoseRoute','Study')->paginate($paginationParams['per_page']);    
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }         
            if ($dosage->isEmpty()) {
                // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'messages' => 'This model is associated with a company'
                ], Response::HTTP_NO_CONTENT);
            } 
            return DosageResources::collection(collect($dosage));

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
     *     path="/api/v1/dosages/{dosage}",
     *     summary="Update a dosage",
     *     description="Updates an existing dosage record with validation and study lock checks",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosage",
     *         in="path",
     *         description="ID of the dosage to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "routeid", "compoundid", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="routeid",
     *                 type="integer",
     *                 description="ID of the dose route",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="compoundid",
     *                 type="integer",
     *                 description="ID of the compound",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="level",
     *                 type="integer",
     *                 description="Dosage level",
     *                 example=10
     *             ),
     *             @OA\Property(
     *                 property="levelunit",
     *                 type="integer",
     *                 description="ID of the level unit",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Dosage name (must be unique per study)",
     *                 example="Dosage A"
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
     *         description="Dosage updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="dosage", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request - Study not associated with user company or study locked",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request, CompoundService $compoundService)
    {
        try{
            $dosage = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($request->dosage);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'routeid'       => ['required','integer',Rule::exists('dose_routes', 'id')],
                'compoundid'    => ['required','integer',Rule::exists('compounds', 'id')],
                'level'         => 'nullable',
                'levelunit'     => 'nullable',
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'          => ['required','string','min:1','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    Rule::unique('dosages')->where(function ($query) use ($request) {
                                        return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                    })->ignore($dosage->id),
                                    ],
                                    /*function ($attribute, $value, $fail) use ($request) {
                                        $existing = Dosage::where('name', $value)
                                                        ->where('id', '!=', $request->dosage)
                                                        ->where('is_deleted', false)
                                                        ->first();                    
                                        if ($existing) {
                                            $fail('The name has already been taken.');
                                        }
                                    },
                                ],*/    
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }
            if ($study->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);

            }elseif($study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
                $dosage->name           = $request->name;            
                $dosage->study_id       = $request->studyid;
                $study->version++;            
                $dosage->route_id       = $request->routeid;
                $dosage->compound_id    = $request->compoundid;
                $dosage->level          = $request->level;
                $dosage->levelunit_id   = $request->levelunit;
                $dosage->lastupdatedby  = Auth::user()->id;
                $dosage->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : $dosage->ownercompany;
                $study->save();
                $dosage->save();

                try {
                    $dosageid = ExperimentalCondition::where('is_deleted', false)
                                ->where('ownercompany', Auth::user()->company_id)                                
                                ->pluck('dosage_id');

                    if ($dosageid->isNotEmpty()) {
                        $list_name = $compoundService->getCompoundsByDosage($dosageid, $dosage->study_id);                
                        broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $dosage, $list_name))->toOthers();
                    }   
                    
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }

                /*Logs enviado en la db*/
                $this->logs($request->studyid, 'update', "se actualizo un dosage", 'routa');

                return response()->json([
                    "success" => true,
                    "dosage" => $dosage->id,
                    "message"   => "Update successfully",
                    "dosageid"    => $dosageid
                ] , Response::HTTP_OK);
            }else{
                return response()->json([
                    "success" => false,
                    "message" => "This study not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch(\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th){
            return $th;
        }        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/dosages/{dosage}",
     *     summary="Delete a dosage",
     *     description="Deletes a dosage record (soft delete)",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosage",
     *         in="path",
     *         description="ID of the dosage to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosage deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="dosage", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $dosage = Dosage::Where('is_deleted', false)->findorfail($request->dosage);
            $dosage->delete();

            return response()->json([
                "success" => true,
                "dosage" => $dosage->id,
                "message"   => "Deleted successfully"
            ] , Response::HTTP_OK);    

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosages/by-study",
     *     summary="Get dosages by study ID",
     *     description="Returns dosages filtered by study ID",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosages retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No dosages found for the study",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $dosage = Dosage::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje            
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosages/all-study-ids",
     *     summary="Get all study IDs with dosages",
     *     description="Returns all study IDs that have associated dosages",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="integer"))
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(){
        $dosage = Dosage::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje            
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        }
    }

    /**
     * Obtener el Group por id de studio siempre que sea falso el manual subject 
     */
    /**
     * @OA\Get(
     *     path="/api/v1/dosages/dosage-by-study-id",
     *     summary="Get dosages by study ID with details",
     *     description="Returns dosages with their details filtered by study ID",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosages retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Dosage"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No dosages found for the study",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function DosageByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json(['message' => 'Not Found']);
        }
        if ($study->manualsubjects) {
            return response()->json(['message' => 'This studio has the subjects manual in true']);
        }
        $dosages = Dosage::where('is_deleted', false)
                    ->where('study_id', $request->studyid)
                    ->paginate($paginationParams['per_page']);

        if ($dosages->isEmpty()) {
            return response()->json(['message' => 'Not Found']);
        }
        return DosageResources::collection($dosages);
    }

    /***
     * Delete dosage by study and compound ID
     */
    /**
     * @OA\Delete(
     *     path="/api/v1/dosages/delete-dosage",
     *     summary="Delete dosage by ID",
     *     description="Deletes a dosage record by ID (soft delete)",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageid",
     *         in="query",
     *         description="ID of the dosage to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosage deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dosage not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function DeleteDosage(Request $request){
        $dosages = Dosage::where('compound_id',$request->compound)->where('study_id',$request->study)->paginate($paginationParams['per_page']);
        foreach($dosages as $dosage) {
            $dosage->is_deleted = true;
            $dosage->save();
        }
        return response()->json([
            "success" => true,
            "message"   => "Dosages Deleted successfully"
        ] , 200);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosages/level-unit-by-dosage",
     *     summary="Get level units by dosage",
     *     description="Returns level units associated with a specific dosage",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageid",
     *         in="query",
     *         description="Dosage ID to get level units",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Level units retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */
    public function LevelUnitByDosage(Request $request){
        $dosage = Dosage::Where('is_deleted', false)->where('id',$request->dosage)->with('LevelUnit')->paginate($paginationParams['per_page']);
        return LevelUnitbyDosageResources::collection($dosage);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dosages/level-unit-by-dosage-all",
     *     summary="Get all level units by dosage",
     *     description="Returns all level units associated with a specific dosage",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageid",
     *         in="query",
     *         description="Dosage ID to get all level units",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="All level units retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */
    public function LevelUnitByDosage_all(Request $request){
        $dosage = Dosage::where('is_deleted', false)
                ->with('LevelUnit')
                ->paginate($paginationParams['per_page']);
        return LevelUnitbyDosageResources::collection($dosage);                 
    }

    /**
     * Hard delete dosage by id study and id compound
     */
    /**
     * @OA\Delete(
     *     path="/api/v1/dosages/delete-dosage-by-compound",
     *     summary="Delete dosages by compound and study",
     *     description="Deletes dosages filtered by compound ID and study ID (soft delete)",
     *     tags={"Dosages"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compound",
     *         in="query",
     *         description="Compound ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="study",
     *         in="query",
     *         description="Study ID to filter dosages",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dosages deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No dosages found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function DeleteDosagebyCompound(Request $request){

        try {
            $id_study = $request->study;
            $id_compound = $request->compound;

            $dosages = Dosage::where('study_id', $id_study)->where('compound_id', $id_compound)->paginate($paginationParams['per_page']);

            // Verificar si hay dosis para eliminar
            if ($dosages->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "No dosages found for the given study and compound."
                ], Response::HTTP_NOT_FOUND);
            }
                        
            $dosages->each(function ($dosage) {
                $dosage->delete();
            });

            // Confirmar la transacción
            DB::commit();
            return response()->json([
                "success" => true,
                "message" => "Dosages deleted successfully."
            ], Response::HTTP_OK);
        
        }catch (\Throwable $th) {
            throw $th;
        }
        
    }
}
