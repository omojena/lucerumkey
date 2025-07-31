<?php

namespace App\Http\Controllers\API;

use App\Events\ModelCrudCompundEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundResources;
use App\Models\Compound;
use App\Models\Dosage;
use App\Models\Study;
use App\Traits\PaginationTrait;
use Carbon\Carbon;
use Exception;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompoundController extends Controller
{
    use PaginationTrait;
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);
        
        // Verifica el rol del usuario
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            // Si el usuario es un usuario normal, se aplica filtro de empresa
            $compound = Compound::Where('is_deleted',false)
                ->Where('ownercompany', Auth::user()->company_id)
                ->with('EfectonSleep')
                ->paginate($paginationParams['per_page']);
        } elseif (Auth::user()->role == 4) {
            // Si el usuario es administrador, no se aplica filtro de empresa
            $compound = Compound::Where('is_deleted',false)
                ->with('EfectonSleep')
                ->paginate($paginationParams['per_page']);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized role.'
            ], Response::HTTP_UNAUTHORIZED);
        } 
        if ($compound->isEmpty()) 
        {
            return response()->json([
                "success" => false,
                'mensaje' => 'This model is empty'
            ], Response::HTTP_NO_CONTENT);
        } else {
        // El registro no está vacío, devolver los recursos
        return CompoundResources::collection($compound);
    }
    
    
}

    /**
     * Store a newly created resource in storage.
     */ 
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'effectonsleepid'       => ['required','integer',Rule::exists('effecton_sleeps', 'id')],
                'compoundclassid'       => ['required','integer',Rule::exists('compound_classes', 'id')],
                'compoundsubclassid'    => ['required','integer',Rule::exists('compound_subclasses', 'id')],
                'targetid'              => ['required','integer',Rule::exists('targets', 'id')],
                'ownercompany'          => ['nullable','integer',Rule::exists('companies', 'id')],
                'targetselectivity'     => 'nullable|min:1|string',
                'synonyms'              => 'nullable|min:1|string',
                'tradenames'            => 'nullable|min:1|string',
                'chemicalstructure'     => 'nullable|min:1|string',
                'casregistrynumber'     => 'nullable|min:1|string', 
                'indication'            =>'nullable|min:1|string',
                'bioactivity'           =>'nullable|min:1|string',
                'description'           =>'nullable|min:1|string',
                'abusepotential'        =>'required|boolean',
                'name'                  => ['required','string','min:1','max:255',
                                            /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                            no se puede repetir ese nombre*/
                                            Rule::unique('compounds')->where(function ($query) use ($request) {
                                                return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                            }),
                                        ],    
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{
                $compound = new Compound();
                $compound->name                 = $request->name;
                $compound->uid                  = Hash::make($request->name);
                $compound->effectonsleep_id     = $request->effectonsleepid;
                $compound->compoundclass_id     = $request->compoundclassid;
                $compound->compoundsubclass_id  = $request->compoundsubclassid;
                $compound->target_id            = $request->targetid;
                $compound->targetselectivity    = $request->targetselectivity;
                $compound->synonyms             = $request->synonyms;
                $compound->tradenames           = $request->tradenames;
                $compound->chemicalstructure    = $request->chemicalstructure;
                $compound->casregistrynumber    = $request->casregistrynumber;
                $compound->indication           = $request->indication;
                $compound->description          = $request->description;
                $compound->bioactivity          = $request->bioactivity;
                $compound->abusepotential       = $request->has('abusepotential') ? $request->abusepotential : false;
                $compound->createdby            = Auth::user()->id;
                $compound->lastupdatedby        = Auth::user()->id;
                $compound->ownercompany         = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compound->save();

                /*Event websocket */ 
                try {                               
                    broadcast(New ModelCrudCompundEvent('CREATE',$compound))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }                
    
                return response()->json([
                    "success"       => true,
                    "Compoundid"    => $compound->id,
                    "message"           => "Created successfully"
                ], Response::HTTP_CREATED);
            }            
        } catch (\Throwable $th) {
            throw $th;

        } catch (Exception $e) {
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }

    /**
     * Display the specified resource.
     */
    public function show(Compound $compound)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $compound = Compound::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                ->Where('id',$compound->id)->with('EfectonSleep')->get(); 
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $compound = Compound::Where('is_deleted',false)->Where('id',$compound->id)->with('EfectonSleep')->get(); 
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($compound->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }          
            // El registro no está vacío, devolver los recursos
            return CompoundResources::collection(collect($compound));
            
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
            $compound = Compound::findorfail($request->compound);
            $validator = Validator::make($request->all(), [
                'effectonsleepid'       => ['required','integer',Rule::exists('effecton_sleeps', 'id')],
                'compoundclassid'       => ['required','integer',Rule::exists('compound_classes', 'id')],
                'compoundsubclassid'    => ['required','integer',Rule::exists('compound_subclasses', 'id')],
                'targetid'              => ['required','integer',Rule::exists('targets', 'id')],
                'targetselectivity'     => 'nullable|min:1|string',
                'synonyms'              => 'nullable|min:1|string',
                'tradenames'            => 'nullable|min:1|string',
                'chemicalstructure'     => 'nullable|min:1|string',
                'casregistrynumber'     => 'nullable|min:1|string', 
                'indication'            =>'nullable|min:1|string',
                'bioactivity'           =>'nullable|min:1|string',
                'description'           =>'nullable|min:1|string',
                'abusepotential'        =>'required|boolean',
                'ownercompany'          => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'                  => ['required','string','min:3','max:255',
                                            /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                            no se puede repetir ese nombre*/
                                            Rule::unique('compounds')->where(function ($query) use ($request) {
                                                return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                            })->ignore($compound->id),
                                        ],    
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }elseif($compound->ownercompany == Auth::user()->company_id){
                $compound->name                 = $request->name;
                $compound->uid                  = Hash::make($request->name);
                $compound->effectonsleep_id     = $request->effectonsleepid;
                $compound->compoundclass_id     = $request->compoundclassid;
                $compound->compoundsubclass_id  = $request->compoundsubclassid;
                $compound->target_id            = $request->targetid;
                $compound->targetselectivity    = $request->targetselectivity;
                $compound->synonyms             = $request->synonyms;
                $compound->tradenames           = $request->tradenames;
                $compound->chemicalstructure    = $request->chemicalstructure;
                $compound->casregistrynumber    = $request->casregistrynumber;
                $compound->indication           = $request->indication;
                $compound->description          = $request->description;
                $compound->bioactivity          = $request->bioactivity;
                $compound->abusepotential       = $request->has('abusepotential') ? $request->abusepotential : false;
                $compound->createdby            = Auth::user()->id;
                $compound->lastupdatedby        = Auth::user()->id;
                $compound->ownercompany         = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compound->save();

                /*Event websocket */ 
                try {                               
                    broadcast(New ModelCrudCompundEvent('UPDATE',$compound))->toOthers();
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
                    "compound"  => $compound->id,
                    "message"       => "Update successfully"
                ], Response::HTTP_OK);
            }else{
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            }

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            DB::beginTransaction();
            $compound = Compound::Where('is_deleted', false)->findorfail($request->compound);
            $dosage = Dosage::Where('is_deleted', false)->where('compound_id',$request->compound)->get();
            if($dosage->isNotEmpty()){
                return response()->json([
                    "success"   => false,
                    "message"   => "Cannot delete Compound because it is referenced by other records."
            ], Response::HTTP_OK);
            }else{
                $compound->is_deleted = true;
                try {                               
                    broadcast(New ModelCrudCompundEvent('DELETE',$compound))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
                
                $compound->is_deleted = true;
                $compound->save();

                DB::commit();
                
                return response()->json([
                    "success"   => true,
                    "compound"  => $compound->id,
                    "message"   => "Deleted successfully"
                ], Response::HTTP_OK);
            }
            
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
