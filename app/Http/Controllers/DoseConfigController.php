<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/dose-configs")
 */
use App\Models\DoseConfig;
use App\Http\Requests\StoreDoseConfigRequest;
use App\Http\Requests\UpdateDoseConfigRequest;
use App\Http\Resources\DoseConfigResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**Application dose config */
class DoseConfigController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/dose-configs",
     *     summary="Get all dose configs",
     *     description="Returns a paginated list of all non-deleted dose configs. Admin users see all configs, regular users see only configs from their company.",
     *     tags={"Dose Configs"},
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
     *         description="Dose configs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DoseConfig")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dose configs available",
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
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)
                                    ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($doseConfig->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return DoseConfigResource::collection($doseConfig);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/dose-configs",
     *     summary="Create a new dose config",
     *     description="Creates a new dose configuration for studies",
     *     tags={"Dose Configs"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyconfigid",
     *                 type="integer",
     *                 description="ID of the study config (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="generalspeciesid",
     *                 type="integer",
     *                 description="ID of the general species (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="generalstrainid",
     *                 type="integer",
     *                 description="ID of the general strain (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="agedeterminationdate",
     *                 type="string",
     *                 format="date",
     *                 description="Age determination date (optional)",
     *                 example="2024-01-15"
     *             ),
     *             @OA\Property(
     *                 property="studyinitiationdate",
     *                 type="string",
     *                 format="date",
     *                 description="Study initiation date (optional, must be after 1990-01-01)",
     *                 example="2024-01-15"
     *             ),
     *             @OA\Property(
     *                 property="isagedateactive",
     *                 type="boolean",
     *                 description="Whether age date is active (optional)",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="eeguploadtype",
     *                 type="string",
     *                 description="EEG upload type (optional)",
     *                 enum={"Granular", "Batch", "None"},
     *                 example="None"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Dose config created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseConfig", type="integer", example=1),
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
            $validator = Validator::make($request->all(),[
                'studyid'           => ['nullable','integer',Rule::exists('studies', 'id')],
                'studyconfigid'     => ['nullable','integer',Rule::exists('study_configs', 'id')],
                'generalspeciesid'  => ['nullable','integer',Rule::exists('species', 'id')],
                'generalstrainid'   => ['nullable','integer',Rule::exists('strains', 'id')],
                'agedeterminationdate' => "nullable|date",
                'studyinitiationdate' => "nullable|date|after:1990-01-01",
                'isagedateactive'   => "nullable|boolean",
                'eeguploadtype'     => ['nullable','in:"Granular","Batch","None"']   
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $doseConfig = new DoseConfig();
                $doseConfig->study_id           = $request->studyid;
                $doseConfig->study_config_id    = $request->studyconfigid;
                $doseConfig->general_species_id = $request->generalspeciesid;
                $doseConfig->general_strain_id  = $request->generalstrainid;
                $doseConfig->agedeterminationdate  = $request->agedeterminationdate;
                $doseConfig->isagedateactive    = $request->isagedateactive;
                $doseConfig->studyinitiationdate  = $request->has('studyinitiationdate') ? $request->studyinitiationdate : now()->toDateString();
                //$doseConfig->age                = $request->age;
                //$doseConfig->ageunit            = $request->has('ageunit') ? $request->ageunit : "D";
                $doseConfig->eeguploadtype      = $request->has('eeguploadtype') ? $request->eeguploadtype : "None";
                $doseConfig->ownercompany       = $request->has('ownercompany')  ? $request->ownercompany : Auth::user()->company_id;
                $doseConfig->createdby          = Auth::user()->id;
                $doseConfig->lastupdatedby      = Auth::user()->id;
                $doseConfig->save();

                return response()->json([
                    "success"       => true,
                    "doseConfig"    => $doseConfig->id,
                    "message"       => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                    ->with('Study')->findorfail($request->application_dose);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->with('Study')
                                    ->findorfail($request->application_dose);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            return DoseConfigResource::collection(collect([$doseConfig]));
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
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $doseConfig = DoseConfig::findorfail($request->application_dose);
            $validator = Validator::make($request->all(),[
                'studyid'           => ['nullable','integer',Rule::exists('studies', 'id')],
                'studyconfigid'     => ['nullable','integer',Rule::exists('study_configs', 'id')],
                'generalspeciesid'  => ['nullable','integer',Rule::exists('species', 'id')],
                'generalstrainid'   => ['nullable','integer',Rule::exists('strains', 'id')],
                //'age'               => "nullable|integer",
                'agedeterminationdate' => "nullable|date",
                'studyinitiationdate' => "required|date|after:1990-01-01",
                'isagedateactive'   => "nullable|boolean",
                //'ageunit'           => ['nullable','in:"Y","M","W","D"'],
                'eeguploadtype'     => ['nullable','in:"Granular","Batch","None"']  
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $doseConfig->study_id           = $request->studyid;
                $doseConfig->study_config_id    = $request->studyconfigid;
                $doseConfig->general_species_id = $request->generalspeciesid;
                $doseConfig->general_strain_id  = $request->generalstrainid;
                $doseConfig->studyinitiationdate  = $request->has('studyinitiationdate') ? $request->studyinitiationdate : now()->toDateString();
                //$doseConfig->age                = $request->age;
                $doseConfig->agedeterminationdate  = $request->agedeterminationdate;
                $doseConfig->isagedateactive    = $request->isagedateactive;
                //$doseConfig->ageunit            = $request->has('ageunit') ? $request->ageunit : "D";
                $doseConfig->eeguploadtype      = $request->has('eeguploadtype') ? $request->eeguploadtype : "None";
                $doseConfig->ownercompany       = $request->has('ownercompany')  ? $request->ownercompany : Auth::user()->company_id;
                $doseConfig->lastupdatedby         = Auth::user()->id;
                $doseConfig->save();


                return response()->json([
                    "success"       => true,
                    "doseConfig"    => $doseConfig->id,
                    "message"       => "Updated successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found ". $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $doseConfig = DoseConfig::Where('is_deleted', false)->findorfail($request->application_dose);
            $doseConfig->is_deleted = True;
            $doseConfig->save();
            
            return response()->json([
                "success" => true,
                "doseConfig" => $doseConfig->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'TimePoint not found.'
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
