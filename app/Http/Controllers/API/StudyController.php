<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/studies")
 */

use App\Events\CreateApplicationDoseConfigEvent;
use App\Events\CreateStudyConfigEvent;
use App\Events\ModelCrudEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\AllStudiesResource;
use App\Http\Resources\StudyResource;
use App\Models\AnalysisType;
use App\Models\Compound;
use App\Models\Dosage;
use App\Models\DoseConfig;
use App\Models\Email;
use App\Models\ExperimentalCondition;
use App\Models\Study; 
use App\Models\StudyConfig;
use App\Models\Subject;
use App\Notifications\EmailStudyNotification;
use App\Services\CompoundService;
use App\Traits\PaginationTrait;
use Carbon\Carbon;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StudyController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/studies",
     *     summary="Get all studies",
     *     description="Returns a paginated list of all non-deleted studies. Admin users see all studies, regular users see only studies from their company.",
     *     tags={"Studies"},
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
     *         description="Studies list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="Study", type="array", @OA\Items(ref="#/components/schemas/Study")),
     *             @OA\Property(property="Names_Compound", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No studies available",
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
    public function index(Request $request, CompoundService $compoundService)
    {
        $paginationParams = $this->validatePaginationParams($request);
        
        $paginationParams = $this->validatePaginationParams($request);
        
        // Verifica el rol del usuario
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $study  = Study::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->with('StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles')
                    ->paginate($paginationParams['per_page']);
                $list_name = $compoundService->getCompoundStudyUsers();  

            } elseif (Auth::user()->role == 4) {
                $study  = Study::Where('is_deleted',false)
                    ->with('StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles')
                    ->paginate($paginationParams['per_page']);        
                $list_name = $compoundService->getCompoundStudyAdmin();    

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized role.'
            ], Response::HTTP_UNAUTHORIZED);
        }         
    if ($study->isEmpty()) {
        // El registro está vacío, muestra un mensaje
        return response()->json([
            "success" => false,
            'message' => 'This model is associated with a company'
        ], Response::HTTP_NO_CONTENT);
    } else {
        // El registro no está vacío, devolver los recursos         
        return response()->json([
            "Study" => StudyResource::collection($study),
            "Names_Compound" => $list_name,                
        ], Response::HTTP_OK);
    }
}

    /**
     * @OA\Post(
     *     path="/api/v1/studies",
     *     summary="Create a new study",
     *     description="Creates a new study with configuration and emits WebSocket event",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"designid"},
     *             @OA\Property(
     *                 property="typeid",
     *                 type="integer",
     *                 description="ID of the study type",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="designid",
     *                 type="integer",
     *                 description="ID of the study design",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="analysistypeid",
     *                 type="array",
     *                 description="Array of analysis type IDs",
     *                 @OA\Items(type="integer")
     *             ),
     *             @OA\Property(
     *                 property="brainsigdatatype",
     *                 type="array",
     *                 description="Array of brain signal data type IDs",
     *                 @OA\Items(type="integer")
     *             ),
     *             @OA\Property(
     *                 property="biosignalid",
     *                 type="array",
     *                 description="Array of biosignal IDs",
     *                 @OA\Items(type="integer")
     *             ),
     *             @OA\Property(
     *                 property="datatype",
     *                 type="string",
     *                 description="Data type",
     *                 example="ECG"
     *             ),
     *             @OA\Property(
     *                 property="valid",
     *                 type="boolean",
     *                 description="Study validity",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="datacollectionf",
     *                 type="string",
     *                 description="Data collection facility",
     *                 example="Facility A"
     *             ),
     *             @OA\Property(
     *                 property="studyresultstate",
     *                 type="integer",
     *                 description="Study result state",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="version",
     *                 type="integer",
     *                 description="Study version",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="configid",
     *                 type="integer",
     *                 description="ID of the study configuration",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="state",
     *                 type="string",
     *                 description="Study state",
     *                 example="Draft"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="study", type="integer", example=1),
     *             @OA\Property(property="studyconfig", type="integer", example=1),
     *             @OA\Property(property="applicationdose", type="integer", example=1),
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
    public function store(Request $request)
    { 
        try {
            $validator = Validator::make($request->all(), [
                'typeid'            => ['nullable','integer',Rule::exists('study_types', 'id')],
                'designid'          => ['required','integer',Rule::exists('study_designs', 'id')],
                'analysistypeid'    => ['nullable','array'],                
                'brainsigdatatype'  => ['nullable','array',Rule::exists('brain_signals_data_types', 'id')],
                'biosignalid'       => ['nullable','array',Rule::exists('biosignals', 'id')],
                'datatype'          => ['nullable','string'],
                'valid'             => ['nullable','boolean'],
                'datacollectionf'   => ['nullable','string'],
                'studyresultstate'   => ['nullable','integer'],
                'version'           => ['nullable','integer'],
                'configid'          => ['nullable','integer',Rule::exists('study_configs', 'id')],
                'state'             => 'nullable|in:Draft,Verification required,Design completed,Data entered,Analysis requested,
                                                    Verified,Analysis in progress,Analysis completed',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'createdby'         => ['nullable','integer',Rule::exists('users', 'id')],
                'name'              => ['required','string','min:3','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                        Rule::unique('studies')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->id)->where('is_deleted', false);
                                        }),
                                    ],
                'uid'              => ['nullable','string','min:3','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                        Rule::unique('studies')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->id)->where('is_deleted', false);
                                        }),
                                    ],  
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                
                $study = new Study();
                $study->type_id             = $request->typeid;
                $study->design_id           = $request->designid;
                $study->datatype_id         = $request->datatype;
                $study->analysis_type_id    = $request->analysistypeid;
                $study->brian_sig_data_type_id    = $request->brainsigdatatype;
                $study->bio_signal_id       = $request->biosignalid;
                $study->uid                 = $request->uid; 
                $study->name                = $request->name;                
                $study->studyresultstate    = $request->studyresultstate;                
                $study->state               = $request->has('state') ? $request->state : 'Draft';
                $study->version             = $request->version ?? 0;
                // $study->locked           = $request->locked;
                // $study->lockedby         = $request->lockedby; 
                // $study->lockedmoment     = $request->lockedmoment;
                $study->datacollectionf     = $request->datacollectionf;
                $study->valid               = $request->has('valid') ? $request->valid : true;
                $study->createdby           = Auth::user()->id;
                $study->lastupdatedby       = Auth::user()->id;
                $study->ownercompany        = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $study->save();
                                
                $data = [
                    'study_id'          => $study->id, 
                    'createdby'         => Auth::user()->id,
                    'lastupdatedby'     => Auth::user()->id,
                    'ownercompany'      => Auth::user()->company_id,
                ];
                //event by created Study Config
                event(new CreateStudyConfigEvent($data));
                
                $studyconfig = StudyConfig::all()->last();
                $update = Study::find($study->id);
                $update->config_id = $studyconfig->id;
                $update->save();

                $data2 = [
                    'study_id'          => $study->id,
                    'study_config_id'   =>  $studyconfig->id,
                    'createdby'         => Auth::user()->id,
                    'lastupdatedby'     => Auth::user()->id,
                    'ownercompany'      => Auth::user()->company_id,
                ];
                //event to Created Application DoseConfig 
                event(new CreateApplicationDoseConfigEvent($data2));
                $applicationdose = DoseConfig::all()->last();

                //event websocket 
                // obtener el compound asociado al study
                try {                               
                    broadcast(new ModelCrudEvent('CREATE', $study))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([ 
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
                
                return response()->json([
                    "success"   => true,
                    "study"     => $study->id,
                    "studyconfig" => $studyconfig->id,
                    "applicationdose" => $applicationdose->id,
                    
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
     *     path="/api/v1/studies/{study}",
     *     summary="Get a specific study",
     *     description="Returns the details of a specific study by ID with related data",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study",
     *         in="path",
     *         description="Study ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="study", ref="#/components/schemas/Study"),
     *             @OA\Property(property="compound_names", type="string", example="Compound A, Compound B")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Study not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="Both study and dosage list are empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Study $study)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $study = Study::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$study->id)
                            ->with('StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles')->first();
                if (is_null($study)) {
                    return response()->json([
                        "success" => false,
                        'mensaje' => 'Both study and dosage list are empty'
                    ], Response::HTTP_NO_CONTENT);
                }
                $list = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('study_id',$study->id)->pluck('compound_id')->all(); 
                $list_name_compound = [];
                foreach ($list as $key){
                    $compound = Compound::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->where('id',$key)->first();
                    $list_name_compound[] = $compound->name;
                }
                $names = implode(', ', $list_name_compound);
                                
            }elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $study = Study::Where('is_deleted',false)->Where('id',$study->id)
                            ->with('StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles')->first();
                if (is_null($study)) {
                    return response()->json([
                        "success" => false,
                        'mensaje' => 'Both study and dosage list are empty'
                    ], Response::HTTP_NO_CONTENT);
                }
                $list = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('study_id',$study->id)->pluck('compound_id')->all(); 
                $list_name_compound = [];
                foreach ($list as $key){
                    $compound = Compound::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->where('id',$key)->first();
                    $list_name_compound[] = $compound->name;
                }
                $names = implode(', ', $list_name_compound);   
            } 
            if (!$study) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            if ($study) {
                // El registro no está vacío, devolver los recursos
                return response()->json([
                    "Study" => StudyResource::collection(collect([$study])),
                    "Names_Compound" => $names
                ], Response::HTTP_OK); 
            }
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
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
        $study = Study::findorfail($request->study);
        $validator = Validator::make($request->all(), [
            'typeid'            => ['nullable','integer',Rule::exists('study_types', 'id')],
            'designid'          => ['required','integer',Rule::exists('study_designs', 'id')],
            'analysistypeid'    => ['nullable','array'],    
            'brainsigdatatype'  => ['nullable','array',Rule::exists('brain_signals_data_types', 'id')],
            'biosignalid'       => ['nullable','array',Rule::exists('biosignals', 'id')],
            'datatype'          => ['nullable','string'],
            'valid'             => ['nullable','boolean'],
            'version'           => ['nullable','integer'],
            'datacollectionf'   => ['nullable','string'],
            'studyresultstate'  => ['nullable','integer'],
            'configid'          => ['nullable','integer',Rule::exists('study_configs', 'id')],
            'state'             => 'nullable|in:"Verification required","Design completed","Data entered","Analysis requested",
                                                "Verified","Analysis in progress","Analysis completed","Draft"',
            'locked'            => 'nullable|boolean',
            'lockedby'          => ['nullable','integer',Rule::exists('users', 'id')],
            'lockedmoment'      => 'nullable',
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'createdby'         => ['nullable','integer',Rule::exists('users', 'id')],
            'name'              => ['required','string','min:3','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    function ($attribute, $value, $fail) use ($request) {
                                        $existing = Study::where('name', $value)
                                                        ->where('id', '!=', $request->study)
                                                        ->where('is_deleted', false)
                                                        ->first();
                                        
                                        if ($existing) {
                                            $fail('The name has already been taken.');
                                        }
                                    },
                                ],    
            'uid'               => ['nullable','string','min:3','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    function ($attribute, $value, $fail) use ($request) {
                                        $existing = Study::where('uid', $value)
                                                        ->where('id', '!=', $request->study)
                                                        ->where('is_deleted', false)
                                                        ->first();
                                        
                                        if ($existing) {
                                            $fail('The uid has already been taken.');
                                        }
                                    },
                                ],       
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entity not passed validation
        }
        /*if (Auth::user()->company_id != 4) {
                if ($study->ownercompany != Auth::user()->company_id) {             
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_OK);
            }
        } */
        if( $study->locked && $study->lockedby !== Auth::user()->id){
            return response()->json(['error' => 'You do not have permission to modify this study.'], 403);
        } elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
            $study->type_id             = $request->has('typeid') ? $request->typeid : $study->type_id;
            $study->design_id           = $request->has('designid') ? $request->designid : $study->design_id;
            $study->datatype_id         = $request->has('datatype') ? $request->datatype : $study->datatype_id;
            $study->analysis_type_id    = $request->has('analysistypeid') ? $request->analysistypeid : $study->analysis_type_id;
            $study->brian_sig_data_type_id    = $request->has('brainsigdatatype') ? $request->brainsigdatatype : $study->brian_sig_data_type_id;
            $study->bio_signal_id       = $request->has('biosignalid') ? $request->biosignalid : $study->bio_signal_id;
            $study->config_id           = $request->has('configid') ? $request->configid : $study->config_id;
            $study->uid                 = $request->has('uid') ? $request->uid : $study->uid;
            $study->name                = $request->has('name') ? $request->name : $study->name;
            $study->datacollectionf     = $request->has('datacollectionf') ? $request->datacollectionf : $study->datacollectionf;
            $study->state               = $request->has('state') ? $request->state :  'Draft';
            $study->studyresultstate    = $request->has('studyresultstate') ? $request->studyresultstate : null;
            $study->version++;
            $study->valid               = $request->has('valid') ? $request->valid : true;
            $study->ownercompany        = $request->has('ownercompany') ? $request->ownercompany : $study->ownercompany;
            $study->lastupdatedby       = Auth::user()->id;
            $study->save();
            
            //enviar email notificando al ultimo usuario del cambio del studio
            if($request->state == 'Analysis completed'){
                $email = Email::where('user_id', Auth::user()->id)->first();
                $email->notify(new EmailStudyNotification()); // notification email sent to user for change 
            } 
            
            // obtener el compound asociado al study
            try {                               
                broadcast(new ModelCrudEvent('UPDATE', $study))->toOthers();
            } catch (BroadcastException $e) {
                // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                return response()->json([
                    'success' => false,
                    'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                    'error'   => $e->getMessage(),
                ], 500);
            }
            
            return response()->json([
                "success" => true,
                "study" => $study->id,
                "message"   => "Update successfully"
            ], Response::HTTP_OK);
        } else {
            return response()->json([
                "success" => false,
                "message" => "This study not locked by this user."
            ], Response::HTTP_BAD_REQUEST);
        }
        } catch (\Throwable $th) {
            throw $th;

        } catch(ModelNotFoundException  $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e){
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while updating the study',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $study = Study::Where('is_deleted', false)->findorfail($request->study);
            $data = [
                'Study' => [(new StudyResource($study))->toArray($request)]
            ];
            
            // obtener el compound asociado al study
            try {                               
                broadcast(new ModelCrudEvent('DELETE', $study))->toOthers();
            } catch (BroadcastException $e) {
                // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                return response()->json([
                    'success' => false,
                    'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                    'error'   => $e->getMessage(),
                ], 500);
            }
            $study->delete();
            
            return response()->json([
                "success" => true,
                "study" => $study->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
           // DB::rollBack();
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch(ModelNotFoundException  $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);

        }        
                
    }
    /**
     * @OA\Get(
     *     path="/api/v1/studies/unlocked",
     *     summary="Get unlocked studies",
     *     description="Returns all unlocked studies for the current user",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Unlocked studies retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Study"))
     *         )
     *     )
     * )
     */
    public function unlockedStudy(){
        $study = Study::all();
        $time = Carbon::now();
        foreach ($study as $studies) {
            $min  = $time->diffInMinutes($studies->lockedmoment);
            if ($studies->locked == true) {
                $studies->locked = false;
            }
            $studies->save();            
        }
        return response()->json([
            "studio" => $study,
            //"minutos" =>$min
        ], Response::HTTP_OK);
    }
    //Unlocked studyById 
    /**
     * @OA\Put(
     *     path="/api/v1/studies/unlock/{study}",
     *     summary="Unlock a study",
     *     description="Unlocks a specific study by ID",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study",
     *         in="path",
     *         description="Study ID to unlock",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study unlocked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Study unlocked successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function unlockedStudyById(Request $request){
        try{
            $time = Carbon::now(); // Obtener el tiempo actual
            $study = Study::findorfail($request->study);

            $lockedMoment = Carbon::parse($study->lockedmoment);
            $min = $time->diffInMinutes($lockedMoment);
            if($min < 10){
                return response()->json([
                    "success" => true,
                    "message" => "The study is blocked and the necessary time to unlock it has not yet passed."
                ], Response::HTTP_OK );
            }elseif ($study->locked && $min > 10){
                if ($study->lockedby == Auth::user()->id) {
                    $study->locked = false;
                    $study->lockedmoment = null;
                    $study->save();

                    return response()->json([
                    "success" => true,
                    "message" => "The study is unlocked successfully"
                ], Response::HTTP_OK );
                }else {
                    return response()->json([
                        "success" => false,
                        "message" => "This study is locked by another user."
                    ], Response::HTTP_OK );
                }
            } elseif( $study->locked == false){
                return response()->json([
                    "success" => true,
                    "message" => "The study is unlocked"
                ], Response::HTTP_OK );
        } 
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * Locked study by studyID
     */
    /**
     * @OA\Put(
     *     path="/api/v1/studies/lock/{study}",
     *     summary="Lock a study",
     *     description="Locks a specific study by ID",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study",
     *         in="path",
     *         description="Study ID to lock",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study locked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Study locked successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function lockedStudy(Request $request){
        $study = Study::find($request->study);
        $time = Carbon::now();
        $min = $time->diffInMinutes($study->lockedMoment);

        if ($study->locked == false || $study->lockedby == Auth::user()->id) {
            $study->locked          = true;
            $study->lockedby        = Auth::user()->id;
            $study->lockedmoment    = Carbon::now();
            $study->save();
        }

        return response()->json([
            "success" => true,
            "study" => $study,
            "user_id" => Auth::user()->id,
            "user_name" => Auth::user()->username,
            "message"   => "locked successfully"
        ], Response::HTTP_OK);
    }

    /**
     * Get All Studies and locked user by
     */
    /**
     * @OA\Get(
     *     path="/api/v1/studies/all",
     *     summary="Get all studies (admin only)",
     *     description="Returns all studies without company filtering (admin access only)",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="All studies retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Study"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Admin access required",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function AllStudies(){
        $study = Study::where('is_deleted',false)->where('locked',true)->with('Users')->paginate($paginationParams['per_page']);
        return AllStudiesResource::collection($study);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/studies/ids",
     *     summary="Get all study IDs",
     *     description="Returns a list of all study IDs",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(type="integer"))
     *         )
     *     )
     * )
     */
    public function GetallStudyId(Request $request){
        $study = Study::find($request->study);
        return $study;
    }

    /**
     * Get allStudies by OwnerCompany association
     */
    /**
     * @OA\Get(
     *     path="/api/v1/studies/by-company",
     *     summary="Get studies by company",
     *     description="Returns studies filtered by company ID",
     *     tags={"Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="company_id",
     *         in="query",
     *         description="Company ID to filter studies",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Studies by company retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Study"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid company ID",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function StudyByOwnercompany(Request $request){
        $study = Study::where('is_deleted',false)->where('ownercompany',$request->company)->paginate($paginationParams['per_page']);
        return StudyResource::collection($study);
    }
}
