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

class TimePointController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index() 
    {
        $timePoint = TimePoint::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        }
        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'name'              => ['required','string','min:3','max:255',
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
                "msg"           => "Created successfully"
            ], 201);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(TimePoint $timepoint)
    {
        try {
            $timePoint = TimePoint::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$timepoint->id)->first();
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
        $timePoint = TimePoint::findorfail($request->timepoint);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'index'             => ['nullable','integer'],
            'name'              => ['required','string','min:3','max:255',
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
                                            ->latest('index')->pluck('index')
                                            ->first();
            if($request->index > $ultimoIndexGuardado){
                $timePoint->index = $ultimoIndexGuardado + 1; //ultimo index guardado, es el ultimo elemento de la lista de index 
            }
            $old_index = TimePoint::where('is_deleted',false)->where('study_id',$request->studyid)
                                    ->where('index',$timePoint->index)
                                    ->pluck('index')->first();
            /**reubicando index pocision */
            $this->reubicar_index_modified($request->studyid, $request->index, $old_index);
            /**Final de modificar index */

            $timePoint->index           = $request->has('index') ? $request->index : $timePoint->index;
            $timePoint->save();
            $study->save();

            return response()->json([
                "success"       => true,
                "timePointid"   => $timePoint->id,
                "msg"           => "Updated successfully"
            ], Response::HTTP_OK);
        }else{
            return response()->json([
                "success" => false,
                "msg" => "This study not locked by this user."
            ], Response::HTTP_BAD_REQUEST);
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
                $timePoint = TimePoint::findOrFail($request->timepoint);
    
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
                        "msg" => "Deleted successfully"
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
                    "msg" => "Deleted successfully"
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
                    ->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        } 
    }

    public function getAll_StudyId(){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['message' => 'not found records']);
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
            return response()->json(['message' => 'Not Found']);
        }

        if ($study->manualsubjects) {
            return response()->json(['message' => 'This studio has the subjects manual in true']);
        }

        $timePoints = TimePoint::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $request->studyid)
                    ->get();

        if ($timePoints->isEmpty()) {
            return response()->json(['mensaje' => 'This user does not have an associated company.']);
        }

        return TimePointResource::collection($timePoints);
    }
}
