<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\TimePointResource;
use App\Models\ExperimentalCondition;
use App\Models\Study;
use App\Models\TimePoint;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class TimePointController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $timePoint = TimePoint::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $timePoint = TimePoint::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
        
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_NO_CONTENT);
        } 
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                            Rule::unique('time_points')->where(function ($query) use ($request) {
                                                return $query->where('study_id', $request->studyid)->where('is_deleted', false); 
                                        }),
                                    ],            
                'index'             => ['nullable','integer',
                                            Rule::unique('time_points')->where(function ($query) use ($request) {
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
                $timePoint = new TimePoint();
                $timePoint->name            = $request->name;
                $last_index                 = TimePoint::where('is_deleted',false)->where('study_id',$request->studyid)->latest('index')
                                                            ->pluck('index')->first();    
                $timePoint->index           = $last_index + 1;
                $timePoint->study_id        = $request->studyid;
                $timePoint->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $timePoint->createdby       = Auth::user()->id;
                $timePoint->lastupdatedby   = Auth::user()->id;
                $timePoint->save();
    
                return response()->json([
                    "success"       => true,
                    "timePointid"   => $timePoint->id,
                    "message"           => "Created successfully"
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
     * Display the specified resource.
     */
    public function show(TimePoint $timepoint)
    {
        try {
            	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $timePoint = TimePoint::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($timepoint->id);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $timePoint = TimePoint::Where('is_deleted',false)->findorfail($timepoint->id);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection(collect([$timePoint]));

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
            $timePoint = TimePoint::findorfail($request->timepoint);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'index'             => ['nullable','integer'],
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                            Rule::unique('time_points')->where(function ($query) use ($request) {
                                                return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                            })->ignore($timePoint->id),
                                        ],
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
                    "msg" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);

            }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){   
                $timePoint->name            = $request->name;
                $timePoint->study_id        = $request->studyid;
                $study->version++;
                $timePoint->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $timePoint->lastupdatedby   = Auth::user()->id;
        
                /**Operacion de modificar index */
                $ultimoIndexGuardado = TimePoint::where('is_deleted',false)->where('study_id', $request->studyid)
                                                ->latest('index')->pluck('index')->first();
                if($request->index > $ultimoIndexGuardado){
                    $timePoint->index = $ultimoIndexGuardado + 1; //ultimo index guardado, es el ultimo elemento de la lista de index 
                }
                $old_index = TimePoint::where('is_deleted',false)->where('study_id',$request->studyid)
                                        ->where('index',$timePoint->index)->pluck('index')->first();
                /**reubicando index pocision */
                $this->reubicar_index_modified($request->studyid, $request->index, $old_index);
                /**Final de modificar index */
                $timePoint->index           = $request->has('index') ? $request->index : $timePoint->index;
                $timePoint->save();
                $study->save();

                return response()->json([
                    "success"       => true,
                    "timePointid"   => $timePoint->id,
                    "message"           => "Updated successfully"
                ], Response::HTTP_OK);
            }else{
                return response()->json([
                    "success" => false,
                    "message" => "This study not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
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
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            // Verificar roles permitidos
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                $timePoint = TimePoint::Where('is_deleted', false)->findOrFail($request->timepoint);
    
                // Verificar si el ownercompany coincide
                if ($timePoint->ownercompany == Auth::user()->company_id) {
                    $studyid = $timePoint->study_id;
                    $indiceEliminado = $timePoint->index;
    
                    // Actualizar el índice y eliminar el TimePoint
                    $timePoint->save();
                    $timePoint->delete();
    
                    // Reubicar el índice
                    $this->reubicar_index_deleted($studyid, $indiceEliminado);
    
                    return response()->json([
                        "success" => true,
                        "timePoint" => $timePoint->id,
                        "message" => "Deleted successfully"
                    ], Response::HTTP_OK);
                }
    
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied: Owner company does not match.'
                ], 403);
    
            } elseif (Auth::user()->role == 4) {
                $timePoint = TimePoint::findOrFail($request->timepoint);
    
                $studyid = $timePoint->study_id;
                $indiceEliminado = $timePoint->index;
    
                // Actualizar el índice y eliminar el TimePoint
                $timePoint->save();
                $timePoint->delete();
    
                // Reubicar el índice
                $this->reubicar_index_deleted($studyid, $indiceEliminado);
    
                return response()->json([
                    "success" => true,
                    "timePoint" => $timePoint->id,
                    "message" => "Deleted successfully"
                ], Response::HTTP_OK);
            }    
            return response()->json([
                'success' => false,
                'message' => 'Access denied: You do not have the right role.'
            ], 403);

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
        } catch(\Throwable $th){
            throw $th;
        }
    }


    /**
     * Reeubicar index
     */
    public function reubicar_index_deleted( $study, $index){
        $query = TimePoint::where('is_deleted',false)->where('study_id', $study)
                        ->where('index', '>', $index)
                        ->decrement('index');
    }
    public function reubicar_index_modified( $study, $index, $old_index){
        $query = TimePoint::where('is_deleted',false)->where('study_id', $study);

        if ($old_index < $index) {
            $query->whereBetween('index', [$old_index + 1, $index])
                ->decrement('index');
        } else {
            $query->whereBetween('index', [$index, $old_index - 1])
                ->increment('index');
        } 
    }

    /**
     * 
     */
    public function getBy_StudyId(Request $request){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        } 
    }

    public function getAll_StudyId(){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        }
    }

    /**
     * Obtener el TimePoint por id de studio siempre que sea falso el manual subject 
     */
    public function TimepointByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }

        if ($study->manualsubjects) {
            return response()->json([
                'success' => false,
                'message' => 'This studio has the subjects manual in true'
            ]);
        }

        $timePoints = TimePoint::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $request->studyid)
                    ->paginate($paginationParams['per_page']);

        if ($timePoints->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], Response::HTTP_NOT_FOUND);
        }
        return TimePointResource::collection($timePoints);
    }
}
